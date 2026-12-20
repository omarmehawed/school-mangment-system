<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Enums\AuthEventType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class SessionManagementService
{
    public function __construct(
        private readonly AuthenticationLogService $authLogs,
    ) {}

    /**
     * @return list<array{id: string, ip_address: string|null, user_agent: string|null, last_activity: string, is_current: bool}>
     */
    public function listForUser(User $user, ?string $currentSessionId = null): array
    {
        if (! $this->supportsDatabaseSessions()) {
            return [];
        }

        $table = (string) Config::get('session.table', 'sessions');

        $rows = DB::table($table)
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);

        $sessions = [];
        foreach ($rows as $row) {
            $sessions[] = [
                'id' => (string) $row->id,
                'ip_address' => is_string($row->ip_address) ? $row->ip_address : null,
                'user_agent' => is_string($row->user_agent) ? $row->user_agent : null,
                'last_activity' => Carbon::createFromTimestamp((int) $row->last_activity)->toIso8601String(),
                'is_current' => $currentSessionId !== null && (string) $row->id === $currentSessionId,
            ];
        }

        return $sessions;
    }

    public function revokeSession(User $user, string $sessionId, ?User $actor = null): bool
    {
        if (! $this->supportsDatabaseSessions()) {
            return false;
        }

        $table = (string) Config::get('session.table', 'sessions');

        $deleted = DB::table($table)
            ->where('user_id', $user->id)
            ->where('id', $sessionId)
            ->delete();

        if ($deleted > 0) {
            $this->authLogs->record(
                eventType: AuthEventType::SessionRevoked,
                result: 'success',
                user: $user,
                metadata: [
                    'scope' => 'single',
                    'actor_id' => $actor?->id,
                ],
            );

            return true;
        }

        return false;
    }

    public function revokeAllSessions(User $user, ?string $exceptSessionId = null, ?User $actor = null): int
    {
        $deleted = 0;

        if ($this->supportsDatabaseSessions()) {
            $table = (string) Config::get('session.table', 'sessions');
            $query = DB::table($table)->where('user_id', $user->id);

            if ($exceptSessionId !== null) {
                $query->where('id', '!=', $exceptSessionId);
            }

            $deleted = $query->delete();
        }

        if ($exceptSessionId === null) {
            $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
        }

        $this->authLogs->record(
            eventType: AuthEventType::SessionRevoked,
            result: 'success',
            user: $user,
            metadata: [
                'scope' => $exceptSessionId === null ? 'all' : 'other',
                'revoked_count' => $deleted,
                'actor_id' => $actor?->id,
            ],
        );

        return $deleted;
    }

    private function supportsDatabaseSessions(): bool
    {
        $table = (string) Config::get('session.table', 'sessions');

        return Schema::hasTable($table);
    }
}
