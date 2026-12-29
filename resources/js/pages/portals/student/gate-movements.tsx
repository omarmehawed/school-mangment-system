import { Head } from '@inertiajs/react';
import { ArrowDownLeft, ArrowUpRight, DoorOpen } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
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
    movements: { data: MovementRow[]; total: number };
};

export default function StudentGateMovementsPage({ movements }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'بوابة الطالب' : 'Student Portal', href: '/portal/student' },
        { title: isAr ? 'سجل الدخول والخروج' : 'My Entry/Exit Log', href: '/portal/student/gate-movements' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'سجل الدخول والخروج' : 'My Entry/Exit Log'} />
            <PageHeader
                title={isAr ? 'سجل الدخول والخروج من المدرسة' : 'My School Entry / Exit Log'}
                description={isAr ? 'عرض فقط لحركات دخولك وخروجك عبر بوابة المدرسة.' : 'Read-only log of your school gate entries and exits.'}
            />
            <Card className="bg-white">
                <CardHeader className="pb-2">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <DoorOpen className="h-4 w-4 text-primary" />
                        {isAr ? 'سجل البوابة' : 'Gate Log'} ({movements.total})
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
                            {movements.data.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={4} className="py-8 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد حركات مسجلة بعد.' : 'No gate movements recorded yet.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                movements.data.map((m) => (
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
