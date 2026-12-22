import { Head, Link, router } from '@inertiajs/react';
import { FileSpreadsheet, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';

type StudentRow = {
    id: number;
    student_number: string | null;
    first_name?: string | null;
    last_name?: string | null;
    father_full_name?: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
    date_of_birth: string | null;
    status: string;
    enrollments?: {
        branch?: { name_en: string; name_ar: string } | null;
        grade_level?: { name_en: string; name_ar: string } | null;
        school_class?: { name_en: string; name_ar: string } | null;
    }[];
};

type Props = {
    students: { data: StudentRow[]; links?: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    statuses: string[];
    filters: { search: string; status: string };
};

export default function StudentsIndex({ students, statuses, filters }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);

    useInstantSearch('/students', { search, status });

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: t('students.directory.title'), href: '/students' },
    ]);

    const studentName = (s: StudentRow): string => {
        if (s.first_name) {
            return `${s.first_name} ${s.father_full_name ?? s.last_name ?? ''}`.trim();
        }
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return isAr ? ar || en : en || ar;
    };

    return (
        <>
            <Head title={t('students.directory.title')} />
            <PageHeader
                title={t('students.directory.title')}
                description={
                    isAr
                        ? 'دليل البحث والاطلاع على ملفات الطلاب. يتم تسجيل الطلاب الجدد من خلال شؤون الطلاب / طلبات الالتحاق.'
                        : 'Search and inspect student profiles. New student registration is handled via Student Affairs / Admission Applications.'
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href="/students/class-distribution/export?mode=all_students">
                                <FileSpreadsheet className="me-1.5 h-4 w-4" />
                                {isAr ? 'تصدير Excel' : 'Export Excel'}
                            </a>
                        </Button>
                        <Button asChild size="sm">
                            <Link href="/apply?internal=1">
                                <UserPlus className="me-1.5 h-4 w-4" />
                                {isAr ? 'تسجيل طالب جديد (شؤون الطلاب)' : 'Register New Student (Student Affairs)'}
                            </Link>
                        </Button>
                    </div>
                }
            />

            <div className="mb-4 flex flex-wrap items-center gap-2">
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={isAr ? 'بحث فوري بالاسم أو الرقم الطلابي...' : 'Instant search by name or Student ID...'}
                    className="max-w-xs"
                />
                <select
                    value={status}
                    onChange={(e) => setStatus(e.target.value)}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{t('common.all')}</option>
                    {statuses.map((st) => (
                        <option key={st} value={st}>
                            {enumLabel('student_status', st)}
                        </option>
                    ))}
                </select>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('students.directory.title')} ({formatNumber(students.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {students.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        students.data.map((s) => {
                            const currentEnroll = s.enrollments?.[0];
                            return (
                                <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2 font-medium">
                                            <Link href={`/students/${s.id}`} className="hover:underline">
                                                {studentName(s)}
                                            </Link>
                                            {s.student_number && (
                                                <LtrText className="font-mono text-xs text-muted-foreground">{s.student_number}</LtrText>
                                            )}
                                            <Badge variant="outline">{enumLabel('student_status', s.status)}</Badge>
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {currentEnroll
                                                ? `${localized(currentEnroll.branch)} • ${localized(currentEnroll.grade_level)} ${currentEnroll.school_class ? `• ${localized(currentEnroll.school_class)}` : ''}`
                                                : s.date_of_birth
                                                  ? formatDate(s.date_of_birth)
                                                  : '—'}
                                        </div>
                                    </div>
                                    <Button asChild size="sm" variant="outline">
                                        <Link href={`/students/${s.id}`}>{t('actions.view')}</Link>
                                    </Button>
                                </div>
                            );
                        })
                    )}
                </CardContent>
            </Card>

            {students.links && students.links.length > 3 && (
                <div className="mt-4 flex flex-wrap justify-end gap-1.5">
                    {students.links.map((link, idx) => (
                        <Button
                            key={idx}
                            size="sm"
                            variant={link.active ? 'default' : 'outline'}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}
        </>
    );
}
