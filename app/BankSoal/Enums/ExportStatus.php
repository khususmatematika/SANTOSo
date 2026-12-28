<?php

declare(strict_types=1);

namespace App\BankSoal\Enums;

enum ExportStatus: string
{
    case Queued = 'queued';
    case Ready = 'ready';
    case Failed = 'failed';
}
