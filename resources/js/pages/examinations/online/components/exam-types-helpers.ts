export type TakeExam = {
    id: number;
    code: string;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    duration_minutes: number;
    max_score: number;
    pass_mark: number;
    instructions: string | null;
    shuffle_questions?: boolean;
    shuffle_options?: boolean;
    fullscreen_required?: boolean;
    copy_paste_restricted?: boolean;
    warnings_enabled?: boolean;
    max_warnings?: number;
    warning_action?: string;
    published: boolean;
};

export type TakeAttempt = {
    id: number;
    exam_id: number;
    attempt_number: number;
    status: string;
    started_at: string | null;
    deadline_at: string | null;
    submitted_at: string | null;
    pending_sync_at?: string | null;
    local_finalized_at?: string | null;
    extra_time_minutes: number;
    last_sequence_number: number;
    warning_count?: number;
    flagged_for_review?: boolean;
    server_remaining_seconds: number;
    is_submitted: boolean;
    is_invalidated: boolean;
    invalidation_reason: string | null;
};

export type PaperOption = {
    id: number;
    text: string;
    display_order: number;
};

export type PaperItem = {
    order: number;
    question_id: number;
    type: string;
    difficulty: string;
    text: string;
    points: number;
    options: PaperOption[];
    matching: { lefts: string[]; rights: string[] } | null;
    tags: Array<{ id: number; name: string }>;
};

export type PaperSection = {
    order: number;
    title: string;
    instructions: string | null;
    items: PaperItem[];
};

export type ShuffledPaper = {
    exam_id: number;
    version_number: number;
    total_points: number;
    sections: PaperSection[];
};

export type SavedAnswerEntry = {
    question_id: number;
    answer_payload: Record<string, unknown> | null;
    sequence_number: number;
    flagged_for_review: boolean;
    saved_at: string | null;
};

export type ReceiptInfo = {
    attempt_number: number;
    status: string;
    submitted_at: string | null;
    answered_count: number;
    total_questions: number;
    score_published: boolean;
    normalized_score: number | null;
    max_score: number;
};

export type TakeExamProps = {
    exam: TakeExam;
    attempt: TakeAttempt;
    paper: ShuffledPaper | null;
    saved_answers: Record<string, SavedAnswerEntry>;
    receipt: ReceiptInfo | null;
    settings: {
        autosave_grace_seconds: number;
        offline_sync_grace_seconds?: number;
        focus_loss_logging_enabled: boolean;
    };
    server_time: string;
};

export type FlattenedItem = PaperItem & {
    sectionTitle: string;
    sectionInstructions: string | null;
    globalIndex: number;
};

export type LocalAnswerState = {
    payload: Record<string, unknown> | null;
    flagged: boolean;
};

export type SyncStatus = 'saved' | 'saving' | 'offline_pending' | 'sync_error';

export type QueuedSave = {
    questionId: number;
    payload: Record<string, unknown> | null;
    flagged: boolean;
};

export const EXAM_SELECT_CLASS =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function formatCountdown(totalSeconds: number): string {
    const safe = Math.max(0, Math.floor(totalSeconds));
    const hrs = Math.floor(safe / 3600);
    const mins = Math.floor((safe % 3600) / 60);
    const secs = safe % 60;
    const pad = (n: number) => String(n).padStart(2, '0');
    return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
}
