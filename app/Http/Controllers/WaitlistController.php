<?php

namespace App\Http\Controllers;

use App\Models\WaitlistSignup;
use App\Notifications\PlatformAlert;
use App\Support\PlatformAdmins;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        ]);

        $signup = WaitlistSignup::updateOrCreate(
            ['email' => strtolower($data['email']), 'company' => $data['company']],
            $data + ['email' => strtolower($data['email']), 'wants_demo' => $request->boolean('wants_demo'), 'source' => $data['source'] ?? 'website']
        );

        if ($signup->wasRecentlyCreated) {
            $sector = WaitlistSignup::SECTORS[$signup->sector] ?? $signup->sector;
            PlatformAdmins::notify(new PlatformAlert(
                'pilot_request',
                "New pilot request: {$signup->name} from {$signup->company} ({$sector})" . ($signup->wants_demo ? ', wants a demo.' : '.'),
                route('app.waitlist.index'),
                email: true,
                subject: "New pilot request: {$signup->name}, {$signup->company}",
                details: [
                    'Name' => $signup->name,
                    'Company' => $signup->company,
                    'Role' => $signup->role,
                    'Sector' => $sector,
                    'Company size' => $signup->company_size ? $signup->company_size . ' staff' : null,
                    'Email' => $signup->email,
                    'Phone' => $signup->phone,
                    'Wants a demo' => $signup->wants_demo ? 'Yes' : 'No',
                    'Biggest problem' => $signup->pain_point,
                ],
            ));
        }

        return redirect()->to(route('landing') . '#pilot')->with('waitlist_success', true);
    }

    /** Lead list for the product team (emails listed in WAITLIST_ADMINS). */
    public function index(Request $request)
    {
        abort_unless(PlatformAdmins::is(Auth::user()), 403);

        $signups = WaitlistSignup::latest()->get();

        if ($request->has('export')) {
            return response()->streamDownload(function () use ($signups) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Date', 'Name', 'Email', 'Phone', 'Company', 'Role', 'Sector', 'Size', 'Wants demo', 'Source', 'Pain point']);
                foreach ($signups as $s) {
                    fputcsv($out, [$s->created_at, $s->name, $s->email, $s->phone, $s->company, $s->role, $s->sector, $s->company_size, $s->wants_demo ? 'yes' : 'no', $s->source, $s->pain_point]);
                }
                fclose($out);
            }, 'waitlist-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
        }

        return view('waitlist.index', compact('signups'));
    }
}
