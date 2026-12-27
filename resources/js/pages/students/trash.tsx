import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, ArrowRight, RotateCcw, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { MobileRecordCard } from '@/components/shared/mobile-record-card';
import { PageHeader } from '@/components/shared/page-header';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type DeletedStudentRow = {
    id: number;
    student_number: string;
    name_en: string;
    name_ar: string;
    avatar_url: string | null;
    last_grade_en: string;
    last_grade_ar: string;
    deletion_reason: string | null;
    deleted_at: string | null;
    deleted_by: AuditActor;
};

type Props = {
    students: LaravelPaginatorLike & { data: DeletedStudentRow[] };
    filters: { search: string };
    can: { restore: boolean; force_delete?: boolean };
};

export default function StudentsTrashPage({ students, filters, can }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'دليل الطلاب' : 'Students', href: '/students' },
        { title: isAr ? 'سلة محذوفات الطلاب' : 'Deleted Students Trash', href: '/students/trash' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [restoring, setRestoring] = useState<DeletedStudentRow | null>(null);
    const [forceDeleting, setForceDeleting] = useState<DeletedStudentRow | null>(null);
    const [busy, setBusy] = useState(false);

    const confirmRestore = () => {
        if (!restoring) return;
        setBusy(true);
        router.post(`/students/${restoring.id}/restore`, {}, {
            preserveScroll: true,
            onFinish: () => {
                setBusy(false);
                setRestoring(null);
            },
        });
    };

    const confirmForceDelete = () => {
        if (!forceDeleting) return;
        setBusy(true);
        router.delete(`/students/trash/${forceDeleting.id}/force-delete`, {
            preserveScroll: true,
            onFinish: () => {
                setBusy(false);
                setForceDeleting(null);
            },
        });
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 pb-20 md:p-6 md:pb-6">
            <Head title={isAr ? 'سلة محذوفات الطلاب' : 'Deleted Students Trash'} />

            <PageHeader
                title={isAr ? 'سلة محذوفات الطلاب' : 'Deleted Students Trash'}
                description={
                    isAr
                        ? 'عرض الطلاب المحذوفين مؤقتاً ومن قام بالحذف مع إمكانية الاستعادة أو الحذف النهائي.'
                        : 'View soft-deleted students, deletion attribution, and restore or permanently delete student records.'
                }
                actions={
                    <Button asChild size="sm" variant="outline">
                        <Link href="/students">
                            {isAr ? <ArrowRight className="me-1.5 size-4" /> : <ArrowLeft className="me-1.5 size-4" />}
                            {isAr ? 'العودة لدليل الطلاب' : 'Back to Students'}
                        </Link>
                    </Button>
                }
            />

            <Card className="bg-white">
                <CardContent className="p-4">
                    <div className="relative w-full max-w-md">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث في الطلاب المحذوفين...' : 'Search deleted students...'}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && router.get('/students/trash', { search }, { preserveState: true, replace: true })}
                        />
                    </div>
                </CardContent>
            </Card>

            {/* Mobile Card View (< md) */}
            <div className="space-y-3 md:hidden">
                {students.data.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            <Trash2 className="mx-auto mb-2 size-6 opacity-40" />
                            {isAr ? 'سلة محذوفات الطلاب فارغة.' : 'No deleted students in Trash.'}
                        </CardContent>
                    </Card>
                ) : (
                    students.data.map((row) => (
                        <MobileRecordCard
                            key={row.id}
                            avatar={<UserAvatar src={row.avatar_url} name={isAr ? row.name_ar : row.name_en} size="sm" />}
                            title={isAr ? row.name_ar : row.name_en}
                            subtitle={<span className="font-mono">{row.student_number}</span>}
                            status={<Badge variant="outline" className="text-[11px]">{isAr ? row.last_grade_ar : row.last_grade_en}</Badge>}
                            fields={[
                                {
                                    label: isAr ? 'سبب الحذف' : 'Reason',
                                    value: row.deletion_reason || '—',
                                    fullWidth: true,
                                },
                                {
                                    label: isAr ? 'تم الحذف بواسطة' : 'Deleted By',
                                    value: <AuditAttribution actor={row.deleted_by} timestamp={row.deleted_at} action="deleted" />,
                                    fullWidth: true,
                                },
                            ]}
                            actions={
                                <>
                                    {can.restore && (
                                        <Button size="sm" variant="outline" onClick={() => setRestoring(row)}>
                                            <RotateCcw className="me-1.5 size-3.5 text-emerald-600" />
                                            {isAr ? 'استعادة' : 'Restore'}
                                        </Button>
                                    )}
                                    {can.force_delete && (
                                        <Button size="sm" variant="destructive" onClick={() => setForceDeleting(row)}>
                                            <Trash2 className="me-1.5 size-3.5" />
                                            {isAr ? 'حذف نهائي' : 'Permanent Delete'}
                                        </Button>
                                    )}
                                </>
                            }
                        />
                    ))
                )}
                <PaginationBar paginator={students} />
            </div>

            {/* Desktop Table View (>= md) */}
            <Card className="hidden bg-white md:block">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                    <TableHead>{isAr ? 'آخر صف دراسي' : 'Last Grade'}</TableHead>
                                    <TableHead>{isAr ? 'سبب الحذف' : 'Reason'}</TableHead>
                                    <TableHead>{isAr ? 'تم الحذف بواسطة' : 'Deleted By'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراء' : 'Action'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {students.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-10 text-center text-sm text-muted-foreground">
                                            <Trash2 className="mx-auto mb-2 size-6 opacity-40" />
                                            {isAr ? 'سلة محذوفات الطلاب فارغة.' : 'No deleted students in Trash.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    students.data.map((row) => (
                                        <TableRow key={row.id}>
                                            <TableCell>
                                                <div className="flex items-center gap-2.5">
                                                    <UserAvatar src={row.avatar_url} name={isAr ? row.name_ar : row.name_en} size="sm" />
                                                    <div>
                                                        <p className="font-medium">{isAr ? row.name_ar : row.name_en}</p>
                                                        <p className="font-mono text-xs text-muted-foreground">{row.student_number}</p>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                <Badge variant="outline">{isAr ? row.last_grade_ar : row.last_grade_en}</Badge>
                                            </TableCell>
                                            <TableCell className="text-xs text-muted-foreground">{row.deletion_reason || '—'}</TableCell>
                                            <TableCell>
                                                <AuditAttribution actor={row.deleted_by} timestamp={row.deleted_at} action="deleted" />
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <div className="inline-flex items-center justify-end gap-2">
                                                    {can.restore && (
                                                        <Button size="sm" variant="outline" onClick={() => setRestoring(row)}>
                                                            <RotateCcw className="me-1.5 size-3.5 text-emerald-600" />
                                                            {isAr ? 'استعادة' : 'Restore'}
                                                        </Button>
                                                    )}
                                                    {can.force_delete && (
                                                        <Button size="sm" variant="destructive" onClick={() => setForceDeleting(row)}>
                                                            <Trash2 className="me-1.5 size-3.5" />
                                                            {isAr ? 'حذف نهائي' : 'Permanent Delete'}
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={students} />
                    </div>
                </CardContent>
            </Card>

            <FormDialog
                open={restoring !== null}
                onOpenChange={(o) => !o && setRestoring(null)}
                title={isAr ? 'تأكيد استعادة الطالب' : 'Confirm Restore Student'}
                submitLabel={isAr ? 'استعادة الآن' : 'Restore Now'}
                processing={busy}
                onSubmit={(e) => {
                    e.preventDefault();
                    confirmRestore();
                }}
            >
                <p className="text-sm text-muted-foreground">
                    {isAr
                        ? `هل تريد استعادة الطالب «${restoring ? restoring.name_ar : ''}» وإعادة تفعيل حسابه؟`
                        : `Restore "${restoring ? restoring.name_en : ''}" and reactivate student & guardian access?`}
                </p>
            </FormDialog>

            <FormDialog
                open={forceDeleting !== null}
                onOpenChange={(o) => !o && setForceDeleting(null)}
                title={isAr ? 'تحذير: حذف نهائي لا يمكن التراجع عنه' : 'Danger: Permanent Delete'}
                submitLabel={isAr ? 'تأكيد الحذف النهائي' : 'Permanently Delete'}
                processing={busy}
                onSubmit={(e) => {
                    e.preventDefault();
                    confirmForceDelete();
                }}
            >
                <div className="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                    <AlertTriangle className="mt-0.5 size-5 shrink-0 text-rose-600" />
                    <div className="space-y-1">
                        <p className="font-semibold">
                            {isAr
                                ? `حذف الطالب «${forceDeleting?.name_ar ?? ''}» نهائياً`
                                : `Permanently delete "${forceDeleting?.name_en ?? ''}"`}
                        </p>
                        <p>
                            {isAr
                                ? 'لا يمكن التراجع عن هذا الإجراء وسيتم حذف البيانات نهائياً من قاعدة البيانات مع تسجيل العملية في سجل التدقيق.'
                                : 'This action cannot be undone. The record will be permanently removed from the database and logged in the audit trail.'}
                        </p>
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
