<?php

namespace App\Console\Commands;

use App\Models\Organisation;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Onboard a client: creates their organisation and its first administrator,
 * and prints a link for the administrator to set their password.
 */
class CreateClient extends Command
{
    protected $signature = 'client:create
        {company : Registered company name, e.g. "Kafue Forge & Engineering Ltd"}
        {email : Email of the client\'s administrator}
        {--name= : Administrator\'s full name}
        {--industry=other : mining, construction, logistics, energy, manufacturing, agriculture or other}
        {--plan=Professional : Starter, Professional or Enterprise}';

    protected $description = 'Create a client organisation and its first admin, and print their activation link';

    public function handle(): int
    {
        $company = trim($this->argument('company'));
        $email = strtolower(trim($this->argument('email')));
        $industry = $this->option('industry');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("'{$email}' is not a valid email address.");
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error("A user with {$email} already exists.");
            return self::FAILURE;
        }
        if (!in_array($industry, ['mining', 'construction', 'logistics', 'energy', 'manufacturing', 'agriculture', 'other'], true)) {
            $this->error("Unknown industry '{$industry}'.");
            return self::FAILURE;
        }
        $plan = Plan::where('name', $this->option('plan'))->first();
        if (!$plan) {
            $this->error("No plan called '{$this->option('plan')}'. Available: " . Plan::pluck('name')->join(', '));
            return self::FAILURE;
        }

        $slug = Str::slug($company);
        $base = $slug;
        for ($i = 2; Organisation::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $token = Str::random(64);

        [$org, $admin] = DB::transaction(function () use ($company, $slug, $plan, $industry, $email, $token) {
            $org = Organisation::create([
                'id'       => (string) Str::uuid(),
                'name'     => $company,
                'slug'     => $slug,
                'plan_id'  => $plan->id,
                'industry' => $industry,
                'country'  => 'ZM',
                'currency' => 'ZMW',
                'settings' => [
                    'local_content_target_pct' => 20,
                    'local_preference_margin'  => 15,
                    'match_tolerance_pct'      => 2,
                ],
            ]);

            $admin = User::create([
                'id'               => (string) Str::uuid(),
                'organisation_id'  => $org->id,
                'name'             => $this->option('name') ?: Str::headline(Str::before($email, '@')),
                'email'            => $email,
                'password'         => Hash::make(Str::random(40)),
                'is_active'        => false,
                'invitation_token' => $token,
            ]);
            $admin->assignRole('org_admin');

            return [$org, $admin];
        });

        $link = URL::temporarySignedRoute('invitation.accept', now()->addDays(7), ['token' => $token]);

        $this->info("Created {$org->name} ({$plan->name} plan, {$industry}).");
        $this->line("Administrator: {$admin->name} <{$admin->email}>");
        $this->newLine();
        $this->line('Send them this link to set a password (valid 7 days):');
        $this->line($link);

        return self::SUCCESS;
    }
}
