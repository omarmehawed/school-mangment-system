/**
 * Hybrid IndexedDB Local Persistence & Offline Submission Queue for Online Exams.
 *
 * - Stores queued answers & pending-submission snapshots in IndexedDB (`sms_exam_offline_db`, store `exam_attempt_queue`)
 *   keyed by `${userId}:${attemptId}` so shared devices never leak across users or attempts.
 * - Requests persistent storage (`navigator.storage?.persist?.()`) gracefully where supported.
 * - Gracefully degrades to an in-memory map if IndexedDB is unavailable in restricted contexts.
 */

const DB_NAME = 'sms_exam_offline_db';
const DB_VERSION = 1;
const STORE_NAME = 'exam_attempt_queue';

export type QueuedExamAnswer = {
    question_id: number;
    answer_payload: Record<string, unknown> | null;
    sequence_number: number;
    flagged_for_review: boolean;
    saved_at: string;
};

export type AttemptQueueRecord = {
    key: string; // `${userId}:${attemptId}`
    user_id: number | string;
    attempt_id: number;
    answers: Record<number, QueuedExamAnswer>;
    last_sequence_number: number;
    pending_submission: boolean;
    local_finalized_at: string | null;
    updated_at: string;
};

export type SyncOfflineResponse = {
    attempt_id: number;
    status: string;
    synced_count: number;
    skipped_stale_count: number;
    last_sequence_number: number;
    submitted_at: string | null;
    local_finalized_at: string | null;
    server_time: string;
};

const memoryFallbackStore = new Map<string, AttemptQueueRecord>();
let persistRequested = false;

function buildKey(userId: number | string, attemptId: number): string {
    return `${String(userId)}:${String(attemptId)}`;
}

function isIndexedDbAvailable(): boolean {
    return typeof window !== 'undefined' && typeof window.indexedDB !== 'undefined';
}

export async function requestPersistentStorage(): Promise<boolean> {
    if (persistRequested) {
        return true;
    }
    persistRequested = true;
    try {
        if (typeof navigator !== 'undefined' && navigator.storage && typeof navigator.storage.persist === 'function') {
            return await navigator.storage.persist();
        }
    } catch {
        // Ignore storage persistence errors in restricted browsers
    }
    return false;
}

function openDatabase(): Promise<IDBDatabase | null> {
    if (!isIndexedDbAvailable()) {
        return Promise.resolve(null);
    }

    return new Promise((resolve) => {
        try {
            const request = window.indexedDB.open(DB_NAME, DB_VERSION);

            request.onupgradeneeded = () => {
                const db = request.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME, { keyPath: 'key' });
                }
            };

            request.onsuccess = () => {
                resolve(request.result);
            };

            request.onerror = () => {
                resolve(null);
            };
        } catch {
            resolve(null);
        }
    });
}

async function readRecord(userId: number | string, attemptId: number): Promise<AttemptQueueRecord | null> {
    const key = buildKey(userId, attemptId);
    const db = await openDatabase();

    if (!db) {
        return memoryFallbackStore.get(key) ?? null;
    }

    return new Promise((resolve) => {
        try {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const store = tx.objectStore(STORE_NAME);
            const req = store.get(key);

            req.onsuccess = () => {
                resolve((req.result as AttemptQueueRecord | undefined) ?? null);
            };
            req.onerror = () => {
                resolve(memoryFallbackStore.get(key) ?? null);
            };
            tx.oncomplete = () => {
                db.close();
            };
        } catch {
            db.close();
            resolve(memoryFallbackStore.get(key) ?? null);
        }
    });
}

async function writeRecord(record: AttemptQueueRecord): Promise<void> {
    memoryFallbackStore.set(record.key, record);
    const db = await openDatabase();
    if (!db) {
        return;
    }

    await new Promise<void>((resolve) => {
        try {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            const store = tx.objectStore(STORE_NAME);
            store.put(record);
            tx.oncomplete = () => {
                db.close();
                resolve();
            };
            tx.onerror = () => {
                db.close();
                resolve();
            };
        } catch {
            db.close();
            resolve();
        }
    });
}

async function deleteRecord(userId: number | string, attemptId: number): Promise<void> {
    const key = buildKey(userId, attemptId);
    memoryFallbackStore.delete(key);
    const db = await openDatabase();
    if (!db) {
        return;
    }

    await new Promise<void>((resolve) => {
        try {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            const store = tx.objectStore(STORE_NAME);
            store.delete(key);
            tx.oncomplete = () => {
                db.close();
                resolve();
            };
            tx.onerror = () => {
                db.close();
                resolve();
            };
        } catch {
            db.close();
            resolve();
        }
    });
}

/**
 * Saves or updates a queued answer in IndexedDB with monotonic sequence protection.
 */
export async function saveQueuedAnswer(
    userId: number | string,
    attemptId: number,
    answer: {
        question_id: number;
        answer_payload: Record<string, unknown> | null;
        sequence_number: number;
        flagged_for_review: boolean;
    },
): Promise<AttemptQueueRecord> {
    void requestPersistentStorage();

    const key = buildKey(userId, attemptId);
    const existing = await readRecord(userId, attemptId);
    const now = new Date().toISOString();

    const record: AttemptQueueRecord = existing ?? {
        key,
        user_id: userId,
        attempt_id: attemptId,
        answers: {},
        last_sequence_number: 0,
        pending_submission: false,
        local_finalized_at: null,
        updated_at: now,
    };

    // Never allow editing after local offline submission lock
    if (record.pending_submission) {
        return record;
    }

    const prevAnswer = record.answers[answer.question_id];
    if (!prevAnswer || answer.sequence_number >= prevAnswer.sequence_number) {
        record.answers[answer.question_id] = {
            question_id: answer.question_id,
            answer_payload: answer.answer_payload,
            sequence_number: answer.sequence_number,
            flagged_for_review: answer.flagged_for_review,
            saved_at: now,
        };
    }

    if (answer.sequence_number > record.last_sequence_number) {
        record.last_sequence_number = answer.sequence_number;
    }
    record.updated_at = now;

    await writeRecord(record);
    return record;
}

/**
 * Returns all locally queued answers for `${userId}:${attemptId}`.
 */
export async function getQueuedAnswers(
    userId: number | string,
    attemptId: number,
): Promise<QueuedExamAnswer[]> {
    const record = await readRecord(userId, attemptId);
    if (!record) {
        return [];
    }
    return Object.values(record.answers).sort((a, b) => a.sequence_number - b.sequence_number);
}

/**
 * Locks the local attempt as pending offline submission with an ISO timestamp.
 * Prevents further local edits and preserves all queued answers until server confirms sync.
 */
export async function markPendingOfflineSubmission(
    userId: number | string,
    attemptId: number,
    allAnswers?: QueuedExamAnswer[],
): Promise<AttemptQueueRecord> {
    void requestPersistentStorage();

    const key = buildKey(userId, attemptId);
    const existing = await readRecord(userId, attemptId);
    const now = new Date().toISOString();

    const record: AttemptQueueRecord = existing ?? {
        key,
        user_id: userId,
        attempt_id: attemptId,
        answers: {},
        last_sequence_number: 0,
        pending_submission: true,
        local_finalized_at: now,
        updated_at: now,
    };

    if (allAnswers && allAnswers.length > 0) {
        for (const item of allAnswers) {
            const prev = record.answers[item.question_id];
            if (!prev || item.sequence_number >= prev.sequence_number) {
                record.answers[item.question_id] = item;
            }
            if (item.sequence_number > record.last_sequence_number) {
                record.last_sequence_number = item.sequence_number;
            }
        }
    }

    record.pending_submission = true;
    record.local_finalized_at = record.local_finalized_at ?? now;
    record.updated_at = now;

    await writeRecord(record);
    return record;
}

/**
 * Returns the pending-submission snapshot for `${userId}:${attemptId}` if locked offline.
 */
export async function getPendingSubmission(
    userId: number | string,
    attemptId: number,
): Promise<AttemptQueueRecord | null> {
    const record = await readRecord(userId, attemptId);
    if (!record || !record.pending_submission) {
        return null;
    }
    return record;
}

/**
 * Clears the local queue for `${userId}:${attemptId}` after server confirmation.
 */
export async function clearAttemptQueue(userId: number | string, attemptId: number): Promise<void> {
    await deleteRecord(userId, attemptId);
}

/**
 * Flushes locally queued answers (and optional offline finalization) to
 * `POST /examinations/online/attempts/{attempt}/sync-offline`.
 */
export async function syncAttemptToServer(
    userId: number | string,
    attemptId: number,
    csrfToken: string,
    options?: { finalize?: boolean },
): Promise<{ ok: boolean; status: number; data?: SyncOfflineResponse }> {
    const record = await readRecord(userId, attemptId);
    if (!record) {
        return { ok: true, status: 200 };
    }

    const answers = Object.values(record.answers)
        .sort((a, b) => a.sequence_number - b.sequence_number)
        .map((item) => ({
            question_id: item.question_id,
            answer_payload: item.answer_payload,
            sequence_number: item.sequence_number,
            flagged_for_review: item.flagged_for_review,
        }));

    const finalize = options?.finalize ?? record.pending_submission;

    if (answers.length === 0 && !finalize) {
        return { ok: true, status: 200 };
    }

    const response = await fetch(`/examinations/online/attempts/${attemptId}/sync-offline`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
            answers,
            local_finalized_at: record.local_finalized_at,
            finalize,
        }),
    });

    if (!response.ok) {
        return { ok: false, status: response.status };
    }

    const data = (await response.json()) as SyncOfflineResponse;

    if (finalize || data.status === 'submitted' || data.status === 'auto_submitted' || data.status === 'graded') {
        await clearAttemptQueue(userId, attemptId);
    } else {
        // Keep record clean of already-synced answers while preserving any newer edits
        const latest = await readRecord(userId, attemptId);
        if (latest && !latest.pending_submission) {
            for (const synced of answers) {
                const current = latest.answers[synced.question_id];
                if (current && current.sequence_number <= synced.sequence_number) {
                    delete latest.answers[synced.question_id];
                }
            }
            if (Object.keys(latest.answers).length === 0) {
                await clearAttemptQueue(userId, attemptId);
            } else {
                await writeRecord(latest);
            }
        }
    }

    return { ok: true, status: response.status, data };
}
