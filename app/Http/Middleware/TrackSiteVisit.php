<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use App\Notifications\PlatformAlert;
use App\Support\PlatformAdmins;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records visits to the public pages (home, login, activation) and alerts
 * platform admins the first time a new visitor arrives each day.
 */
class TrackSiteVisit
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|monitor|uptime|curl|wget|python|headless|lighthouse|facebookexternalhit|whatsapp|telegram|go-http|java\/|axios|node-fetch|scan|httpclient/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->shouldTrack($request, $response)) {
                $this->record($request);
            }
        } catch (\Throwable $e) {
            Log::warning('Visit tracking failed: ' . $e->getMessage());
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET') || $request->ajax() || $request->expectsJson() || $request->prefetch()) {
            return false;
        }
        if ($response->getStatusCode() !== 200 || !str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }
        $path = $request->path();
        if ($path !== '/' && !str_starts_with($path, 'auth/') && !str_starts_with($path, 'accept-invitation')) {
            return false; // only the public pages; in-app use is not a "visit"
        }
        $ua = (string) $request->userAgent();
        return $ua !== '' && !preg_match(self::BOTS, $ua);
    }

    private function record(Request $request): void
    {
        $ua = (string) $request->userAgent();
        $hash = hash('sha256', $request->ip() . '|' . $ua . '|' . now()->toDateString() . '|' . config('app.key'));
        $isNewToday = !SiteVisit::where('visitor_hash', $hash)->where('created_at', '>=', now()->startOfDay())->exists();

        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if ($referrer && $referrer === $request->getHost()) {
            $referrer = null; // moving around our own site is not a referral
        }

        $path = $request->path() === '/' ? '/' : '/' . $request->path();
        if (str_starts_with($path, '/accept-invitation')) {
            $path = '/accept-invitation'; // never store activation tokens
        }

        $visit = SiteVisit::create([
            'visitor_hash'  => $hash,
            'path'          => mb_substr($path, 0, 255),
            'referrer_host' => $referrer ? mb_substr(preg_replace('/^www\./', '', $referrer), 0, 120) : null,
            'utm_source'    => $request->query('utm_source') ? mb_substr((string) $request->query('utm_source'), 0, 60) : null,
            'device'        => preg_match('/Mobile|Android|iPhone|iPad/i', $ua) ? 'mobile' : 'desktop',
            'browser'       => $this->browser($ua),
            'country'       => $this->country($request),
            'user_id'       => Auth::id(),
        ]);

        // Account activations get their own alert, so they are not also a "new visitor".
        if ($isNewToday && $path !== '/accept-invitation' && !PlatformAdmins::is(Auth::user()) && config('services.platform.visitor_alerts')) {
            $alertsToday = SiteVisit::where('created_at', '>=', now()->startOfDay())->distinct('visitor_hash')->count('visitor_hash');
            if ($alertsToday <= config('services.platform.max_visitor_alerts_per_day')) {
                $from = $visit->utm_source ?: ($visit->referrer_host ?: 'a direct link');
                $page = ['/' => 'the home page', '/auth/login' => 'the sign-in page'][$path] ?? $path;
                $device = $visit->device === 'mobile' ? 'phone' : 'computer';
                PlatformAdmins::notify(new PlatformAlert(
                    'visitor',
                    "New visitor on {$page} from {$from} ({$device}" . ($visit->country ? ", {$visit->country}" : '') . ').',
                    route('app.site-activity'),
                    email: (bool) config('services.platform.email_visitors'),
                    subject: 'New visitor on ' . config('app.name') . " from {$from}",
                    details: [
                        'Page' => $page,
                        'Came from' => $from,
                        'Device' => $device . ($visit->browser ? " ({$visit->browser})" : ''),
                        'Country' => $visit->country,
                        'Time' => now()->format('D d M, H:i'),
                        'Visitors so far today' => $alertsToday,
                    ],
                ));
            }
        }
    }

    private function browser(string $ua): ?string
    {
        foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'Safari' => 'Safari'] as $needle => $name) {
            if (str_contains($ua, $needle)) {
                return $name;
            }
        }
        return null;
    }

    private function country(Request $request): ?string
    {
        $c = strtoupper((string) ($request->headers->get('CF-IPCountry') ?? $request->headers->get('X-Country-Code') ?? ''));
        return preg_match('/^[A-Z]{2}$/', $c) && $c !== 'XX' ? $c : null;
    }
}
