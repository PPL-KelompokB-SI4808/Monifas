<?php

namespace App\Enums;

enum RepairExecutionStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::InProgress => 'Sedang Dikerjakan',
            self::Completed => 'Selesai',
        };
    }
}
