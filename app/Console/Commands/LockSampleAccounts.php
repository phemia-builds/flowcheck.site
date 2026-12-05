<?php

namespace App\Console\Commands;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The early sample organisations were seeded with the shared password
 * "password". This deactivates those accounts and scrambles their passwords.
 * The fictional demo company (mwamba-copper) is left alone.
 */
class LockSampleAccounts extends Command
{
    protected $signature = 'accounts:lock-samples';

    protected $description = 'Deactivate the sample Corelink / Zambia Procurement Solutions accounts';

    public function handle(): int
    {
        $orgIds = Organisation::whereIn('slug', ['corelink-construction', 'zambia-procurement-solutions'])->pluck('id');
        $users = User::whereIn('organisation_id', $orgIds)->get();

        foreach ($users as $user) {
            $user->forceFill(['is_active' => false, 'password' => Hash::make(Str::random(40))])->save();
            $user->tokens()->delete();
        }

        $this->info("Locked {$users->count()} sample account(s).");
        return self::SUCCESS;
    }
}
