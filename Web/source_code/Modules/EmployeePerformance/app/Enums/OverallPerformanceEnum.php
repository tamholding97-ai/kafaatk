<?php

namespace Modules\EmployeePerformance\Enums;

use function array_column;

enum OverallPerformanceEnum: string
{
    case BelowAverage = 'Below Average';
    case Average = 'Average';
    case Good = 'Good';

    public static function toArray(): array
    {
        return array_column(self::cases(), 'value', 'value');
    }
}
