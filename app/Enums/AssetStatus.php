<?php

namespace App\Enums;

enum AssetStatus: string
{
    case InStock = 'in_stock';
    case Deployed = 'deployed';
    case InMaintenance = 'in_maintenance';
    case Missing = 'missing';
    case Retired = 'retired'; // Retired / Disposed (terminal)

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In Stock',
            self::Deployed => 'Deployed',
            self::InMaintenance => 'In Maintenance',
            self::Missing => 'Missing',
            self::Retired => 'Retired / Disposed',
        };
    }

    /** Standardised lifecycle workflow. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::InStock => [self::Deployed, self::InMaintenance, self::Missing, self::Retired],
            self::Deployed => [self::InStock, self::InMaintenance, self::Missing, self::Retired],
            self::InMaintenance => [self::InStock, self::Deployed, self::Retired],
            self::Missing => [self::InStock, self::Deployed, self::Retired],
            self::Retired => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}
