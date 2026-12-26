import { router } from '@inertiajs/react';
import {
    AlertCircle,
    CheckCircle2,
    Download,
    FileCheck2,
    IdCard,
    Phone,
    Plus,
    ShieldCheck,
    Trash2,
    Upload,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { AuditAttribution } from '@/components/shared/audit-attribution';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { StudentProfilePermissions, StudentProfileProps } from './student-profile-types';

type Props = {
    student: StudentProfileProps['student'];
    can: StudentProfilePermissions;
    isAr: boolean;
    onOpenAddGuardian: () => void;
    onOpenAddEmergency: () => void;
    onOpenUploadDoc: () => void;
};

const OFFICIAL_CHECKLIST = [
    { key: 'birth_certificate', labelEn: 'Birth Certificate', labelAr: 'شهادة الميلاد' },
    { key: 'national_id', labelEn: 'Student National ID Card', labelAr: 'بطاقة الرقم القومي للطالب', legalAge: true },
    { key: 'personal_photo', labelEn: 'Personal Photos', labelAr: 'صور شخصية' },
    { key: 'transfer_certificate', labelEn: 'Transfer Certificate', labelAr: 'شهادة التحويل' },
    { key: 'medical_form', labelEn: 'Medical Form', labelAr: 'الاستمارة الطبية' },
];

export function StudentGuardiansDocumentsTab({
    student,
    can,
    isAr,
    onOpenAddGuardian,
    onOpenAddEmergency,
    onOpenUploadDoc,
}: Props) {
    const [deleteDocId, setDeleteDocId] = useState<number | null>(null);
    const [endGuardianId, setEndGuardianId] = useState<number | null>(null);
    const [archiveEmergencyId, setArchiveEmergencyId] = useState<number | null>(null);

    const isLegalIdAge = Boolean(student.is_legal_id_age);

    return (
        <div className="space-y-6">
            {/* Guardians & Emergency Contacts Card */}
            {can.guardians_view && (
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Users className="size-4 text-primary" />
                            {isAr ? 'أولياء الأمور وجهات الطوارئ' : 'Guardians & Emergency Contacts'}
                        </CardTitle>
                        {can.guardians_create && (
                            <div className="flex flex-wrap gap-2">
                                <Button size="sm" onClick={onOpenAddGuardian}>
                                    <Plus className="me-1.5 size-4" />
                                    {isAr ? 'ربط ولي أمر' : 'Link Guardian'}
                                </Button>
                                <Button size="sm" variant="outline" onClick={onOpenAddEmergency}>
                                    <Plus className="me-1.5 size-4" />
                                    {isAr ? 'جهة طوارئ' : 'Emergency Contact'}
                                </Button>
                            </div>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {student.guardian_links.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {isAr ? 'لا يوجد أولياء أمور مرتبطون.' : 'No guardians linked yet.'}
                            </p>
                        ) : (
                            <div className="grid gap-3 md:grid-cols-2">
                                {student.guardian_links.map((link) => {
                                    const gName = link.guardian
                                        ? (isAr
                                              ? `${link.guardian.first_name_ar ?? ''} ${link.guardian.last_name_ar ?? ''}`.trim() ||
                                                `${link.guardian.first_name_en ?? ''} ${link.guardian.last_name_en ?? ''}`.trim()
                                              : `${link.guardian.first_name_en ?? ''} ${link.guardian.last_name_en ?? ''}`.trim() ||
                                                `${link.guardian.first_name_ar ?? ''} ${link.guardian.last_name_ar ?? ''}`.trim())
                                        : '—';
                                    return (
                                        <div key={link.id} className="rounded-xl border bg-muted/15 p-3.5">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <p className="font-semibold">{gName}</p>
                                                        <Badge variant="outline" className="text-[11px]">
                                                            {link.relationship_type}
                                                        </Badge>
                                                        {link.is_primary_contact && (
                                                            <Badge className="text-[10px]">
                                                                {isAr ? 'أساسي' : 'Primary'}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                    <p className="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground" dir="ltr">
                                                        <Phone className="size-3.5" />
                                                        {link.guardian?.primary_phone ?? '—'}
                                                        {link.guardian?.email ? ` · ${link.guardian.email}` : ''}
                                                    </p>
                                                    <AuditAttribution
                                                        actor={link.updater ?? link.creator}
                                                        timestamp={link.updated_at ?? link.created_at}
                                                        action={link.updater ? 'updated' : 'created'}
                                                        className="mt-2"
                                                    />
                                                </div>
                                                {can.guardians_delete && !link.effective_to && (
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        className="size-8 text-destructive hover:text-destructive"
                                                        onClick={() => setEndGuardianId(link.id)}
                                                        title={isAr ? 'إلغاء الارتباط' : 'Remove link'}
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        {student.emergency_contacts.length > 0 && (
                            <div className="border-t pt-3">
                                <p className="mb-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    {isAr ? 'جهات اتصال الطوارئ' : 'Emergency Contacts'}
                                </p>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {student.emergency_contacts.map((c) => (
                                        <div key={c.id} className="flex items-center justify-between rounded-lg border p-2.5 text-sm">
                                            <div>
                                                <p className="font-medium">
                                                    {c.contact_name}{' '}
                                                    <span className="text-xs text-muted-foreground">({c.relationship})</span>
                                                </p>
                                                <p className="text-xs text-muted-foreground" dir="ltr">
                                                    {c.primary_phone}
                                                </p>
                                            </div>
                                            {can.guardians_delete && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-7 text-destructive"
                                                    onClick={() => setArchiveEmergencyId(c.id)}
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {/* Student Official Documents Card */}
            {can.documents_view && (
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <FileCheck2 className="size-4 text-primary" />
                            {isAr ? 'المستندات الرسمية للطالب' : 'Student Official Documents'}
                        </CardTitle>
                        {can.documents_create && (
                            <Button size="sm" onClick={onOpenUploadDoc}>
                                <Upload className="me-1.5 size-4" />
                                {isAr ? 'رفع مستند' : 'Upload Document'}
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {/* Guardrail #4: Legal-Age 15+ National ID Card Highlight */}
                        {isLegalIdAge && (
                            <div
                                className="flex items-start gap-2.5 rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-950"
                                data-test="legal-age-id-highlight"
                            >
                                <IdCard className="mt-0.5 size-4 shrink-0 text-amber-700" />
                                <div>
                                    <p className="font-semibold">
                                        {isAr
                                            ? `بطاقة الرقم القومي للطالب مطلوبة (العمر ${student.age_years} سنة)`
                                            : `Student National ID Card Recommended (Age ${student.age_years})`}
                                    </p>
                                    <p className="text-amber-900/80">
                                        {isAr
                                            ? 'بلغ الطالب السن القانوني (15 عاماً فأكثر) — يُنصح برفع صورة بطاقة الرقم القومي للطالب.'
                                            : 'This student has reached legal ID age (15+) — please upload a copy of their National ID Card.'}
                                    </p>
                                </div>
                            </div>
                        )}

                        {/* Official Document Checklist Strip */}
                        <div className="flex flex-wrap gap-2">
                            {OFFICIAL_CHECKLIST.map((item) => {
                                const uploaded = student.documents.some((d) => {
                                    const haystack = `${d.title} ${d.document_type?.code ?? ''} ${d.document_type?.name_en ?? ''} ${d.document_type?.name_ar ?? ''}`.toLowerCase();
                                    return (
                                        haystack.includes(item.key.replace('_', ' ')) ||
                                        haystack.includes(item.key) ||
                                        (item.legalAge && (haystack.includes('national') || haystack.includes('قومي')))
                                    );
                                });
                                const highlightMissing = item.legalAge && isLegalIdAge && !uploaded;
                                return (
                                    <span
                                        key={item.key}
                                        className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium ${
                                            uploaded
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                : highlightMissing
                                                  ? 'border-amber-300 bg-amber-50 text-amber-900'
                                                  : 'border-border bg-muted/30 text-muted-foreground'
                                        }`}
                                    >
                                        {uploaded ? (
                                            <CheckCircle2 className="size-3.5 text-emerald-600" />
                                        ) : highlightMissing ? (
                                            <AlertCircle className="size-3.5 text-amber-600" />
                                        ) : null}
                                        {isAr ? item.labelAr : item.labelEn}
                                    </span>
                                );
                            })}
                        </div>

                        {student.documents.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {isAr ? 'لم يتم رفع مستندات رسمية بعد.' : 'No official documents uploaded yet.'}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {student.documents.map((doc) => (
                                    <div
                                        key={doc.id}
                                        className="flex flex-col gap-2 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-medium">{doc.title}</p>
                                                <Badge
                                                    variant={doc.verification_status === 'verified' ? 'default' : 'secondary'}
                                                    className="text-[11px]"
                                                >
                                                    {doc.verification_status}
                                                </Badge>
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {doc.document_type
                                                    ? isAr
                                                        ? doc.document_type.name_ar
                                                        : doc.document_type.name_en
                                                    : '—'}{' '}
                                                · {doc.original_filename}
                                            </p>
                                            <AuditAttribution
                                                actor={doc.verifier ?? doc.updater ?? doc.uploader}
                                                timestamp={doc.verified_at ?? doc.updated_at ?? doc.uploaded_at}
                                                action={doc.verifier ? 'verified' : doc.updater ? 'updated' : 'created'}
                                                className="mt-1"
                                            />
                                        </div>
                                        <div className="flex items-center gap-1.5">
                                            <Button size="sm" variant="outline" asChild>
                                                <a href={`/students/documents/${doc.id}/download`} target="_blank" rel="noreferrer">
                                                    <Download className="me-1 size-3.5" />
                                                    {isAr ? 'تحميل' : 'Download'}
                                                </a>
                                            </Button>
                                            {can.documents_edit && doc.verification_status !== 'verified' && (
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    onClick={() =>
                                                        router.patch(
                                                            `/students/documents/${doc.id}/verify`,
                                                            { verification_status: 'verified' },
                                                            { preserveScroll: true },
                                                        )
                                                    }
                                                >
                                                    <ShieldCheck className="me-1 size-3.5" />
                                                    {isAr ? 'توثيق' : 'Verify'}
                                                </Button>
                                            )}
                                            {can.documents_delete && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-8 text-destructive"
                                                    onClick={() => setDeleteDocId(doc.id)}
                                                >
                                                    <Trash2 className="size-4" />
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            <ConfirmDialog
                open={deleteDocId !== null}
                onOpenChange={(open) => !open && setDeleteDocId(null)}
                title={isAr ? 'حذف المستند؟' : 'Delete document?'}
                description={isAr ? 'سيتم حذف هذا المستند من ملف الطالب.' : 'This document will be removed from the student profile.'}
                destructive
                onConfirm={() => {
                    if (deleteDocId === null) return;
                    router.delete(`/students/documents/${deleteDocId}`, {
                        preserveScroll: true,
                        onFinish: () => setDeleteDocId(null),
                    });
                }}
            />

            <ConfirmDialog
                open={endGuardianId !== null}
                onOpenChange={(open) => !open && setEndGuardianId(null)}
                title={isAr ? 'إلغاء ارتباط ولي الأمر؟' : 'Remove guardian link?'}
                description={isAr ? 'سيتم إنهاء ارتباط ولي الأمر بهذا الطالب.' : 'This will end the guardian relationship for this student.'}
                destructive
                onConfirm={() => {
                    if (endGuardianId === null) return;
                    router.patch(`/students/guardian-links/${endGuardianId}/end`, {}, {
                        preserveScroll: true,
                        onFinish: () => setEndGuardianId(null),
                    });
                }}
            />

            <ConfirmDialog
                open={archiveEmergencyId !== null}
                onOpenChange={(open) => !open && setArchiveEmergencyId(null)}
                title={isAr ? 'أرشفة جهة الطوارئ؟' : 'Archive emergency contact?'}
                description={isAr ? 'سيتم أرشفة جهة الاتصال هذه.' : 'This emergency contact will be archived.'}
                destructive
                onConfirm={() => {
                    if (archiveEmergencyId === null) return;
                    router.patch(`/students/emergency-contacts/${archiveEmergencyId}/archive`, {}, {
                        preserveScroll: true,
                        onFinish: () => setArchiveEmergencyId(null),
                    });
                }}
            />
        </div>
    );
}
