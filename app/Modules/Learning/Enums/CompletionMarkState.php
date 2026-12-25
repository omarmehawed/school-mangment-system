<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum CompletionMarkState: string
{
    case Done = 'done';
    case Partial = 'partial';
    case NotDone = 'not_done';
}
