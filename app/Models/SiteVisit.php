<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['visitor_hash', 'path', 'referrer_host', 'utm_source', 'device', 'browser', 'country', 'user_id'];

    protected $casts = ['created_at' => 'datetime'];
}
