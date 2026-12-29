import { Head, router } from '@inertiajs/react';
import { ArrowDownLeft, ArrowUpRight, DoorOpen } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type MovementRow = {
    id: number;
    direction: 'in' | 'out';
    occurred_at: string;
    source: string;
    device?: { name: string } | null;
    branch?: { name_en: string; name_ar: string } | null;
};

type Props = {
    children: Array<{ id: number; student_number: string | null; name_en: string; name_ar: string }>;
    selected_child_id: number | null;
    movements: { data: MovementRow[]; total: number } | null;
};

export default function ParentGateMovementsPage({ children, selected_child_id, movements }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'بوابة ولي الأمر' : 'Parent Portal', href: '/portal/parent' },
        { title: isAr ? 'سجل بوابة المدرسة' : 'Gate Entry/Exit Log', href: '/portal/parent/gate-movements' },
    ]);

    const rows = movements?.data ?? [];

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'سجل بوابة المدرسة' : 'Gate Entry/Exit Log'} />
            <PageHeader
                title={isAr ? 'سجل دخول وخروج الأبناء من المدرسة' : 'School Gate Entry / Exit Log'}
                description={isAr ? 'عرض فقط لمواعيد دخول وخروج الطالب المحدد من بوابة المدرسة.' : 'Read-only log of your selected child’s school gate entries and exits.'}
            />

            {children.length > 1 && (
                <div className="flex flex-wrap gap-2">
                    {children.map((c) => (
                        <Button
                            key={c.id}
                            size="sm"
                            variant={selected_child_id === c.id ? 'default' : 'outline'}
                            onClick={() => router.get('/portal/parent/gate-movements', { child_id: c.id })}
                        >
                            {isAr ? c.name_ar || c.name_en : c.name_en}
                        </Button>
                    ))}
                </div>
            )}

            <Card className="bg-white">
                <CardHeader className="pb-2">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <DoorOpen className="h-4 w-4 text-primary" />
                        {isAr ? 'سجل البوابة' : 'Gate Movements'} ({movements?.total ?? 0})
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'الاتجاه' : 'Direction'}</TableHead>
                                <TableHead>{isAr ? 'التاريخ والوقت' : 'Date & Time'}</TableHead>
                                <TableHead>{isAr ? 'الفرع' : 'Branch'}</TableHead>
                                <TableHead>{isAr ? 'البوابة' : 'Gate'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {rows.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={4} className="py-8 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد حركات مسجلة لهذا الطالب.' : 'No gate movements recorded for this student.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                rows.map((m) => (
                                    <TableRow key={m.id}>
                                        <TableCell>
                                            <Badge variant={m.direction === 'in' ? 'default' : 'secondary'} className="gap-1">
                                                {m.direction === 'in' ? <ArrowDownLeft className="h-3 w-3" /> : <ArrowUpRight className="h-3 w-3" />}
                                                {m.direction === 'in' ? (isAr ? 'دخول' : 'Entry') : isAr ? 'خروج' : 'Exit'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="font-mono text-xs" dir="ltr">{m.occurred_at}</TableCell>
                                        <TableCell className="text-xs">{m.branch ? (isAr ? m.branch.name_ar : m.branch.name_en) : '—'}</TableCell>
                                        <TableCell className="text-xs text-muted-foreground">{m.device?.name ?? (isAr ? 'بوابة المدرسة' : 'School Gate')}</TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    );
}
