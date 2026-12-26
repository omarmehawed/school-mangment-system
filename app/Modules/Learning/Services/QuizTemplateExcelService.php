<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\LmsQuiz;
use App\Modules\Learning\Models\LmsQuizTemplate;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Support\Exports\XlsxExporter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use SimpleXMLElement;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Shared Quiz Templates Excel (.xlsx) Export & Validated Import Service.
 *
 * - Exports strictly versioned schema (v1.0) with ZERO student data via XlsxExporter.
 * - Parses uploaded .xlsx files via ZipArchive + SimpleXMLElement (supports both inlineStr and sharedStrings).
 * - Returns row-level validation errors on preview and NEVER silently skips invalid rows on confirm.
 * - Creates an independent unpublished quiz (`draft`) or reusable template copy for the receiving teacher.
 */
final class QuizTemplateExcelService
{
    public const string SCHEMA_VERSION = '1.0';

    /** @var list<string> */
    public const array HEADERS = [
        'schema_version',
        'question_order',
        'question_type',
        'question_text',
        'points',
        'difficulty',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'explanation',
    ];

    /** @var list<string> */
    private const array SUPPORTED_TYPES = [
        'mcq',
        'true_false',
        'short_answer',
        'essay',
        'fill_in_blank',
    ];

    /** @var list<string> */
    private const array SUPPORTED_DIFFICULTIES = [
        'easy',
        'medium',
        'hard',
    ];

    public function __construct(
        private readonly LmsQuizService $quizService,
    ) {}

    /**
     * Exports an LmsQuiz (questions & options only — NO student data) to a versioned .xlsx file.
     */
    public function exportQuiz(LmsQuiz $quiz): BinaryFileResponse
    {
        $quiz->loadMissing(['quizQuestions.question.options']);

        $rows = [];
        foreach ($quiz->quizQuestions as $idx => $qq) {
            $question = $qq->question;
            if ($question === null) {
                continue;
            }

            $options = $question->options->values();
            $optTexts = [
                $options->get(0) !== null ? $options->get(0)->text : '',
                $options->get(1) !== null ? $options->get(1)->text : '',
                $options->get(2) !== null ? $options->get(2)->text : '',
                $options->get(3) !== null ? $options->get(3)->text : '',
            ];

            $correctAnswer = $this->resolveExportCorrectAnswer($question);

            $rows[] = [
                self::SCHEMA_VERSION,
                $qq->display_order ?: ($idx + 1),
                $question->type->value,
                $question->text,
                (float) $qq->points,
                $question->difficulty->value,
                $optTexts[0],
                $optTexts[1],
                $optTexts[2],
                $optTexts[3],
                $correctAnswer,
                (string) ($question->explanation ?? ''),
            ];
        }

        $safeSlug = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $quiz->title) ?: 'quiz';

        return XlsxExporter::download(
            filename: "quiz_template_{$safeSlug}_v1.xlsx",
            sheetTitle: 'QuizTemplate_v1',
            headers: self::HEADERS,
            rows: $rows,
        );
    }

    /**
     * Exports an LmsQuizTemplate (NO student data) to a versioned .xlsx file.
     */
    public function exportTemplate(LmsQuizTemplate $template): BinaryFileResponse
    {
        $snapshot = is_array($template->questions_snapshot) ? $template->questions_snapshot : [];
        $rows = [];

        foreach ($snapshot as $idx => $qData) {
            $rawOpts = is_array($qData['options'] ?? null) ? array_values($qData['options']) : [];
            $optTexts = ['', '', '', ''];
            $correctLetter = '';
            $letters = ['A', 'B', 'C', 'D'];

            for ($i = 0; $i < 4; $i++) {
                if (isset($rawOpts[$i]) && is_array($rawOpts[$i])) {
                    $optTexts[$i] = (string) ($rawOpts[$i]['text'] ?? '');
                    if (! empty($rawOpts[$i]['is_correct']) && $correctLetter === '') {
                        $correctLetter = $letters[$i];
                    }
                }
            }

            $type = (string) ($qData['type'] ?? 'mcq');
            $correctAnswer = in_array($type, ['mcq', 'true_false'], true)
                ? $correctLetter
                : (string) ($qData['exact_match_answer'] ?? '');

            $rows[] = [
                $template->schema_version ?: self::SCHEMA_VERSION,
                (int) ($qData['order'] ?? ($idx + 1)),
                $type,
                (string) ($qData['text'] ?? ''),
                (float) ($qData['points'] ?? 1.0),
                (string) ($qData['difficulty'] ?? 'medium'),
                $optTexts[0],
                $optTexts[1],
                $optTexts[2],
                $optTexts[3],
                $correctAnswer,
                (string) ($qData['explanation'] ?? ''),
            ];
        }

        $safeSlug = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $template->title) ?: 'template';

        return XlsxExporter::download(
            filename: "quiz_template_{$safeSlug}_v1.xlsx",
            sheetTitle: 'QuizTemplate_v1',
            headers: self::HEADERS,
            rows: $rows,
        );
    }

    /**
     * Parses and validates an uploaded .xlsx quiz template file, returning a full preview with row-level errors.
     * NEVER silently skips invalid rows.
     *
     * @return array{
     *     valid: bool,
     *     schema_version: string,
     *     total_rows: int,
     *     valid_rows: int,
     *     invalid_rows: int,
     *     rows: list<array<string, mixed>>,
     *     errors: list<array{row_number: int, field: string, message: string}>
     * }
     */
    public function previewImport(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if ($path === false || ! is_file($path)) {
            throw ValidationException::withMessages([
                'file' => 'Uploaded .xlsx file cannot be read.',
            ]);
        }

        try {
            $rawRows = $this->readXlsxRows($path);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'file' => $e->getMessage(),
            ]);
        }

        if ($rawRows === []) {
            return [
                'valid' => false,
                'schema_version' => self::SCHEMA_VERSION,
                'total_rows' => 0,
                'valid_rows' => 0,
                'invalid_rows' => 0,
                'rows' => [],
                'errors' => [
                    [
                        'row_number' => 1,
                        'field' => 'file',
                        'message' => 'The uploaded workbook is empty.',
                    ],
                ],
            ];
        }

        $headerRow = array_shift($rawRows);
        $headers = array_map(static function (string $h): string {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', trim($h)) ?? trim($h);

            return strtolower(preg_replace('/[\s\-]+/', '_', $clean) ?? $clean);
        }, $headerRow);

        $errors = [];
        $requiredHeaders = ['schema_version', 'question_type', 'question_text', 'points'];
        foreach ($requiredHeaders as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                $errors[] = [
                    'row_number' => 1,
                    'field' => $requiredHeader,
                    'message' => "Missing required header column: {$requiredHeader}.",
                ];
            }
        }

        if ($errors !== []) {
            return [
                'valid' => false,
                'schema_version' => self::SCHEMA_VERSION,
                'total_rows' => count($rawRows),
                'valid_rows' => 0,
                'invalid_rows' => count($rawRows),
                'rows' => [],
                'errors' => $errors,
            ];
        }

        $parsedRows = [];
        $validCount = 0;
        $invalidCount = 0;
        $detectedVersion = self::SCHEMA_VERSION;

        foreach ($rawRows as $rowIndex => $cells) {
            $excelRowNumber = $rowIndex + 2; // Row 1 is headers
            $assoc = [];
            $hasAnyContent = false;

            foreach ($headers as $colIdx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = trim($cells[$colIdx] ?? '');
                if ($val !== '') {
                    $hasAnyContent = true;
                }
                $assoc[$key] = $val;
            }

            if (! $hasAnyContent) {
                continue;
            }

            $rowErrors = $this->validateRow($assoc, $excelRowNumber);
            if ($assoc['schema_version'] !== '') {
                $detectedVersion = $assoc['schema_version'];
            }

            $normalized = $this->normalizeRow($assoc, count($parsedRows) + 1);
            $normalized['row_number'] = $excelRowNumber;
            $normalized['is_valid'] = $rowErrors === [];
            $normalized['row_errors'] = $rowErrors;

            $parsedRows[] = $normalized;

            if ($rowErrors === []) {
                $validCount++;
            } else {
                $invalidCount++;
                foreach ($rowErrors as $err) {
                    $errors[] = $err;
                }
            }
        }

        if ($parsedRows === []) {
            $errors[] = [
                'row_number' => 2,
                'field' => 'file',
                'message' => 'No question rows were found in the uploaded workbook.',
            ];
        }

        return [
            'valid' => $errors === [] && $parsedRows !== [],
            'schema_version' => $detectedVersion,
            'total_rows' => count($parsedRows),
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidCount,
            'rows' => $parsedRows,
            'errors' => $errors,
        ];
    }

    /**
     * Confirms import of validated rows (either from a re-uploaded .xlsx file or validated preview payload),
     * refusing to import if ANY row has validation errors.
     * Creates an independent unpublished (`draft`) quiz or reusable template for the receiving teacher.
     *
     * @param  array{
     *     target_type: 'quiz'|'template',
     *     title: string,
     *     description?: string|null,
     *     subject_id?: int|null,
     *     academic_year_id?: int|null,
     *     branch_id?: int|null,
     *     target_class_ids?: list<int>,
     *     duration_minutes?: int,
     *     is_shared?: bool
     * }  $options
     * @return array{target_type: 'quiz'|'template', quiz?: LmsQuiz, template?: LmsQuizTemplate, imported_questions: int}
     */
    public function confirmImport(UploadedFile $file, array $options, User $actor): array
    {
        $preview = $this->previewImport($file);

        if (! $preview['valid']) {
            throw ValidationException::withMessages([
                'file' => sprintf(
                    'Import aborted: %d validation error(s) found across %d invalid row(s). Fix all rows before importing.',
                    count($preview['errors']),
                    $preview['invalid_rows'],
                ),
                'row_errors' => array_map(
                    static fn (array $e): string => "Row {$e['row_number']} ({$e['field']}): {$e['message']}",
                    $preview['errors'],
                ),
            ]);
        }

        $targetType = $options['target_type'];

        if ($targetType === 'template') {
            $snapshot = array_map(static fn (array $row): array => [
                'order' => $row['question_order'],
                'type' => $row['question_type'],
                'difficulty' => $row['difficulty'],
                'text' => $row['question_text'],
                'points' => $row['points'],
                'exact_match_answer' => $row['exact_match_answer'],
                'explanation' => $row['explanation'],
                'options' => $row['options'],
            ], $preview['rows']);

            $template = LmsQuizTemplate::query()->create([
                'title' => trim($options['title']),
                'description' => isset($options['description']) ? (string) $options['description'] : null,
                'subject_id' => isset($options['subject_id']) ? (int) $options['subject_id'] : null,
                'branch_id' => isset($options['branch_id']) ? (int) $options['branch_id'] : null,
                'created_by' => $actor->id,
                'schema_version' => self::SCHEMA_VERSION,
                'config' => [
                    'duration_minutes' => max(1, (int) ($options['duration_minutes'] ?? 30)),
                ],
                'questions_snapshot' => $snapshot,
                'is_shared' => (bool) ($options['is_shared'] ?? true),
            ]);

            return [
                'target_type' => 'template',
                'template' => $template,
                'imported_questions' => count($snapshot),
            ];
        }

        // target_type === 'quiz': create an independent unpublished (draft) quiz copy for the receiving teacher
        $subjectId = (int) ($options['subject_id'] ?? 0);
        $academicYearId = (int) ($options['academic_year_id'] ?? 0);
        $branchId = (int) ($options['branch_id'] ?? 0);

        if ($subjectId <= 0 || $academicYearId <= 0 || $branchId <= 0) {
            throw ValidationException::withMessages([
                'subject_id' => 'subject_id, academic_year_id, and branch_id are required to import as a quiz.',
            ]);
        }

        $quiz = DB::transaction(function () use ($preview, $options, $subjectId, $academicYearId, $branchId, $actor): LmsQuiz {
            $quiz = $this->quizService->createQuiz([
                'title' => trim($options['title']),
                'description' => $options['description'] ?? null,
                'subject_id' => $subjectId,
                'academic_year_id' => $academicYearId,
                'branch_id' => $branchId,
                'duration_minutes' => max(1, (int) ($options['duration_minutes'] ?? 30)),
            ], $options['target_class_ids'] ?? [], $actor);

            $items = [];
            foreach ($preview['rows'] as $row) {
                $question = Question::query()->create([
                    'subject_id' => $subjectId,
                    'type' => QuestionType::from((string) $row['question_type']),
                    'difficulty' => QuestionDifficulty::from((string) $row['difficulty']),
                    'text' => (string) $row['question_text'],
                    'default_points' => number_format((float) $row['points'], 2, '.', ''),
                    'exact_match_answer' => $row['exact_match_answer'],
                    'explanation' => $row['explanation'],
                    'created_by' => $actor->id,
                    'status' => 'active',
                ]);

                if (is_array($row['options'])) {
                    foreach ($row['options'] as $opt) {
                        QuestionOption::query()->create([
                            'question_id' => $question->id,
                            'text' => (string) $opt['text'],
                            'is_correct' => (bool) $opt['is_correct'],
                            'display_order' => (int) $opt['display_order'],
                        ]);
                    }
                }

                $items[] = [
                    'question_id' => $question->id,
                    'points' => (float) $row['points'],
                    'display_order' => (int) $row['question_order'],
                ];
            }

            return $this->quizService->syncQuestions($quiz, $items);
        });

        return [
            'target_type' => 'quiz',
            'quiz' => $quiz,
            'imported_questions' => count($preview['rows']),
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @return list<array{row_number: int, field: string, message: string}>
     */
    private function validateRow(array $row, int $rowNumber): array
    {
        $errors = [];

        $version = $row['schema_version'] ?? '';
        if ($version !== self::SCHEMA_VERSION) {
            $errors[] = [
                'row_number' => $rowNumber,
                'field' => 'schema_version',
                'message' => sprintf('Unsupported schema_version "%s". Expected "%s".', $version, self::SCHEMA_VERSION),
            ];
        }

        $type = strtolower($row['question_type'] ?? '');
        if (! in_array($type, self::SUPPORTED_TYPES, true)) {
            $errors[] = [
                'row_number' => $rowNumber,
                'field' => 'question_type',
                'message' => sprintf(
                    'Invalid question_type "%s". Allowed: %s.',
                    $type,
                    implode(', ', self::SUPPORTED_TYPES),
                ),
            ];
        }

        $text = trim($row['question_text'] ?? '');
        if ($text === '') {
            $errors[] = [
                'row_number' => $rowNumber,
                'field' => 'question_text',
                'message' => 'question_text is required.',
            ];
        }

        $rawPoints = $row['points'] ?? '';
        if ($rawPoints === '' || ! is_numeric($rawPoints) || (float) $rawPoints <= 0) {
            $errors[] = [
                'row_number' => $rowNumber,
                'field' => 'points',
                'message' => 'points must be a positive number.',
            ];
        }

        $difficulty = strtolower($row['difficulty'] ?? 'medium');
        if ($difficulty !== '' && ! in_array($difficulty, self::SUPPORTED_DIFFICULTIES, true)) {
            $errors[] = [
                'row_number' => $rowNumber,
                'field' => 'difficulty',
                'message' => sprintf('Invalid difficulty "%s". Allowed: easy, medium, hard.', $difficulty),
            ];
        }

        $options = $this->extractOptionsMap($row);
        $correct = trim($row['correct_answer'] ?? '');

        if ($type === 'mcq') {
            if (count($options) < 2) {
                $errors[] = [
                    'row_number' => $rowNumber,
                    'field' => 'option_a',
                    'message' => 'MCQ questions require at least 2 non-empty options.',
                ];
            }

            $upperCorrect = strtoupper($correct);
            $matchesLetter = array_key_exists($upperCorrect, $options);
            $matchesText = in_array($correct, array_values($options), true);
            if ($correct === '' || (! $matchesLetter && ! $matchesText)) {
                $errors[] = [
                    'row_number' => $rowNumber,
                    'field' => 'correct_answer',
                    'message' => 'MCQ correct_answer must match an option letter (A, B, C, D) or exact option text.',
                ];
            }
        } elseif ($type === 'true_false') {
            $normalizedTf = strtolower($correct);
            if (! in_array($normalizedTf, ['true', 'false', 'a', 'b'], true)) {
                $errors[] = [
                    'row_number' => $rowNumber,
                    'field' => 'correct_answer',
                    'message' => 'true_false correct_answer must be True, False, A, or B.',
                ];
            }
        } elseif ($type === 'fill_in_blank' && $correct === '') {
            $errors[] = [
                'row_number' => $rowNumber,
                'field' => 'correct_answer',
                'message' => 'fill_in_blank questions require a non-empty correct_answer.',
            ];
        }

        return $errors;
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row, int $fallbackOrder): array
    {
        $type = strtolower($row['question_type'] ?? 'mcq');
        $difficulty = strtolower($row['difficulty'] ?? 'medium');
        if (! in_array($difficulty, self::SUPPORTED_DIFFICULTIES, true)) {
            $difficulty = 'medium';
        }

        $order = isset($row['question_order']) && is_numeric($row['question_order']) && (int) $row['question_order'] > 0
            ? (int) $row['question_order']
            : $fallbackOrder;
        $points = is_numeric($row['points'] ?? null) ? (float) $row['points'] : 1.0;
        $correct = trim($row['correct_answer'] ?? '');

        $normalizedOptions = [];
        $exactMatch = null;

        if ($type === 'mcq') {
            $optionsMap = $this->extractOptionsMap($row);
            $upperCorrect = strtoupper($correct);
            $idx = 1;
            foreach ($optionsMap as $letter => $optText) {
                $isCorrect = $letter === $upperCorrect || $optText === $correct;
                $normalizedOptions[] = [
                    'text' => $optText,
                    'is_correct' => $isCorrect,
                    'display_order' => $idx++,
                ];
            }
        } elseif ($type === 'true_false') {
            $optA = trim($row['option_a'] ?? '') !== '' ? trim($row['option_a']) : 'True';
            $optB = trim($row['option_b'] ?? '') !== '' ? trim($row['option_b']) : 'False';
            $isTrue = in_array(strtolower($correct), ['true', 'a'], true);
            $normalizedOptions = [
                ['text' => $optA, 'is_correct' => $isTrue, 'display_order' => 1],
                ['text' => $optB, 'is_correct' => ! $isTrue, 'display_order' => 2],
            ];
        } elseif (in_array($type, ['fill_in_blank', 'short_answer'], true)) {
            $exactMatch = $correct !== '' ? $correct : null;
        }

        return [
            'schema_version' => $row['schema_version'] ?? self::SCHEMA_VERSION,
            'question_order' => $order,
            'question_type' => $type,
            'question_text' => trim($row['question_text'] ?? ''),
            'points' => $points,
            'difficulty' => $difficulty,
            'options' => $normalizedOptions,
            'correct_answer' => $correct,
            'exact_match_answer' => $exactMatch,
            'explanation' => trim($row['explanation'] ?? '') !== '' ? trim($row['explanation']) : null,
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, string>
     */
    private function extractOptionsMap(array $row): array
    {
        $map = [];
        foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $key) {
            $val = trim($row[$key] ?? '');
            if ($val !== '') {
                $map[$letter] = $val;
            }
        }

        return $map;
    }

    private function resolveExportCorrectAnswer(Question $question): string
    {
        if (in_array($question->type, [QuestionType::Mcq, QuestionType::TrueFalse], true)) {
            $letters = ['A', 'B', 'C', 'D'];
            foreach ($question->options->values() as $idx => $opt) {
                if ($opt->is_correct && isset($letters[$idx])) {
                    return $letters[$idx];
                }
            }

            return '';
        }

        return (string) ($question->exact_match_answer ?? '');
    }

    /**
     * Reads all rows from sheet1.xml of an .xlsx archive using ZipArchive + SimpleXMLElement.
     *
     * @return list<list<string>>
     */
    private function readXlsxRows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to open uploaded file as a valid .xlsx archive.');
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if (is_string($sharedXml)) {
                $ss = simplexml_load_string($sharedXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                if ($ss instanceof SimpleXMLElement) {
                    foreach ($ss->si as $si) {
                        $text = '';
                        if (isset($si->t)) {
                            $text = (string) $si->t;
                        } elseif (isset($si->r)) {
                            foreach ($si->r as $run) {
                                $text .= (string) $run->t;
                            }
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if (! is_string($sheetXml)) {
                throw new RuntimeException('XLSX workbook does not contain xl/worksheets/sheet1.xml.');
            }

            $sheet = simplexml_load_string($sheetXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if (! $sheet instanceof SimpleXMLElement || ! isset($sheet->sheetData)) {
                return [];
            }

            $rows = [];
            foreach ($sheet->sheetData->row as $rowNode) {
                $rowCells = [];
                $colCursor = 0;

                foreach ($rowNode->c as $cell) {
                    $attrs = $cell->attributes();
                    $ref = $attrs !== null && isset($attrs['r']) ? (string) $attrs['r'] : '';
                    $type = $attrs !== null && isset($attrs['t']) ? (string) $attrs['t'] : '';

                    if ($ref !== '' && preg_match('/^([A-Z]+)/', $ref, $m) === 1) {
                        $colIdx = $this->columnLettersToIndex($m[1]);
                        while ($colCursor < $colIdx) {
                            $rowCells[] = '';
                            $colCursor++;
                        }
                    }

                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = isset($cell->is->t) ? (string) $cell->is->t : '';
                    } else {
                        $value = isset($cell->v) ? (string) $cell->v : '';
                    }

                    $rowCells[] = $value;
                    $colCursor++;
                }

                $rows[] = $rowCells;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function columnLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }
}
