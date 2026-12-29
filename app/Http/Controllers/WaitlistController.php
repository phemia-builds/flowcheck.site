<?php

namespace App\Http\Controllers;

use App\Models\WaitlistSignup;
use App\Notifications\PilotRequestReceived;
use App\Notifications\PlatformAlert;
use App\Support\PlatformAdmins;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class WaitlistController extends Controller
{
    public function store(Request $request)
    {
        // Honeypot: real visitors never fill the hidden "website" field.
        if ($request->filled('website')) {
            return redirect()->to(route('landing') . '#pilot')->with('waitlist_success', true);
        }

        $data = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'email'        => ['required', 'email', 'max:190'],
            'phone'        => ['nullable', 'string', 'max:30'],
            'company'      => ['required', 'string', 'max:190'],
            'role'         => ['nullable', 'string', 'max:120'],
            'sector'       => ['required', Rule::in(array_keys(WaitlistSignup::SECTORS))],
            'company_size' => ['nullable', 'in:1-50,51-250,251-1000,1000+'],
            'pain_point'   => ['nullable', 'string', 'max:2000'],
            'wants_demo'   => ['nullable', 'boolean'],
            'source'       => ['nullable', 'string', 'max:60'],
            'demo_date'    => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . now()->addMonths(6)->toDateString()],
        ], [
            'demo_date.after_or_equal'  => 'Please choose a demo date from today onwards.',
            'demo_date.before_or_equal' => 'Please choose a demo date within the next six months.',
        ]);

        $data['email'] = strtolower($data['email']);
        $data['wants_demo'] = $request->boolean('wants_demo');
        $data['source'] = $data['source'] ?? 'website';
        // A date only means something if they asked for a demo.
        $data['demo_date'] = $data['wants_demo'] ? ($data['demo_date'] ?? null) : null;
        $demoDate = $data['demo_date'] ? Carbon::parse($data['demo_date'])->format('l, j F Y') : null;
        $sector = WaitlistSignup::SECTORS[$data['sector']] ?? $data['sector'];
        $alert = fn () => new PlatformAlert(
            'pilot_request',
            "New pilot request: {$data['name']} from {$data['company']} ({$sector})" . ($data['wants_demo'] ? ', wants a demo.' : '.'),
            route('app.waitlist.index'),
            email: true,
            subject: "New pilot request: {$data['name']}, {$data['company']}",
            details: [
                'Name' => $data['name'],
                'Company' => $data['company'],
                'Role' => $data['role'] ?? null,
                'Sector' => $sector,
                'Company size' => !empty($data['company_size']) ? $data['company_size'] . ' staff' : null,
                'Email' => $data['email'],
                'Phone' => $data['phone'] ?? null,
                'Wants a demo' => $data['wants_demo'] ? 'Yes' : 'No',
                'Preferred demo date' => $demoDate,
                'Biggest problem' => $data['pain_point'] ?? null,
            ],
            replyTo: $data['email'],
        );

        try {
            // Keep saving requests even if the database has not been updated yet.
            WaitlistSignup::updateOrCreate(
                ['email' => $data['email'], 'company' => $data['company']],
                Schema::hasColumn('waitlist_signups', 'demo_date') ? $data : collect($data)->except('demo_date')->all(),
            );
            // Repeat requests alert the owners too: the details may have changed.
            PlatformAdmins::notify($alert());
        } catch (\Throwable $e) {
            // Saving failed (for example the database is not up to date).
            // Never lose the lead: log it and email it straight to the owners.
            Log::error('Pilot request could not be saved', ['error' => $e->getMessage(), 'signup' => $data]);
            if ($emails = PlatformAdmins::emails()) {
                try {
                    Notification::route('mail', $emails)->notify($alert());
                } catch (\Throwable $mailError) {
                    Log::error('Pilot request email failed', ['error' => $mailError->getMessage()]);
                }
            }
        }

        $this->confirmToVisitor($data);

        return redirect()->to(route('landing') . '#pilot')->with('waitlist_success', true);
    }

    /**
     * Email the visitor a confirmation once the page has been sent. At most one
     * an hour per address, so the form cannot be used to flood someone's inbox.
     */
    private function confirmToVisitor(array $data): void
    {
        app()->terminating(function () use ($data) {
            $key = 'pilot-confirmation:' . sha1($data['email']);
            try {
                if (RateLimiter::tooManyAttempts($key, 1)) {
                    return;
                }
                Notification::route('mail', $data['email'])
                    ->notify(new PilotRequestReceived($data['name'], $data['wants_demo'], $data['demo_date']));
                RateLimiter::hit($key, 3600);
            } catch (\Throwable $e) {
                Log::error('Pilot confirmation email failed', ['error' => $e->getMessage()]);
            }
        });
    }

    /** Lead list for the product team (emails listed in WAITLIST_ADMINS). */
    public function index(Request $request)
    {
        abort_unless(PlatformAdmins::is(Auth::user()), 403);

        $signups = WaitlistSignup::latest()->get();

        if ($request->has('export')) {
            return response()->streamDownload(function () use ($signups) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Date', 'Name', 'Email', 'Phone', 'Company', 'Role', 'Sector', 'Size', 'Wants demo', 'Demo date', 'Source', 'Pain point']);
                foreach ($signups as $s) {
                    fputcsv($out, [$s->created_at, $s->name, $s->email, $s->phone, $s->company, $s->role, $s->sector, $s->company_size, $s->wants_demo ? 'yes' : 'no', $s->demo_date?->format('Y-m-d'), $s->source, $s->pain_point]);
                }
                fclose($out);
            }, 'waitlist-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
        }

        return view('waitlist.index', compact('signups'));
    }
}
