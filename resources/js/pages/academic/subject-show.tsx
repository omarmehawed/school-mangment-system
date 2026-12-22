import { Head, Link } from '@inertiajs/react';
import { BookOpen, Calendar, Layers, ListChecks, Users } from 'lucide-react';
import { useState } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    subject: any;
    teachingPlans: any[];
    teachers: any[];
};

export default function SubjectShowPage({ subject, teachingPlans, teachers }: Props) {
    const { locale, t, localized, formatDate } = useLocale();
    const isAr = locale === 'ar';
    const [tab, setTab] = useState<'overview' | 'availability' | 'curriculum' | 'coverage' | 'teachers' | 'content' | 'homework'>('overview');

    useBreadcrumbs([
        { title: t('navigation.academic_structure'), href: '/academic' },
        { title: t('navigation.subjects'), href: '/academic/subjects' },
        { title: localized(subject), href: `/academic/subjects/${subject.id}` },
    ]);

    return (
        <>
            <Head title={`${localized(subject)} — ${t('navigation.subjects')}`} />
            <PageHeader
                title={localized(subject)}
                description={`${subject.code} • ${localized(subject.academic_department) || (isAr ? 'غير مرتبط بقسم' : 'No department')}`}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm" variant="outline">
                            <Link href="/academic/curricula">{isAr ? 'إدارة المناهج' : 'Manage Curricula'}</Link>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/academic/teaching-plans">{isAr ? 'خطط تغطية المنهج' : 'Manage Coverage Plans'}</Link>
                        </Button>
                    </div>
                }
            />

            <div className="mb-5 flex flex-wrap gap-2">
                {([
                    ['overview', isAr ? 'نظرة عامة' : 'Overview'],
                    ['availability', isAr ? `الإتاحة (${(subject.offerings ?? []).length})` : `Availability (${(subject.offerings ?? []).length})`],
                    ['curriculum', isAr ? `المنهج (${(subject.curricula ?? []).length})` : `Curriculum (${(subject.curricula ?? []).length})`],
                    ['coverage', isAr ? `خطة تغطية المنهج (${teachingPlans.length})` : `Curriculum Coverage Plan (${teachingPlans.length})`],
                    ['teachers', isAr ? `المعلمون (${teachers.length})` : `Teachers (${teachers.length})`],
                    ['content', isAr ? 'المحتوى التعليمي (LMS)' : 'Learning Content'],
                    ['homework', isAr ? 'الواجبات (LMS)' : 'Homework'],
                ] as const).map(([key, label]) => (
                    <Button key={key} size="sm" variant={tab === key ? 'default' : 'outline'} onClick={() => setTab(key)}>
                        {label}
                    </Button>
                ))}
            </div>

            {tab === 'overview' && (
                <Card>
                    <CardHeader><CardTitle className="text-base">{isAr ? 'معلومات المادة الأساسية' : 'Subject Overview'}</CardTitle></CardHeader>
                    <CardContent className="grid gap-4 text-sm md:grid-cols-3">
                        <div><span className="text-muted-foreground">{isAr ? 'الكود:' : 'Code:'}</span> <LtrText className="font-mono font-semibold">{subject.code}</LtrText></div>
                        <div><span className="text-muted-foreground">{isAr ? 'القسم الأكاديمي:' : 'Academic Department:'}</span> <strong>{localized(subject.academic_department) || '—'}</strong></div>
                        <div><span className="text-muted-foreground">{isAr ? 'التصنيف:' : 'Category:'}</span> <strong>{localized(subject.category) || '—'}</strong></div>
                        <div><span className="text-muted-foreground">{isAr ? 'نوع المتطلب:' : 'Subject Type:'}</span> <Badge variant="outline">{subject.subject_type}</Badge></div>
                        <div><span className="text-muted-foreground">{isAr ? 'طبيعة التدريس:' : 'Delivery Nature:'}</span> <Badge variant="secondary">{subject.delivery_nature || 'theoretical'}</Badge></div>
                        <div><span className="text-muted-foreground">{isAr ? 'الحالة:' : 'Status:'}</span> <StatusBadge status={subject.status} /></div>
                        {subject.description && <div className="md:col-span-3"><span className="text-muted-foreground">{isAr ? 'الوصف:' : 'Description:'}</span> {subject.description}</div>}
                    </CardContent>
                </Card>
            )}

            {tab === 'availability' && (
                <Card>
                    <CardContent className="overflow-x-auto p-0">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="p-3 text-start">{isAr ? 'العام الدراسي' : 'Academic Year'}</th>
                                    <th className="p-3 text-start">{isAr ? 'الفرع' : 'Branch'}</th>
                                    <th className="p-3 text-start">{isAr ? 'الصف الدراسي' : 'Grade Level'}</th>
                                    <th className="p-3 text-start">{isAr ? 'نوع الإتاحة' : 'Offering Type'}</th>
                                    <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {(subject.offerings ?? []).map((o: any) => (
                                    <tr key={o.id}>
                                        <td className="p-3">{localized(o.academic_year)}</td>
                                        <td className="p-3">{localized(o.branch)}</td>
                                        <td className="p-3 font-medium">{localized(o.grade_level)}</td>
                                        <td className="p-3"><Badge variant="outline">{o.offering_type}</Badge></td>
                                        <td className="p-3"><StatusBadge status={o.status} /></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            )}

            {tab === 'curriculum' && (
                <div className="space-y-4">
                    <p className="text-xs text-muted-foreground">
                        {isAr ? 'التسلسل الهرمي: المادة ← المنهج ← الإصدار ← الوحدات ← نواتج التعلم.' : 'Hierarchy: Subject → Curriculum → Version → Units → Learning Objectives.'}
                    </p>
                    {(subject.curricula ?? []).length === 0 ? (
                        <Card><CardContent className="p-6 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent></Card>
                    ) : (
                        subject.curricula.map((cur: any) => (
                            <Card key={cur.id}>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <Layers className="h-4 w-4 text-primary" />
                                        <span>{localized(cur)}</span>
                                        <Badge variant="outline">{localized(cur.grade_level)}</Badge>
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-3 text-sm">
                                    {(cur.versions ?? []).map((ver: any) => (
                                        <div key={ver.id} className="space-y-2 rounded-lg border p-3">
                                            <div className="flex items-center justify-between font-semibold">
                                                <span>{ver.version_number} — {ver.version_name}</span>
                                                <StatusBadge status={ver.status} />
                                            </div>
                                            {(ver.units ?? []).map((unit: any) => (
                                                <div key={unit.id} className="ms-4 rounded-md bg-muted/30 p-2.5 text-xs">
                                                    <div className="font-semibold">{unit.code}: {localized(unit)}</div>
                                                    {(unit.objectives ?? []).length > 0 && (
                                                        <ul className="mt-1 list-disc ps-5 text-muted-foreground">
                                                            {unit.objectives.map((obj: any) => (
                                                                <li key={obj.id}>{localized(obj)}</li>
                                                            ))}
                                                        </ul>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            )}

            {tab === 'coverage' && (
                <div className="space-y-4">
                    <p className="text-xs text-muted-foreground">
                        {isAr
                            ? 'خطة تغطية المنهج تحدد التواريخ المخططة للوحدات الدراسية (منفصلة عن رفع الدروس والواجبات الفعلية في نظام التعلم).'
                            : 'Curriculum Coverage Plans schedule planned start/end dates per unit (distinct from teacher lesson uploads in the LMS).'}
                    </p>
                    {teachingPlans.length === 0 ? (
                        <Card><CardContent className="p-6 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent></Card>
                    ) : (
                        teachingPlans.map((plan: any) => (
                            <Card key={plan.id}>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <Calendar className="h-4 w-4 text-primary" />
                                        <span>{plan.title}</span>
                                        <Badge variant="outline">{localized(plan.grade_level)}</Badge>
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="overflow-x-auto p-0">
                                    <table className="w-full text-sm">
                                        <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                                            <tr>
                                                <th className="p-3 text-start">{isAr ? 'الوحدة' : 'Unit'}</th>
                                                <th className="p-3 text-start">{isAr ? 'البداية المخططة' : 'Planned Start'}</th>
                                                <th className="p-3 text-start">{isAr ? 'النهاية المخططة' : 'Planned End'}</th>
                                                <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {(plan.items ?? []).map((item: any) => (
                                                <tr key={item.id}>
                                                    <td className="p-3 font-medium">{item.unit ? `${item.unit.code} — ${localized(item.unit)}` : '—'}</td>
                                                    <td className="p-3 text-xs">{formatDate(item.planned_start_date)}</td>
                                                    <td className="p-3 text-xs">{formatDate(item.planned_end_date)}</td>
                                                    <td className="p-3"><StatusBadge status={item.status} /></td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            )}

            {tab === 'teachers' && (
                <Card>
                    <CardContent className="space-y-2 p-4 text-sm">
                        {teachers.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            teachers.map((tp: any) => {
                                const sp = tp.staff_profile;
                                const name = sp ? `${sp.first_name ?? sp.first_name_en ?? ''} ${sp.last_name ?? sp.last_name_en ?? ''}`.trim() : '—';
                                return (
                                    <div key={tp.id} className="flex items-center justify-between rounded-lg border p-3">
                                        <div className="flex items-center gap-2">
                                            <Users className="h-4 w-4 text-muted-foreground" />
                                            <Link href={`/staff/${tp.staff_profile_id}`} className="font-medium hover:underline">{name}</Link>
                                            <LtrText className="font-mono text-xs text-muted-foreground">{sp?.employee_number}</LtrText>
                                        </div>
                                        <Badge variant="outline">{localized(tp.academic_department) || '—'}</Badge>
                                    </div>
                                );
                            })
                        )}
                    </CardContent>
                </Card>
            )}

            {(tab === 'content' || tab === 'homework') && (
                <Card>
                    <CardContent className="flex flex-col items-center gap-2 p-8 text-center text-sm text-muted-foreground">
                        {tab === 'content' ? <BookOpen className="h-8 w-8 opacity-50" /> : <ListChecks className="h-8 w-8 opacity-50" />}
                        <div className="font-semibold text-foreground">
                            {tab === 'content'
                                ? isAr ? 'تكامل المحتوى التعليمي (نظام إدارة التعلم LMS)' : 'LMS Learning Content Integration'
                                : isAr ? 'تكامل الواجبات المنزلية (نظام إدارة التعلم LMS)' : 'LMS Homework Integration'}
                        </div>
                        <p className="max-w-md text-xs">
                            {isAr
                                ? 'يتم عرض الدروس والملفات والواجبات التي يرفعها المعلمون هنا تلقائياً عند تفعيل وحدة نظام إدارة التعلم (LMS).'
                                : 'Teacher-uploaded lessons, materials, and homework assignments will appear here automatically once the LMS module is implemented.'}
                        </p>
                    </CardContent>
                </Card>
            )}
        </>
    );
}
