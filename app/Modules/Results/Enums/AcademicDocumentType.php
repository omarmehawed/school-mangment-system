<?php

declare(strict_types=1);

namespace App\Modules\Results\Enums;

enum AcademicDocumentType: string
{
    case TermReportCard = 'term_report_card';
    case AnnualReportCard = 'annual_report_card';
    case Transcript = 'transcript';
    case StatementOfResults = 'statement_of_results';
    case PromotionCertificate = 'promotion_certificate';
    case GraduationCertificate = 'graduation_certificate';
}
