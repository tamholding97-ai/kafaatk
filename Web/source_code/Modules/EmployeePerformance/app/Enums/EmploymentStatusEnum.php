<?php

namespace Modules\EmployeePerformance\Enums;

use function array_column;

enum EmploymentStatusEnum: string
{
    case Permanent = 'Permanent';
    case OnProbation = 'On Probation';

    public static function toArray(): array
    {
        return array_column(self::cases(), 'value', 'value');
    }
}
