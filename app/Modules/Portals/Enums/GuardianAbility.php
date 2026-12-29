<?php

declare(strict_types=1);

namespace App\Modules\Portals\Enums;

enum GuardianAbility: string
{
    case Any = 'any';
    case Academic = 'academic';
    case Financial = 'financial';
    case Pay = 'pay';
    case Documents = 'documents';
    case Summons = 'summons';
    case Requests = 'requests';
}
