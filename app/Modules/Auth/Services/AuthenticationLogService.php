<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Models\AuthenticationLog;
use Illuminate\Http\Request;

final class AuthenticationLogService
{
    /**
     * @var list<string>
     */
    private const array SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'secret',
        'recovery_code',
    ];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        AuthEventType $eventType,
        string $result,
        ?User $user = null,
        ?string $attemptedIdentifier = null,
        ?Request $request = null,
        array $metadata = [],
    ): AuthenticationLog {
        $req = $request ?? (app()->runningInConsole() ? null : request());

        return AuthenticationLog::query()->create([
            'user_id' => $user?->id,
            'attempted_identifier' => $attemptedIdentifier ?? $user?->username,
            'event_type' => $eventType,
            'result' => $result,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'metadata' => $this->sanitizeMetadata($metadata),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>|null
     */
    private function sanitizeMetadata(array $metadata): ?array
    {
        if ($metadata === []) {
            return null;
        }

        $sanitized = [];
        foreach ($metadata as $key => $value) {
            $lower = strtolower((string) $key);
            $blocked = false;
            foreach (self::SENSITIVE_KEYS as $sensitive) {
                if (str_contains($lower, $sensitive)) {
                    $blocked = true;
                    break;
                }
            }
            if (! $blocked) {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized === [] ? null : $sanitized;
    }
}
