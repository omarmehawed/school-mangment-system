import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, ExternalLink, FolderOpen, Search, UserCheck } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { TeacherResourcesProps } from './types';
import { formatFileSize, statusBadgeClass } from './types';

export default function TeacherResources({ filters, resources, summary, options }: TeacherResourcesProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.nav_resources'), href: '/teacher/resources' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [typeFilter, setTypeFilter] = useState(filters.type ?? '');
    const [categoryFilter, setCategoryFilter] = useState(filters.category ?? '');

    useInstantSearch('/teacher/resources', {
        search: search || undefined,
        subject_id: subjectId || undefined,
        type: typeFilter || undefined,
        category: categoryFilter || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/resources',
            {
                search: search || undefined,
                subject_id: subjectId || undefined,
                type: typeFilter || undefined,
                category: categoryFilter || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.nav_resources')} />

            <PageHeader
                title={t('teacher_portal.resources_title')}
                description={t('teacher_portal.resources_desc')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/learning">
                            {t('teacher_portal.open_learning_workspace')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-2">
                <StatCard label={t('teacher_portal.kpi_total_resources')} value={summary.total_resources} icon={FolderOpen} />
                <StatCard label={t('teacher_portal.kpi_own_resources')} value={summary.own_resources_count} icon={UserCheck} />
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_resources_placeholder')}
                                className="ps-9"
                            />
                        </div>

                        <Select value={subjectId || 'all'} onValueChange={(v) => setSubjectId(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_subjects')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_subjects')}</SelectItem>
                                {options.subjects.map((sub) => (
                                    <SelectItem key={sub.id} value={String(sub.id)}>
                                        {sub.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={typeFilter || 'all'} onValueChange={(v) => setTypeFilter(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_types')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_types')}</SelectItem>
                                <SelectItem value="file">{t('teacher_portal.resource_type_file')}</SelectItem>
                                <SelectItem value="link">{t('teacher_portal.resource_type_link')}</SelectItem>
                                <SelectItem value="video">{t('teacher_portal.resource_type_video')}</SelectItem>
                            </SelectContent>
                        </Select>

                        <Select value={categoryFilter || 'all'} onValueChange={(v) => setCategoryFilter(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_categories')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_categories')}</SelectItem>
                                <SelectItem value="lesson_material">{t('teacher_portal.resource_cat_lesson_material')}</SelectItem>
                                <SelectItem value="worksheet">{t('teacher_portal.resource_cat_worksheet')}</SelectItem>
                                <SelectItem value="reference">{t('teacher_portal.resource_cat_reference')}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    {resources.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.resources_empty_title')}
                            description={t('teacher_portal.resources_empty_desc')}
                            icon={FolderOpen}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_title')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_type')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_category')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {resources.data.map((res) => (
                                            <TableRow key={res.id}>
                                                <TableCell>
                                                    <p className="font-medium">{res.title}</p>
                                                    {res.size_bytes !== null && (
                                                        <p className="text-xs text-muted-foreground">{formatFileSize(res.size_bytes)}</p>
                                                    )}
                                                </TableCell>
                                                <TableCell>{res.subject_name ?? '—'}</TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">{res.type}</Badge>
                                                </TableCell>
                                                <TableCell>{res.category}</TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(res.status)}>{res.status}</Badge>
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    {res.external_url ? (
                                                        <Button asChild size="sm" variant="outline">
                                                            <a href={res.external_url} target="_blank" rel="noreferrer">
                                                                <ExternalLink className="me-1.5 size-3.5" />
                                                                {t('teacher_portal.open_link')}
                                                            </a>
                                                        </Button>
                                                    ) : (
                                                        <Button asChild size="sm" variant="outline">
                                                            <Link href="/learning">{t('teacher_portal.manage_in_lms')}</Link>
                                                        </Button>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={resources.current_page}
                                lastPage={resources.last_page}
                                total={resources.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
