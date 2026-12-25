import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type SpaceRow = {
    id: number;
    learning_content_set_id: number;
    class_name_en: string;
    class_name_ar: string;
    grade_name_en: string;
    grade_name_ar: string;
    subject_name_en: string;
    subject_name_ar: string;
    academic_year_en: string;
    status: string;
    published_lessons_count: number;
    homework_count: number;
};

export type HomeworkRow = {
    id: number;
    learning_space_id: number;
    homework_group_id: string | null;
    title: string;
    class_name_en: string;
    class_name_ar: string;
    subject_name_en: string;
    subject_name_ar: string;
    submission_type: string;
    due_at: string | null;
    max_score: string | null;
    status: string;
    grades_released: boolean;
    submissions_count: number;
    completion_marks_count: number;
};

export type SubmissionRow = {
    id: number;
    homework_id: number;
    homework_title: string;
    homework_max_score: string | null;
    class_name_en: string;
    subject_name_en: string;
    student_name: string;
    student_number: string;
    attempt_number: number;
    status: string;
    is_late: boolean;
    text_answer: string | null;
    auto_score: string | null;
    earned_score: string | null;
    feedback: string | null;
    submitted_at: string | null;
    released_at: string | null;
    files: Array<{ id: number; original_name: string; mime_type: string; size_bytes: number }>;
};

export type ResourceRow = {
    id: number;
    title: string;
    category: string;
    type: string;
    external_url: string | null;
    original_name: string | null;
    size_bytes: number | null;
    subject_name_en: string;
    subject_name_ar: string;
    owner_name: string;
};

export type ReportRow = {
    col1: string;
    col2: string;
    col3: string;
    col4: string;
    col5: string;
    col6: string;
};

export type CompletionGridData = {
    homework_id: number;
    title: string;
    max_score: string | null;
    students: Array<{
        student_id: number;
        student_number: string;
        student_name: string;
        state: 'done' | 'partial' | 'not_done';
        note: string;
        points: string | null;
    }>;
};

export function PaginationBar<T>({ data }: { data: Paginated<T> }) {
    if (data.last_page <= 1) return null;
    return (
        <div className="mt-4 flex items-center justify-between text-xs text-muted-foreground">
            <span>
                {data.current_page} / {data.last_page} ({data.total})
            </span>
            <div className="flex gap-2">
                <Button size="sm" variant="outline" disabled={!data.prev_page_url} onClick={() => data.prev_page_url && router.visit(data.prev_page_url, { preserveState: true })}>
                    <ChevronLeft className="h-4 w-4" />
                </Button>
                <Button size="sm" variant="outline" disabled={!data.next_page_url} onClick={() => data.next_page_url && router.visit(data.next_page_url, { preserveState: true })}>
                    <ChevronRight className="h-4 w-4" />
                </Button>
            </div>
        </div>
    );
}
