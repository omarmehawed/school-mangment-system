<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Services;

use App\Models\User;
use App\Modules\StudentAffairs\Models\ConsentForm;
use App\Modules\StudentAffairs\Models\ConsentFormResponse;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ConsentFormService
{
    /**
     * Publishes a consent form, idempotently creates pending responses for targeted active students,
     * and notifies linked guardian accounts.
     *
     * @return array{targeted_count: int, notified_count: int}
     */
    public function publish(ConsentForm $form, int $actorId): array
    {
        return DB::transaction(function () use ($form, $actorId): array {
            $students = $this->resolveTargetedStudents($form);

            $now = now();
            $createdStudentIds = [];

            foreach ($students as $student) {
                $response = ConsentFormResponse::query()->firstOrCreate(
                    [
                        'consent_form_id' => $form->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'decision' => ConsentFormResponse::DECISION_PENDING,
                    ],
                );
                if ($response->wasRecentlyCreated) {
                    $createdStudentIds[] = $student->id;
                }
            }

            $form->update([
                'status' => ConsentForm::STATUS_PUBLISHED,
                'published_at' => $form->published_at ?? $now,
                'updated_by' => $actorId,
            ]);

            $notified = $this->notifyGuardians($form, $students->pluck('id')->all(), false);

            return [
                'targeted_count' => $students->count(),
                'notified_count' => $notified,
            ];
        });
    }

    /**
     * Sends in-app reminder notifications to guardians of all students still in `pending` status.
     */
    public function remindPending(ConsentForm $form): int
    {
        $pending = ConsentFormResponse::query()
            ->where('consent_form_id', $form->id)
            ->where('decision', ConsentFormResponse::DECISION_PENDING)
            ->get(['id', 'student_id']);

        if ($pending->isEmpty()) {
            return 0;
        }

        ConsentFormResponse::query()
            ->whereIn('id', $pending->pluck('id'))
            ->update(['reminded_at' => now()]);

        return $this->notifyGuardians($form, $pending->pluck('student_id')->all(), true);
    }

    /**
     * Records a guardian's digital signature and decision for a student's consent response.
     */
    public function signResponse(
        ConsentFormResponse $response,
        User $user,
        ?Guardian $guardian,
        string $decision,
        string $signatureDataUrl,
        ?string $notes,
        ?string $ip,
        ?string $userAgent,
    ): ConsentFormResponse {
        if ($response->isSigned()) {
            throw new \RuntimeException(__('This consent form has already been signed and locked.'));
        }

        $form = $response->form;
        if ($form === null || $form->status !== ConsentForm::STATUS_PUBLISHED) {
            throw new \RuntimeException(__('This consent form is no longer open for signing.'));
        }

        $binary = $this->decodeSignaturePng($signatureDataUrl);
        if ($binary === null) {
            throw new \InvalidArgumentException(__('A valid drawn signature is required.'));
        }

        $verificationCode = strtoupper('CNS-'.Str::random(4).'-'.Str::random(6));
        $path = "consents/signatures/{$form->id}/{$response->student_id}_{$verificationCode}.png";
        Storage::disk('local')->put($path, $binary);

        $response->update([
            'guardian_id' => $guardian?->id,
            'user_id' => $user->id,
            'decision' => $decision,
            'notes' => $notes !== null ? trim($notes) : null,
            'signature_path' => $path,
            'signed_at' => now(),
            'signed_ip' => $ip ? Str::limit($ip, 45, '') : null,
            'signed_user_agent' => $userAgent ? Str::limit($userAgent, 500, '') : null,
            'verification_code' => $verificationCode,
        ]);

        return $response->fresh() ?? $response;
    }

    /**
     * Decodes a base64 PNG/WebP data URI and rejects empty/corrupt images.
     */
    public function decodeSignaturePng(string $dataUrl): ?string
    {
        if (! preg_match('/^data:image\/(png|webp);base64,([A-Za-z0-9+\/=]+)$/', trim($dataUrl), $matches)) {
            return null;
        }

        $decoded = base64_decode($matches[2], true);
        if ($decoded === false || strlen($decoded) < 60) {
            return null;
        }

        return $decoded;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Student>
     */
    public function resolveTargetedStudents(ConsentForm $form): \Illuminate\Database\Eloquent\Collection
    {
        $targetIds = is_array($form->target_ids) ? array_map('intval', $form->target_ids) : [];

        $query = Student::query()->where('status', 'active');

        if ($form->branch_id !== null) {
            $query->whereHas('enrollments', static fn (Builder $eq) => $eq->where('branch_id', $form->branch_id));
        }

        if ($form->target_scope === 'specific_students') {
            $query->whereIn('id', $targetIds !== [] ? $targetIds : [0]);
        } elseif ($form->target_scope === 'specific_grades') {
            $query->whereHas('enrollments', static function (Builder $eq) use ($targetIds, $form): void {
                $eq->whereIn('grade_level_id', $targetIds !== [] ? $targetIds : [0])
                    ->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->when($form->academic_year_id !== null, static fn (Builder $q) => $q->where('academic_year_id', $form->academic_year_id));
            });
        } else {
            $query->whereHas('enrollments', static function (Builder $eq) use ($form): void {
                $eq->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->when($form->academic_year_id !== null, static fn (Builder $q) => $q->where('academic_year_id', $form->academic_year_id));
            });
        }

        return $query->get(['id', 'student_number', 'first_name', 'father_full_name']);
    }

    /**
     * @param  list<int>  $studentIds
     */
    private function notifyGuardians(ConsentForm $form, array $studentIds, bool $isReminder): int
    {
        if ($studentIds === []) {
            return 0;
        }

        $guardianUserIds = DB::table('student_guardians')
            ->join('guardians', 'guardians.id', '=', 'student_guardians.guardian_id')
            ->whereIn('student_guardians.student_id', $studentIds)
            ->whereNotNull('guardians.user_id')
            ->distinct()
            ->pluck('guardians.user_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($guardianUserIds === []) {
            return 0;
        }

        $now = now();
        $rows = [];
        foreach ($guardianUserIds as $uid) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\ConsentFormNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $uid,
                'data' => json_encode([
                    'title' => $isReminder ? "Reminder: {$form->title_en}" : $form->title_en,
                    'title_ar' => $isReminder ? "تذكير: {$form->title_ar}" : $form->title_ar,
                    'body' => $isReminder
                        ? 'Please review and sign the pending digital consent form.'
                        : 'A new digital consent form requires your review and signature.',
                    'url' => '/portal/parent/consents',
                    'consent_form_id' => $form->id,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('notifications')->insert($rows);

        return count($rows);
    }
}
