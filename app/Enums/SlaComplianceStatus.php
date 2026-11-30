<?php

namespace App\Enums;

enum SlaComplianceStatus: string
{
    case OnTrack = 'on_track';
    case ApproachingDeadline = 'approaching_deadline';
    case Breached = 'breached';
    case Met = 'met';

    /**
     * Get the human-readable label for the SLA compliance status.
     */
    public function label(): string
    {
        return match ($this) {
            self::OnTrack => 'Sesuai Jadwal',
            self::ApproachingDeadline => 'Mendekati Tenggat',
            self::Breached => 'Terlambat',
            self::Met => 'Tercapai',
        };
    }

    /**
     * Get the badge variant name for the SLA compliance status.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::OnTrack => 'info',
            self::ApproachingDeadline => 'warning',
            self::Breached => 'danger',
            self::Met => 'emerald',
        };
    }
}
