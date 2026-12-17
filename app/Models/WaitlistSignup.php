<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitlistSignup extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'company', 'role', 'sector',
        'company_size', 'pain_point', 'source', 'wants_demo',
        'preferred_demo_date', 'preferred_demo_time',
    ];

    protected $casts = ['wants_demo' => 'boolean', 'preferred_demo_date' => 'date'];

    /** Demo slots offered on the form (Lusaka time). */
    public const DEMO_TIMES = ['09:00', '10:00', '11:00', '14:00', '15:00', '16:00'];

    /** e.g. "Tuesday 22 December 2026 at 10:00 (Lusaka time)", or null. */
    public static function describeDemo($date, ?string $time): ?string
    {
        if (!$date) {
            return null;
        }
        $text = \Illuminate\Support\Carbon::parse($date)->format('l j F Y');
        return $time ? "{$text} at {$time} (Lusaka time)" : $text;
    }

    public const SECTORS = [
        'mining'       => 'Mining',
        'mining_supplier' => 'Supplier / contractor to mines',
        'construction' => 'Construction',
        'logistics'    => 'Logistics & transport',
        'energy'       => 'Energy',
        'other'        => 'Other',
    ];
}
