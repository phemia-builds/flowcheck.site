<?php

namespace App\Support;

use App\Models\Organisation;
use Carbon\CarbonInterface;

/**
 * SI 68 of 2025 reserved share for core mining goods and services, counted
 * from commencement on 1 January 2026. Published summaries disagree on when each step starts;
 * this follows the earlier (stricter) reading in the government MSME FAQ. Based on published summaries of the
 * regulations; confirm against the statutory text if they are amended.
 */
class LocalContent
{
    private const SCHEDULE = ['2031-01-01' => 40, '2027-07-01' => 35, '2026-07-01' => 25, '2026-01-01' => 20];

    public static function statutoryTarget(?CarbonInterface $on = null): float
    {
        $date = ($on ?? now())->toDateString();
        foreach (self::SCHEDULE as $from => $pct) {
            if ($date >= $from) {
                return $pct;
            }
        }

        return 20;
    }

    /** A company can aim higher than the law requires, never lower. */
    public static function target(?Organisation $org, ?CarbonInterface $on = null): float
    {
        return max((float) ($org?->settings['local_content_target_pct'] ?? 0), self::statutoryTarget($on));
    }
}
