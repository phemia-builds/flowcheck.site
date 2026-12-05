<?php

namespace App\Http\Controllers\Web;

use App\Models\SiteVisit;
use App\Models\User;
use App\Models\WaitlistSignup;
use App\Support\PlatformAdmins;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/** Visitors, sign-ins and pilot requests across the whole platform. */
class SiteActivityController extends Controller
{
    public function index(): View
    {
        abort_unless(PlatformAdmins::is(Auth::user()), 403);

        $uniques = fn ($from) => SiteVisit::where('created_at', '>=', $from)->distinct('visitor_hash')->count('visitor_hash');

        $stats = [
            'today'      => $uniques(now()->startOfDay()),
            'week'       => SiteVisit::where('created_at', '>=', now()->subDays(6)->startOfDay())->selectRaw('count(distinct visitor_hash, date(created_at)) as c')->value('c'),
            'month'      => SiteVisit::where('created_at', '>=', now()->subDays(29)->startOfDay())->selectRaw('count(distinct visitor_hash, date(created_at)) as c')->value('c'),
            'pilot_week' => WaitlistSignup::where('created_at', '>=', now()->subDays(6)->startOfDay())->count(),
            'pilot_all'  => WaitlistSignup::count(),
        ];

        $daily = SiteVisit::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('date(created_at) as d, count(distinct visitor_hash) as visitors')
            ->groupBy('d')->pluck('visitors', 'd');
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString())
            ->mapWithKeys(fn ($d) => [$d => (int) ($daily[$d] ?? 0)]);

        $since = now()->subDays(29)->startOfDay();
        $sources = SiteVisit::where('created_at', '>=', $since)
            ->selectRaw("coalesce(utm_source, referrer_host, 'Direct / WhatsApp / typed') as source, count(distinct visitor_hash, date(created_at)) as visitors")
            ->groupBy('source')->orderByDesc('visitors')->limit(8)->get();
        $pages = SiteVisit::where('created_at', '>=', $since)
            ->selectRaw('path, count(*) as views')->groupBy('path')->orderByDesc('views')->limit(6)->get();
        $devices = SiteVisit::where('created_at', '>=', $since)
            ->selectRaw('device, count(distinct visitor_hash, date(created_at)) as visitors')->groupBy('device')->pluck('visitors', 'device');

        $recent = SiteVisit::latest('created_at')->limit(25)->get();

        $signIns = User::whereNotNull('last_login_at')->with('organisation:id,name')
            ->orderByDesc('last_login_at')->limit(10)->get();

        $pilots = WaitlistSignup::latest()->limit(5)->get();

        return view('site-activity.index', compact('stats', 'days', 'sources', 'pages', 'devices', 'recent', 'signIns', 'pilots'));
    }
}
