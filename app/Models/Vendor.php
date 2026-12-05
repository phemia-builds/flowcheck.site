<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'organisation_id',
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'tax_pin',
        'payment_terms',
        'bank_details',
        'is_approved',
        'performance_score',
        'zppa_reg_number',
        'zppa_reg_class',
        'ncc_grade',
        'pacra_number',
        'ownership_category',
        'citizen_ownership_pct',
        'supplier_category',
        'province',
    ];

    /** SI 68 of 2025 ownership categories, in order of local-content weight. */
    public const OWNERSHIP_CATEGORIES = [
        'citizen_owned'     => 'Citizen-owned (>50% Zambian)',
        'citizen_empowered' => 'Citizen-empowered (25–50% Zambian)',
        'local'             => 'Locally registered (<25% Zambian)',
        'foreign'           => 'Foreign supplier',
    ];

    /**
     * Counts toward the SI 68 local-content reservation: at least 25% of
     * issued shares held by Zambian citizens (or citizen-owned entities).
     */
    public function isLocalContent(): bool
    {
        return in_array($this->ownership_category, ['citizen_owned', 'citizen_empowered'], true);
    }

    public function getOwnershipLabelAttribute(): string
    {
        return self::OWNERSHIP_CATEGORIES[$this->ownership_category] ?? ucfirst((string) $this->ownership_category);
    }

    protected $casts = [
        'bank_details' => 'json',
        'is_approved' => 'boolean',
        'performance_score' => 'decimal:2',
        'citizen_ownership_pct' => 'decimal:2',
    ];

    public function quotes(): HasMany
    {
        return $this->hasMany(VendorQuote::class);
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }
}
