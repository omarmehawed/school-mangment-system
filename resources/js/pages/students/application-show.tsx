import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Download, Printer, UserCheck, XCircle } from 'lucide-react';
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
    application: {
        id: number;
        application_number: string;
        status: string;
        documents_pending: boolean;
        application_date: string;
        accepted_terms_version?: string | null;
        form_payload?: Record<string, any> | null;
        student?: { id: number; student_number: string | null } | null;
        academic_year?: { name_en: string; name_ar: string } | null;
        educational_system?: { name_en: string; name_ar: string } | null;
        requested_grade_level?: { name_en: string; name_ar: string } | null;
        application_documents: Array<{
            id: number;
            document_code: string;
            label: string;
            side: string;
            original_filename: string;
            file_size: number;
        }>;
    };
    missingDocuments: string[];
    photoUrl: string | null;
    pdfUrl: string;
};

export default function ApplicationShowPage({ application, missingDocuments, photoUrl, pdfUrl }: Props) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';
    const [activeSection, setActiveSection] = useState<'all' | 'student' | 'prev_health' | 'guardians' | 'contacts' | 'documents'>('all');

    const payload = application.form_payload ?? {};
    const student = payload.student ?? {};
    const contacts = payload.contacts ?? {};
    const address = payload.address ?? {};
    const prev = payload.previous_school ?? {};
    const health = payload.health ?? {};
    const guardians = Array.isArray(payload.guardians) ? payload.guardians : [];
    const emergency = payload.emergency_contact ?? {};
    const services = payload.services ?? {};

    useBreadcrumbs([
        { title: isAr ? 'طلبات الالتحاق' : 'Admission Applications', href: '/students/applications' },
        { title: application.application_number, href: `/students/applications/${application.id}` },
    ]);

    const transition = (status: string) => {
        router.patch(`/students/applications/${application.id}/transition`, { status });
    };

    const acceptApplication = () => {
        router.post(`/students/applications/${application.id}/accept`);
    };

    const showSection = (key: string) => activeSection === 'all' || activeSection === key;

    return (
        <>
            <Head title={`${isAr ? 'طلب التحاق' : 'Application'} ${application.application_number}`} />
            <PageHeader
                title={`${application.application_number} — ${student.first_name ?? ''} ${student.father_full_name ?? ''}`.trim()}
                description={`${localized(application.academic_year)} • ${localized(application.requested_grade_level)}`}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href={pdfUrl} target="_blank" rel="noreferrer">
                                <Printer className="me-1.5 h-4 w-4" />
                                {isAr ? 'طباعة PDF' : 'Print PDF'}
                            </a>
                        </Button>
                        {application.status !== 'accepted' && (
                            <Button size="sm" onClick={acceptApplication}>
                                <UserCheck className="me-1.5 h-4 w-4" />
                                {isAr ? 'قبول وإصدار الرقم الطلابي' : 'Accept & Generate Student ID'}
                            </Button>
                        )}
                        {application.status === 'submitted' && (
                            <Button size="sm" variant="secondary" onClick={() => transition('under_review')}>
                                {isAr ? 'قيد المراجعة' : 'Mark Under Review'}
                            </Button>
                        )}
                        {application.status !== 'waitlisted' && application.status !== 'accepted' && (
                            <Button size="sm" variant="outline" onClick={() => transition('waitlisted')}>
                                {isAr ? 'قائمة الانتظار' : 'Waitlist'}
                            </Button>
                        )}
                        {application.status !== 'rejected' && application.status !== 'accepted' && (
                            <Button size="sm" variant="destructive" onClick={() => transition('rejected')}>
                                <XCircle className="me-1.5 h-4 w-4" />
                                {isAr ? 'رفض' : 'Reject'}
                            </Button>
                        )}
                    </div>
                }
            />

            {/* Header Summary Card with Photo */}
            <Card className="mb-5">
                <CardContent className="flex flex-wrap items-center gap-5 p-5">
                    <div className="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-muted">
                        {photoUrl ? (
                            <img src={photoUrl} alt="Student" className="h-full w-full object-cover" />
                        ) : (
                            <span className="text-xs text-muted-foreground">{isAr ? 'لا توجد صورة' : 'No Photo'}</span>
                        )}
                    </div>
                    <div className="space-y-1.5">
                        <div className="flex flex-wrap items-center gap-2">
                            <StatusBadge status={application.status} />
                            {application.documents_pending && (
                                <Badge variant="outline" className="gap-1 border-amber-400 text-amber-700 dark:text-amber-400">
                                    <AlertTriangle className="h-3.5 w-3.5" />
                                    {isAr ? 'مقبول — مستندات ناقصة' : 'Documents Pending'}
                                </Badge>
                            )}
                            {application.student?.student_number && (
                                <Badge variant="secondary" className="gap-1 font-mono">
                                    <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />
                                    <LtrText>{application.student.student_number}</LtrText>
                                </Badge>
                            )}
                        </div>
                        <div className="text-sm text-muted-foreground">
                            {application.student?.id && (
                                <Link href={`/students/${application.student.id}`} className="text-primary underline">
                                    {isAr ? 'فتح ملف الطالب الكامل' : 'Open Full Student Profile'}
                                </Link>
                            )}
                        </div>
                    </div>
                </CardContent>
            </Card>

            {/* Section View Switcher (Individual Section OR All Together) */}
            <div className="mb-4 flex flex-wrap gap-2">
                {([
                    ['all', isAr ? 'عرض جميع الأقسام معاً' : 'Show All Sections'],
                    ['student', isAr ? 'بيانات الطالب' : 'Student Info'],
                    ['prev_health', isAr ? 'المدرسة السابقة والصحة' : 'Previous School & Health'],
                    ['guardians', isAr ? 'أولياء الأمور' : 'Guardians'],
                    ['contacts', isAr ? 'التواصل والعنوان والباص' : 'Contacts, Address & Bus'],
                    ['documents', isAr ? `المستندات (${application.application_documents.length})` : `Documents (${application.application_documents.length})`],
                ] as const).map(([key, label]) => (
                    <Button key={key} size="sm" variant={activeSection === key ? 'default' : 'outline'} onClick={() => setActiveSection(key)}>
                        {label}
                    </Button>
                ))}
            </div>

            <div className="space-y-4">
                {showSection('student') && (
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'بيانات الطالب' : 'Student Information'}</CardTitle></CardHeader>
                        <CardContent className="grid gap-3 text-sm md:grid-cols-3">
                            <div><span className="text-muted-foreground">{isAr ? 'الاسم:' : 'Name:'}</span> <strong>{student.first_name || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'اسم الأب الكامل:' : "Father's Full Name:"}</span> <strong>{student.father_full_name || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'الرقم القومي:' : 'National ID:'}</span> <strong>{student.national_id || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'تاريخ الميلاد:' : 'Date of Birth:'}</span> <strong>{student.date_of_birth || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'محل الميلاد:' : 'Place of Birth:'}</span> <strong>{student.place_of_birth || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'الجنسية / الديانة:' : 'Nationality / Religion:'}</span> <strong>{student.nationality || 'Egyptian'} / {student.religion || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'اللغة الثانية:' : 'Second Language:'}</span> <strong>{student.second_language || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'نوع الالتحاق:' : 'Enrollment Type:'}</span> <strong>{student.enrollment_type || 'new'}</strong></div>
                        </CardContent>
                    </Card>
                )}

                {showSection('prev_health') && (
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'المدرسة السابقة والصحة والدمج' : 'Previous School & Health / Inclusion'}</CardTitle></CardHeader>
                        <CardContent className="grid gap-3 text-sm md:grid-cols-2">
                            <div><span className="text-muted-foreground">{isAr ? 'المدرسة السابقة:' : 'Previous School:'}</span> <strong>{prev.school_name || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'آخر صف مكتمل:' : 'Last Grade / Year:'}</span> <strong>{prev.last_grade_name || '—'} ({prev.last_academic_year || '—'})</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'فصيلة الدم:' : 'Blood Type:'}</span> <strong>{health.blood_type || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'الحساسية / الأمراض:' : 'Allergies / Chronic:'}</span> <strong>{health.allergies_or_chronic || 'None'}</strong></div>
                            <div className="md:col-span-2"><span className="text-muted-foreground">{isAr ? 'دعم تعليمي خاص:' : 'Special Educational Support:'}</span> <strong>{health.requires_special_support ? health.special_support_summary || 'Yes' : 'No'}</strong></div>
                        </CardContent>
                    </Card>
                )}

                {showSection('guardians') && (
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'بيانات أولياء الأمور' : 'Guardians'}</CardTitle></CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {guardians.length === 0 ? (
                                <p className="text-muted-foreground">—</p>
                            ) : (
                                guardians.map((g: any, idx: number) => (
                                    <div key={idx} className="rounded-lg border p-3">
                                        <div className="flex flex-wrap items-center gap-2 font-semibold">
                                            <span>{g.full_four_part_name || '—'}</span>
                                            <Badge variant="outline">{g.relationship_type}</Badge>
                                            {g.is_primary_communicator && <Badge variant="secondary">{isAr ? 'التواصل الأساسي' : 'Primary Contact'}</Badge>}
                                            {g.is_financial_responsible && <Badge variant="secondary">{isAr ? 'المسؤول المالي' : 'Financial'}</Badge>}
                                            {g.is_deceased && <Badge variant="destructive">{isAr ? 'متوفى' : 'Deceased'}</Badge>}
                                        </div>
                                        <div className="mt-1 text-xs text-muted-foreground">
                                            ID: {g.national_id || '—'} • Phone: {g.primary_phone || '—'} • Email: {g.email || '—'} • Job: {g.job_title || g.occupation || '—'} ({g.company_name || '—'})
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                )}

                {showSection('contacts') && (
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'التواصل والعنوان والخدمات' : 'Contacts, Address & Services'}</CardTitle></CardHeader>
                        <CardContent className="grid gap-3 text-sm md:grid-cols-2">
                            <div><span className="text-muted-foreground">{isAr ? 'هاتف / بريد الأب:' : 'Father Phone / Email:'}</span> <strong>{contacts.father_phone || '—'} / {contacts.father_email || '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'هاتف / بريد الأم:' : 'Mother Phone / Email:'}</span> <strong>{contacts.mother_phone || '—'} / {contacts.mother_email || '—'}</strong></div>
                            <div className="md:col-span-2">
                                <span className="text-muted-foreground">{isAr ? 'العنوان:' : 'Address:'}</span>{' '}
                                <strong>{[address.country, address.governorate, address.city, address.area, address.street_name, address.building_number].filter(Boolean).join(', ') || '—'}</strong>
                            </div>
                            <div><span className="text-muted-foreground">{isAr ? 'جهة الطوارئ:' : 'Emergency Contact:'}</span> <strong>{emergency.contact_name ? `${emergency.contact_name} (${emergency.relationship}) — ${emergency.primary_phone}` : '—'}</strong></div>
                            <div><span className="text-muted-foreground">{isAr ? 'خدمة الباص:' : 'Bus Service:'}</span> <strong>{services.wants_bus_service ? services.bus_pickup_point || 'Yes' : 'No'}</strong></div>
                        </CardContent>
                    </Card>
                )}

                {showSection('documents') && (
                    <Card>
                        <CardHeader><CardTitle>{isAr ? 'المستندات المرفوعة' : 'Uploaded Documents'}</CardTitle></CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {missingDocuments.length > 0 && (
                                <div className="rounded-md border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:bg-amber-950/30 dark:text-amber-300">
                                    <strong>{isAr ? 'مستندات إلزامية لم تُرفع بعد:' : 'Outstanding Required Documents:'}</strong> {missingDocuments.join(', ')}
                                </div>
                            )}
                            {application.application_documents.length === 0 ? (
                                <p className="text-muted-foreground">{isAr ? 'لا توجد مستندات مرفوعة.' : 'No documents uploaded yet.'}</p>
                            ) : (
                                application.application_documents.map((doc) => (
                                    <div key={doc.id} className="flex items-center justify-between rounded-md border p-3">
                                        <div>
                                            <div className="font-medium">{doc.label} <Badge variant="outline" className="ms-1 text-[10px]">{doc.side}</Badge></div>
                                            <div className="text-xs text-muted-foreground">{doc.original_filename}</div>
                                        </div>
                                        <Button asChild size="sm" variant="outline">
                                            <a href={`/students/application-documents/${doc.id}/download`}>
                                                <Download className="me-1.5 h-4 w-4" />
                                                {isAr ? 'تحميل' : 'Download'}
                                            </a>
                                        </Button>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
