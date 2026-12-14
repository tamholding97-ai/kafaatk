<?php

namespace App\Enums;

class StatusEnum
{
    const PENDING = 'pending';

    const ACTIVE = 'active';

    const INACTIVE = 'inactive';

    const APPROVED = 'approved';

    /**
     * Get all string values
     */
    public static function values(): array
    {
        return [
            self::PENDING,
            self::ACTIVE,
            self::INACTIVE,
            self::APPROVED,
        ];
    }

    /**
     * Get all cases as class constants
     */
    public static function all(): array
    {
        return [
            'PENDING' => self::PENDING,
            'ACTIVE' => self::ACTIVE,
            'INACTIVE' => self::INACTIVE,
            'APPROVED' => self::APPROVED,
        ];
    }

    /**
     * Get human-readable labels
     */
    public static function labels(): array
    {
        return [
            self::PENDING => 'Pending',
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::APPROVED => 'Approved',
        ];
    }
}
