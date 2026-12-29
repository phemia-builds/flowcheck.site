<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitlistSignup extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'company', 'role', 'sector',
        'company_size', 'pain_point', 'source', 'wants_demo', 'demo_date',
    ];

    protected $casts = ['wants_demo' => 'boolean', 'demo_date' => 'date'];

    public const SECTORS = [
        'mining'       => 'Mining',
        'mining_supplier' => 'Supplier / contractor to mines',
        'construction' => 'Construction',
        'logistics'    => 'Logistics & transport',
        'energy'       => 'Energy',
        'other'        => 'Other',
    ];
}
