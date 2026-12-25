<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum IssuedDocumentStatus: string
{
    case Issued = 'issued';
    case Revoked = 'revoked';
}
