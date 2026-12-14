<?php

namespace Modules\EmployeePerformance\Enums;

use function array_column;

enum LeaveStatusEnum: string
{
    case Less = 'Less';
    case Moderate = 'Moderate';
    case High = 'High';
    case Excessive = 'Excessive';

    public static function toArray(): array
    {
        return array_column(self::cases(), 'value', 'value');
    }
}
