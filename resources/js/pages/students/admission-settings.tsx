import { Head, Link, router, useForm } from '@inertiajs/react';
import { Copy, ExternalLink, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type EducationalSystem = { id: number; name_en: string; name_ar: string; code: string; status: string };
type AcademicYear = { id: number; code: string; name_en: string; name_ar: string; is_current: boolean };
type GradeConfig = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    educational_system_id: number | null;
    is_open_for_admission: boolean;
    capacity: number | null;
};
type DocConfig = {
    code: string;
    name_en: string;
    name_ar: string;
    is_required: boolean;
    condition: string;
    separate_front_back: boolean;
    enabled: boolean;
    notes_en?: string;
    notes_ar?: string;
};

type Props = {
    settings: {
        enabled_sections: Record<string, boolean>;
        terms_version: string;
        consent_data_collection_en: string;
        consent_data_collection_ar: string;
        consent_privacy_en: string;
        consent_privacy_ar: string;
        consent_school_rules_en: string;
        consent_school_rules_ar: string;
        consent_photos_en: string;
        consent_photos_ar: string;
        configured_documents: DocConfig[];
        second_language_options: string[];
        heard_about_options: string[];
    };
    educationalSystems: EducationalSystem[];
    academicYears: AcademicYear[];
    selectedYearId: number;
    publicApplyUrl: string;
    grades: GradeConfig[];
};

export default function AdmissionSettingsPage({
    settings,
    educationalSystems,
    academicYears,
    selectedYearId,
    publicApplyUrl,
    grades,
}: Props) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';
    const [tab, setTab] = useState<'systems' | 'grades' | 'terms' | 'documents'>('systems');
    const [gradeRows, setGradeRows] = useState<GradeConfig[]>(grades);

    const sysForm = useForm({ name_en: '', name_ar: '', code: '', description: '' });
    const settingsForm = useForm({
        enabled_sections: settings.enabled_sections ?? {},
        terms_version: settings.terms_version ?? '1.0',
        consent_data_collection_en: settings.consent_data_collection_en ?? '',
        consent_data_collection_ar: settings.consent_data_collection_ar ?? '',
        consent_privacy_en: settings.consent_privacy_en ?? '',
        consent_privacy_ar: settings.consent_privacy_ar ?? '',
        consent_school_rules_en: settings.consent_school_rules_en ?? '',
        consent_school_rules_ar: settings.consent_school_rules_ar ?? '',
        consent_photos_en: settings.consent_photos_en ?? '',
        consent_photos_ar: settings.consent_photos_ar ?? '',
        configured_documents: settings.configured_documents ?? [],
        second_language_options: settings.second_language_options ?? ['French', 'German', 'Spanish'],
        heard_about_options: settings.heard_about_options ?? [],
    });

    const [newDoc, setNewDoc] = useState<DocConfig>({
        code: '',
        name_en: '',
        name_ar: '',
        is_required: true,
        condition: 'always',
        separate_front_back: false,
        enabled: true,
    });

    useBreadcrumbs([
        { title: isAr ? 'طلبات الالتحاق' : 'Admission Applications', href: '/students/applications' },
        { title: isAr ? 'إعدادات استمارة التقديم' : 'Submission Form Settings', href: '/students/applications/settings' },
    ]);

    const saveSystem = (e: FormEvent) => {
        e.preventDefault();
        sysForm.post('/students/applications/settings/systems', { onSuccess: () => sysForm.reset() });
    };

    const saveOpenGrades = () => {
        router.put('/students/applications/settings/open-grades', {
            academic_year_id: selectedYearId,
            grades: gradeRows.map((g) => ({
                grade_level_id: g.id,
                educational_system_id: g.educational_system_id,
                is_open_for_admission: g.is_open_for_admission,
                capacity: g.capacity,
            })),
        });
    };

    const saveSettings = (e: FormEvent) => {
        e.preventDefault();
        settingsForm.put('/students/applications/settings');
    };

    const addDocumentRule = () => {
        if (!newDoc.code.trim() || !newDoc.name_en.trim()) return;
        settingsForm.setData('configured_documents', [
            ...settingsForm.data.configured_documents,
            { ...newDoc, code: newDoc.code.trim().toLowerCase().replace(/\s+/g, '_') },
        ]);
        setNewDoc({ code: '', name_en: '', name_ar: '', is_required: true, condition: 'always', separate_front_back: false, enabled: true });
    };

    return (
        <>
            <Head title={isAr ? 'إعدادات استمارة التقديم' : 'Submission Form Settings'} />
            <PageHeader
                title={isAr ? 'إعدادات استمارة التقديم والأنظمة التعليمية' : 'Submission Form & Educational Systems Settings'}
                description={isAr ? 'إدارة الأنظمة التعليمية، الصفوف المفتوحة للقبول، الإقرارات، والمستندات المطلوبة.' : 'Configure educational systems, open grades per academic year, terms & consents, and required documents.'}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" onClick={() => navigator.clipboard.writeText(publicApplyUrl)}>
                            <Copy className="me-1.5 h-4 w-4" />
                            {isAr ? 'نسخ رابط التقديم العام' : 'Copy Public Apply Link'}
                        </Button>
                        <Button asChild size="sm" variant="secondary">
                            <a href={publicApplyUrl} target="_blank" rel="noreferrer">
                                <ExternalLink className="me-1.5 h-4 w-4" />
                                {isAr ? 'فتح الاستمارة العامة' : 'Open Public Form'}
                            </a>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/students/applications">{isAr ? 'طلبات الالتحاق' : 'Applications'}</Link>
                        </Button>
                    </div>
                }
            />

            <div className="mb-4 flex flex-wrap gap-2">
                {([
                    ['systems', isAr ? 'الأنظمة التعليمية' : 'Educational Systems'],
                    ['grades', isAr ? 'الصفوف المفتوحة للقبول' : 'Open Grades by Year'],
                    ['terms', isAr ? 'الشروط والإقرارات' : 'Terms & Declarations'],
                    ['documents', isAr ? 'قائمة المستندات المطلوبة' : 'Required Documents'],
                ] as const).map(([key, label]) => (
                    <Button key={key} variant={tab === key ? 'default' : 'outline'} size="sm" onClick={() => setTab(key)}>
                        {label}
                    </Button>
                ))}
            </div>

            {tab === 'systems' && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'إضافة نظام تعليمي' : 'Add Educational System'}</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={saveSystem} className="space-y-3">
                                <Input placeholder="Code (e.g. ARABIC, LANG, BRITISH, IG)" value={sysForm.data.code} onChange={(e) => sysForm.setData('code', e.target.value)} required />
                                <Input placeholder="English Name (e.g. Languages Section)" value={sysForm.data.name_en} onChange={(e) => sysForm.setData('name_en', e.target.value)} required />
                                <Input dir="rtl" placeholder="الاسم بالعربية (مثال: قسم اللغات)" value={sysForm.data.name_ar} onChange={(e) => sysForm.setData('name_ar', e.target.value)} required />
                                <Button type="submit" disabled={sysForm.processing}><Plus className="me-1.5 h-4 w-4" />{isAr ? 'إضافة' : 'Add System'}</Button>
                            </form>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'الأنظمة التعليمية المفعّلة' : 'Configured Educational Systems'}</CardTitle></CardHeader>
                        <CardContent className="space-y-2">
                            {educationalSystems.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{isAr ? 'لا توجد أنظمة إضافية؛ سيستخدم النظام النظام الافتراضي.' : 'No multiple systems configured (single default system mode).'}</p>
                            ) : (
                                educationalSystems.map((s) => (
                                    <div key={s.id} className="flex items-center justify-between rounded-md border p-3 text-sm">
                                        <div>
                                            <div className="font-medium">{s.name_en} / {s.name_ar}</div>
                                            <Badge variant="outline" className="font-mono text-xs">{s.code}</Badge>
                                        </div>
                                        <Button size="sm" variant="ghost" onClick={() => router.delete(`/students/applications/settings/systems/${s.id}`)}>
                                            <Trash2 className="h-4 w-4 text-destructive" />
                                        </Button>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'grades' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>{isAr ? 'الصفوف المفتوحة للتقديم حسب العام الدراسي' : 'Open Grades for Admission'}</CardTitle>
                        <select
                            value={selectedYearId}
                            onChange={(e) => router.get('/students/applications/settings', { academic_year_id: e.target.value })}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {academicYears.map((y) => <option key={y.id} value={y.id}>{localized(y)}</option>)}
                        </select>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {gradeRows.map((g, idx) => (
                            <div key={g.id} className="grid items-center gap-3 rounded-md border p-3 text-sm md:grid-cols-4">
                                <div className="font-medium">{localized(g)} <span className="font-mono text-xs text-muted-foreground">({g.code})</span></div>
                                <select
                                    value={g.educational_system_id ?? ''}
                                    onChange={(e) => setGradeRows((prev) => prev.map((x, i) => (i === idx ? { ...x, educational_system_id: e.target.value ? Number(e.target.value) : null } : x)))}
                                    className="h-8 rounded-md border bg-background px-2 text-xs"
                                >
                                    <option value="">{isAr ? 'النظام الافتراضي' : 'Default System'}</option>
                                    {educationalSystems.map((s) => <option key={s.id} value={s.id}>{localized(s)}</option>)}
                                </select>
                                <label className="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={g.is_open_for_admission}
                                        onChange={(e) => setGradeRows((prev) => prev.map((x, i) => (i === idx ? { ...x, is_open_for_admission: e.target.checked } : x)))}
                                    />
                                    <span>{g.is_open_for_admission ? (isAr ? 'مفتوح للقبول' : 'Open for Admission') : (isAr ? 'مغلق' : 'Closed')}</span>
                                </label>
                                <Input
                                    type="number"
                                    value={g.capacity ?? ''}
                                    onChange={(e) => setGradeRows((prev) => prev.map((x, i) => (i === idx ? { ...x, capacity: e.target.value ? Number(e.target.value) : null } : x)))}
                                    placeholder={isAr ? 'السعة' : 'Capacity'}
                                />
                            </div>
                        ))}
                        <Button onClick={saveOpenGrades}>{isAr ? 'حفظ الصفوف المفتوحة' : 'Save Open Grades'}</Button>
                    </CardContent>
                </Card>
            )}

            {tab === 'terms' && (
                <form onSubmit={saveSettings}>
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'نصوص الشروط والإقرارات' : 'Terms, Privacy & Consent Declarations'}</CardTitle></CardHeader>
                        <CardContent className="space-y-4">
                            <Input value={settingsForm.data.terms_version} onChange={(e) => settingsForm.setData('terms_version', e.target.value)} placeholder="Version (e.g. 1.0)" className="max-w-xs" />
                            {([
                                ['consent_data_collection', 'Data Collection Consent'],
                                ['consent_privacy', 'Terms & Privacy Policy'],
                                ['consent_school_rules', 'School Rules & Payment Terms'],
                                ['consent_photos', 'Activity Photos Consent'],
                            ] as const).map(([prefix, title]) => (
                                <div key={prefix} className="grid gap-3 rounded-md border p-3 md:grid-cols-2">
                                    <label className="space-y-1 text-xs">
                                        <span className="font-semibold">{title} (EN)</span>
                                        <textarea
                                            rows={3}
                                            value={settingsForm.data[`${prefix}_en`]}
                                            onChange={(e) => settingsForm.setData(`${prefix}_en`, e.target.value)}
                                            className="w-full rounded-md border bg-background p-2 text-sm"
                                        />
                                    </label>
                                    <label className="space-y-1 text-xs">
                                        <span className="font-semibold">{title} (AR)</span>
                                        <textarea
                                            dir="rtl"
                                            rows={3}
                                            value={settingsForm.data[`${prefix}_ar`]}
                                            onChange={(e) => settingsForm.setData(`${prefix}_ar`, e.target.value)}
                                            className="w-full rounded-md border bg-background p-2 text-sm"
                                        />
                                    </label>
                                </div>
                            ))}
                            <Button type="submit" disabled={settingsForm.processing}>{isAr ? 'حفظ الإعدادات' : 'Save Settings'}</Button>
                        </CardContent>
                    </Card>
                </form>
            )}

            {tab === 'documents' && (
                <form onSubmit={saveSettings} className="space-y-4">
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'المستندات المطلوبة (قابلة للتخصيص لكل مدرسة)' : 'Configurable Required Documents'}</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            {settingsForm.data.configured_documents.map((doc, idx) => (
                                <div key={doc.code} className="flex flex-wrap items-center justify-between gap-3 rounded-md border p-3 text-sm">
                                    <div>
                                        <div className="font-medium">{doc.name_en} / {doc.name_ar}</div>
                                        <div className="text-xs text-muted-foreground">
                                            Code: <span className="font-mono">{doc.code}</span> &bull; Condition: {doc.condition}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-4 text-xs">
                                        <label className="flex items-center gap-1.5">
                                            <input
                                                type="checkbox"
                                                checked={doc.enabled}
                                                disabled={doc.code === 'application_fee_receipt'}
                                                onChange={(e) => {
                                                    const next = [...settingsForm.data.configured_documents];
                                                    next[idx] = { ...doc, enabled: e.target.checked };
                                                    settingsForm.setData('configured_documents', next);
                                                }}
                                            />
                                            {isAr ? 'مفعّل' : 'Enabled'}
                                        </label>
                                        <label className="flex items-center gap-1.5">
                                            <input
                                                type="checkbox"
                                                checked={doc.is_required}
                                                onChange={(e) => {
                                                    const next = [...settingsForm.data.configured_documents];
                                                    next[idx] = { ...doc, is_required: e.target.checked };
                                                    settingsForm.setData('configured_documents', next);
                                                }}
                                            />
                                            {isAr ? 'إلزامي' : 'Required'}
                                        </label>
                                    </div>
                                </div>
                            ))}

                            <div className="grid gap-2 rounded-md border border-dashed p-3 md:grid-cols-5">
                                <Input placeholder="code" value={newDoc.code} onChange={(e) => setNewDoc({ ...newDoc, code: e.target.value })} />
                                <Input placeholder="Name (EN)" value={newDoc.name_en} onChange={(e) => setNewDoc({ ...newDoc, name_en: e.target.value })} />
                                <Input dir="rtl" placeholder="الاسم (AR)" value={newDoc.name_ar} onChange={(e) => setNewDoc({ ...newDoc, name_ar: e.target.value })} />
                                <select value={newDoc.condition} onChange={(e) => setNewDoc({ ...newDoc, condition: e.target.value })} className="h-9 rounded-md border bg-background px-2 text-xs">
                                    <option value="always">Always</option>
                                    <option value="transfer">Transfer Only</option>
                                    <option value="special_needs">Special Needs</option>
                                    <option value="deceased_parent">Deceased Parent</option>
                                    <option value="non_parent_guardian">Legal Guardian</option>
                                    <option value="has_sibling">Has Sibling</option>
                                </select>
                                <Button type="button" variant="outline" onClick={addDocumentRule}><Plus className="me-1 h-4 w-4" />{isAr ? 'إضافة مستند' : 'Add'}</Button>
                            </div>

                            <Button type="submit" disabled={settingsForm.processing}>{isAr ? 'حفظ قائمة المستندات' : 'Save Document Rules'}</Button>
                        </CardContent>
                    </Card>
                </form>
            )}
        </>
    );
}
