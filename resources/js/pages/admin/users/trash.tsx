import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, RotateCcw, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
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

type DeletedUserRow = {
    id: number;
    name: string;
    email: string | null;
    avatar_url: string | null;
    roles: string[];
    deleted_at: string | null;
    deleted_by: AuditActor;
};

type Props = {
    users: LaravelPaginatorLike & { data: DeletedUserRow[] };
    filters: { search: string };
    can: { restore: boolean };
};

export default function UsersTrashPage({ users, filters, can }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'المستخدمون' : 'Users', href: '/admin/users' },
        { title: isAr ? 'سلة محذوفات المستخدمين' : 'Deleted Users Trash', href: '/users/trash' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [restoring, setRestoring] = useState<DeletedUserRow | null>(null);
    const [busy, setBusy] = useState(false);

    const confirmRestore = () => {
        if (!restoring) return;
        setBusy(true);
        router.post(`/users/${restoring.id}/restore`, {}, {
            preserveScroll: true,
            onFinish: () => {
                setBusy(false);
                setRestoring(null);
            },
        });
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'سلة محذوفات المستخدمين' : 'Deleted Users Trash'} />

            <PageHeader
                title={isAr ? 'سلة محذوفات المستخدمين' : 'Deleted Users Trash'}
                description={
                    isAr
                        ? 'عرض المستخدمين المحذوفين ومن قام بالحذف مع إمكانية استعادة الحساب.'
                        : 'View soft-deleted user accounts, deletion attribution, and restore accounts cleanly.'
                }
                actions={
                    <Button asChild size="sm" variant="outline">
                        <Link href="/admin/users">
                            {isAr ? <ArrowRight className="me-1.5 size-4" /> : <ArrowLeft className="me-1.5 size-4" />}
                            {isAr ? 'العودة للمستخدمين' : 'Back to Users'}
                        </Link>
                    </Button>
                }
            />

            <Card className="bg-white">
                <CardContent className="p-4">
                    <div className="relative max-w-md">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث في المستخدمين المحذوفين...' : 'Search deleted users...'}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && router.get('/users/trash', { search }, { preserveState: true, replace: true })}
                        />
                    </div>
                </CardContent>
            </Card>

            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'المستخدم' : 'User'}</TableHead>
                                    <TableHead>{isAr ? 'الأدوار' : 'Roles'}</TableHead>
                                    <TableHead>{isAr ? 'تم الحذف بواسطة' : 'Deleted By'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراء' : 'Action'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {users.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={4} className="py-10 text-center text-sm text-muted-foreground">
                                            <Trash2 className="mx-auto mb-2 size-6 opacity-40" />
                                            {isAr ? 'سلة محذوفات المستخدمين فارغة.' : 'No deleted users in Trash.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    users.data.map((row) => (
                                        <TableRow key={row.id}>
                                            <TableCell>
                                                <div className="flex items-center gap-2.5">
                                                    <UserAvatar src={row.avatar_url} name={row.name} size="sm" />
                                                    <div>
                                                        <p className="font-medium">{row.name}</p>
                                                        <p className="text-xs text-muted-foreground">{row.email}</p>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex flex-wrap gap-1">
                                                    {row.roles.map((r) => (
                                                        <Badge key={r} variant="outline" className="text-[11px]">{r}</Badge>
                                                    ))}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <AuditAttribution actor={row.deleted_by} timestamp={row.deleted_at} action="deleted" />
                                            </TableCell>
                                            <TableCell className="text-end">
                                                {can.restore && (
                                                    <Button size="sm" variant="outline" onClick={() => setRestoring(row)}>
                                                        <RotateCcw className="me-1.5 size-3.5 text-emerald-600" />
                                                        {isAr ? 'استعادة المستخدم' : 'Restore User'}
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={users} />
                    </div>
                </CardContent>
            </Card>

            <FormDialog
                open={restoring !== null}
                onOpenChange={(o) => !o && setRestoring(null)}
                title={isAr ? 'تأكيد استعادة المستخدم' : 'Confirm Restore User'}
                submitLabel={isAr ? 'استعادة الآن' : 'Restore Now'}
                processing={busy}
                onSubmit={confirmRestore}
            >
                <p className="text-sm text-muted-foreground">
                    {isAr
                        ? `سيتم استعادة حساب "${restoring?.name}" وتفعيله مجدداً.`
                        : `This will restore "${restoring?.name}" and re-activate their account.`}
                </p>
            </FormDialog>
        </div>
    );
}
