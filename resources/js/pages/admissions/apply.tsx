import { Head, Link } from '@inertiajs/react';
import {
    AlertCircle,
    AlertTriangle,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Cloud,
    Copy,
    FileText,
    Lock,
    Plus,
    Printer,
    Save,
    Search,
    Trash2,
    Upload,
    UserPlus,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string; code?: string };
type GradeOption = Option & { educational_system_id?: number | null; stage?: Option | null };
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
type UploadedDoc = {
    id: number;
    document_code: string;
    label: string;
    side: string;
    original_filename: string;
    file_size: number;
};
type GuardianForm = {
    full_four_part_name: string;
    relationship_type: string;
    national_id: string;
    nationality: string;
    religion: string;
    marital_status: string;
    educational_qualification: string;
    occupation: string;
    job_title: string;
    employer: string;
    company_name: string;
    company_address: string;
    primary_phone: string;
    secondary_phone: string;
    whatsapp_number: string;
    landline_number: string;
    email: string;
    same_address_as_student: boolean;
    address: string;
    is_primary_communicator: boolean;
    is_financial_responsible: boolean;
    is_deceased: boolean;
};

type Props = {
    school: { name_en: string; name_ar: string; code: string; email?: string | null; primary_phone?: string | null; logo_url?: string | null };
    academicYear: { id: number; code: string; name_en: string; name_ar: string; start_date: string; end_date: string };
    branches: Option[];
    educationalSystems: Option[];
    openGrades: GradeOption[];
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
    resumeApplication?: {
        id: number;
        application_number: string;
        status: string;
        form_payload?: Record<string, unknown>;
        application_documents?: UploadedDoc[];
    } | null;
    prefillParentPayload?: Record<string, unknown> | null;
    parentChildren: Array<{ id: number; student_number: string; full_name: string; grade?: string | null }>;
    isInternal: boolean;
};

const NATIONALITIES = ['Egyptian', 'Saudi', 'Emirati', 'Jordanian', 'Kuwaiti', 'Lebanese', 'Syrian', 'Sudanese', 'British', 'American', 'French', 'German', 'Other'];
const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const MARITAL_STATUSES = [
    { value: 'married', en: 'Married', ar: 'متزوج / متزوجة' },
    { value: 'divorced', en: 'Divorced', ar: 'مطلق / مطلقة' },
    { value: 'widowed', en: 'Widowed', ar: 'أرمل / أرملة' },
    { value: 'separated', en: 'Separated', ar: 'منفصل / منفصلة' },
    { value: 'single', en: 'Single', ar: 'أعزب / عزباء' },
];

const RELATIONSHIP_LABELS: Record<string, { en: string; ar: string }> = {
    father: { en: 'Father', ar: 'الأب' },
    mother: { en: 'Mother', ar: 'الأم' },
    grandfather: { en: 'Grandfather', ar: 'الجد' },
    grandmother: { en: 'Grandmother', ar: 'الجدة' },
    legal_guardian: { en: 'Legal Guardian', ar: 'وصي قانوني' },
    other: { en: 'Other', ar: 'أخرى' },
};

function emptyGuardian(rel = 'father'): GuardianForm {
    return {
        full_four_part_name: '',
        relationship_type: rel,
        national_id: '',
        nationality: 'Egyptian',
        religion: 'muslim',
        marital_status: 'married',
        educational_qualification: '',
        occupation: '',
        job_title: '',
        employer: '',
        company_name: '',
        company_address: '',
        primary_phone: '',
        secondary_phone: '',
        whatsapp_number: '',
        landline_number: '',
        email: '',
        same_address_as_student: true,
        address: '',
        is_primary_communicator: rel === 'father',
        is_financial_responsible: rel === 'father',
        is_deceased: false,
    };
}

function calcAgeYearsMonths(dob: string): { years: number; months: number } | null {
    if (!dob) return null;
    const birth = new Date(dob);
    if (Number.isNaN(birth.getTime())) return null;
    const now = new Date();
    let years = now.getFullYear() - birth.getFullYear();
    let months = now.getMonth() - birth.getMonth();
    if (now.getDate() < birth.getDate()) months -= 1;
    if (months < 0) {
        years -= 1;
        months += 12;
    }
    if (years < 0) return null;
    return { years, months };
}

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

type StepKey = 'student' | 'siblings_prev' | 'guardians' | 'contacts' | 'documents' | 'health' | 'review';

export default function AdmissionApply({
    school,
    academicYear,
    branches,
    educationalSystems,
    openGrades,
    settings,
    resumeApplication,
    prefillParentPayload,
    parentChildren,
    isInternal,
}: Props) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';
    const initial = (resumeApplication?.form_payload ?? {}) as Record<string, any>;
    const prefill = (prefillParentPayload ?? {}) as Record<string, any>;

    const [stepKey, setStepKey] = useState<StepKey>('student');
    const [appId, setAppId] = useState<number | null>(resumeApplication?.id ?? null);
    const [appNumber, setAppNumber] = useState<string>(resumeApplication?.application_number ?? '');
    const [branchId, setBranchId] = useState<string>(String(branches[0]?.id ?? ''));
    const [systemId, setSystemId] = useState<string>(
        String(initial.educational_system_id ?? (educationalSystems.length === 1 ? educationalSystems[0].id : '')),
    );
    const [gradeId, setGradeId] = useState<string>(String(initial.requested_grade_level_id ?? ''));
    const [linkedSiblingId, setLinkedSiblingId] = useState<string>(String(initial.linked_sibling_student_id ?? ''));
    const [linkedSiblingInfo, setLinkedSiblingInfo] = useState<string>('');
    const [guardiansLockedFromSibling, setGuardiansLockedFromSibling] = useState<boolean>(Boolean(initial.linked_sibling_student_id));

    const [student, setStudent] = useState({
        first_name: initial.student?.first_name ?? '',
        father_full_name: initial.student?.father_full_name ?? '',
        national_id: initial.student?.national_id ?? '',
        date_of_birth: initial.student?.date_of_birth ?? '',
        place_of_birth: initial.student?.place_of_birth ?? '', // No default — manual entry
        gender: initial.student?.gender ?? 'male',
        nationality: initial.student?.nationality ?? 'Egyptian', // Egyptian default
        religion: initial.student?.religion ?? 'muslim', // Muslim or Christian
        second_language: initial.student?.second_language ?? (settings.second_language_options?.[0] ?? 'French'),
        enrollment_type: initial.student?.enrollment_type ?? 'new',
    });

    const [hasSiblingsInSchool, setHasSiblingsInSchool] = useState<boolean>(
        Boolean(initial.siblings?.has_siblings || initial.linked_sibling_student_id),
    );
    const [isTransferring, setIsTransferring] = useState<boolean>(
        (initial.student?.enrollment_type ?? 'new') === 'transfer',
    );

    const [previousSchool, setPreviousSchool] = useState({
        school_name: initial.previous_school?.school_name ?? '',
        school_type: initial.previous_school?.school_type ?? '',
        last_grade_name: initial.previous_school?.last_grade_name ?? '',
        last_academic_year: initial.previous_school?.last_academic_year ?? '',
        leaving_reason: initial.previous_school?.leaving_reason ?? '',
    });

    const [siblings, setSiblings] = useState({
        has_siblings: Boolean(initial.siblings?.has_siblings ?? false),
        sibling_name: initial.siblings?.sibling_name ?? '',
        sibling_grade: initial.siblings?.sibling_grade ?? '',
    });

    const [health, setHealth] = useState({
        blood_type: initial.health?.blood_type ?? '',
        allergies_or_chronic: initial.health?.allergies_or_chronic ?? '',
        requires_special_support: Boolean(initial.health?.requires_special_support ?? false),
        special_support_summary: initial.health?.special_support_summary ?? '',
    });

    const [guardians, setGuardians] = useState<GuardianForm[]>(
        Array.isArray(initial.guardians) && initial.guardians.length > 0
            ? initial.guardians
            : Array.isArray(prefill.guardians) && prefill.guardians.length > 0
              ? prefill.guardians
              : [emptyGuardian('father'), emptyGuardian('mother')],
    );

    const [studentEmail, setStudentEmail] = useState<string>(initial.contacts?.student_email ?? '');

    const [address, setAddress] = useState({
        country: initial.address?.country ?? prefill.address?.country ?? 'Egypt',
        governorate: initial.address?.governorate ?? prefill.address?.governorate ?? '',
        city: initial.address?.city ?? prefill.address?.city ?? '',
        area: initial.address?.area ?? prefill.address?.area ?? '',
        street_name: initial.address?.street_name ?? prefill.address?.street_name ?? '',
        building_number: initial.address?.building_number ?? prefill.address?.building_number ?? '',
        floor_number: initial.address?.floor_number ?? prefill.address?.floor_number ?? '',
        apartment_number: initial.address?.apartment_number ?? prefill.address?.apartment_number ?? '',
        nearest_landmark: initial.address?.nearest_landmark ?? prefill.address?.nearest_landmark ?? '',
        postal_code: initial.address?.postal_code ?? prefill.address?.postal_code ?? '',
    });

    const [emergencyMode, setEmergencyMode] = useState<string>(initial.emergency_contact?.mode ?? 'other');
    const [emergencyContact, setEmergencyContact] = useState({
        contact_name: initial.emergency_contact?.contact_name ?? prefill.emergency_contact?.contact_name ?? '',
        relationship: initial.emergency_contact?.relationship ?? prefill.emergency_contact?.relationship ?? '',
        primary_phone: initial.emergency_contact?.primary_phone ?? prefill.emergency_contact?.primary_phone ?? '',
    });

    const [services, setServices] = useState({
        wants_bus_service: Boolean(initial.services?.wants_bus_service ?? false),
        bus_pickup_point: initial.services?.bus_pickup_point ?? '',
        heard_about_school: initial.services?.heard_about_school ?? '',
    });

    const [consents, setConsents] = useState({
        data_collection: Boolean(initial.consents?.data_collection ?? false),
        privacy: Boolean(initial.consents?.privacy ?? false),
        school_rules: Boolean(initial.consents?.school_rules ?? false),
        photos: Boolean(initial.consents?.photos ?? false),
    });

    const [uploadedDocs, setUploadedDocs] = useState<UploadedDoc[]>(resumeApplication?.application_documents ?? []);
    const [resumeQuery, setResumeQuery] = useState('');
    const [siblingLookupQuery, setSiblingLookupQuery] = useState('');
    const [busy, setBusy] = useState(false);
    const [autoSaveState, setAutoSaveState] = useState<'idle' | 'saving' | 'saved'>('idle');
    const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; text: string } | null>(null);
    const [submittedPdfUrl, setSubmittedPdfUrl] = useState<string | null>(null);
    const [duplicateModal, setDuplicateModal] = useState<{
        id: number;
        application_number: string;
        status: string;
        application_date: string;
        secondsLeft: number;
    } | null>(null);
    const acknowledgedDuplicateRef = useRef<string>('');

    const age = useMemo(() => calcAgeYearsMonths(student.date_of_birth), [student.date_of_birth]);

    const filteredGrades = useMemo(() => {
        if (!systemId || educationalSystems.length <= 1) return openGrades;
        const matching = openGrades.filter((g) => !g.educational_system_id || String(g.educational_system_id) === systemId);
        return matching.length > 0 ? matching : openGrades;
    }, [openGrades, systemId, educationalSystems.length]);

    const livingGuardians = useMemo(() => guardians.filter((g) => !g.is_deceased), [guardians]);

    const relLabel = (rel: string) => (isAr ? RELATIONSHIP_LABELS[rel]?.ar ?? rel : RELATIONSHIP_LABELS[rel]?.en ?? rel);

    const showSiblingsOrPrevStep = hasSiblingsInSchool || isTransferring;

    // Step definitions — Health & Inclusion is Section 6!
    const visibleSteps = useMemo(() => {
        const list: Array<{ key: StepKey; label: string }> = [
            { key: 'student', label: isAr ? '1. بيانات الطالب' : '1. Student Info' },
        ];
        if (showSiblingsOrPrevStep) {
            list.push({
                key: 'siblings_prev',
                label: isAr ? 'الأشقاء والمدرسة السابقة' : 'Siblings & Previous School',
            });
        }
        list.push(
            { key: 'guardians', label: isAr ? '2. أولياء الأمور' : '2. Guardians' },
            { key: 'contacts', label: isAr ? '3. التواصل والعنوان والخدمات' : '3. Contacts, Address & Services' },
            { key: 'documents', label: isAr ? '4. المستندات' : '4. Documents' },
            { key: 'health', label: isAr ? '6. الصحة والدمج' : '6. Health & Inclusion' },
            { key: 'review', label: isAr ? '7. المراجعة والإرسال' : '7. Review & Submit' },
        );
        return list;
    }, [showSiblingsOrPrevStep, isAr]);

    const currentStepIdx = Math.max(0, visibleSteps.findIndex((s) => s.key === stepKey));

    // Derive contacts payload dynamically from living guardians
    const buildPayload = () => {
        const father = livingGuardians.find((g) => g.relationship_type === 'father') ?? livingGuardians[0];
        const mother = livingGuardians.find((g) => g.relationship_type === 'mother');
        return {
            educational_system_id: systemId || null,
            requested_grade_level_id: gradeId || null,
            linked_sibling_student_id: linkedSiblingId || null,
            student: {
                ...student,
                enrollment_type: isTransferring ? 'transfer' : 'new',
            },
            previous_school: isTransferring ? previousSchool : {},
            siblings: { ...siblings, has_siblings: hasSiblingsInSchool },
            health,
            guardians,
            contacts: {
                father_phone: father?.primary_phone ?? '',
                father_whatsapp: father?.whatsapp_number ?? '',
                father_email: father?.email ?? '',
                mother_phone: mother?.primary_phone ?? '',
                mother_whatsapp: mother?.whatsapp_number ?? '',
                mother_email: mother?.email ?? '',
                student_email: studentEmail,
            },
            address,
            emergency_contact: { ...emergencyContact, mode: emergencyMode },
            services,
            consents,
        };
    };

    const saveDraft = async (silent = false, overrideAppNumber?: string): Promise<number | null> => {
        if (!silent) {
            setBusy(true);
            setFeedback(null);
        } else {
            setAutoSaveState('saving');
        }
        try {
            const res = await fetch('/apply/draft', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                body: JSON.stringify({
                    application_number: overrideAppNumber ?? (appNumber || null),
                    academic_year_id: academicYear.id,
                    branch_id: branchId || null,
                    source: isInternal ? 'internal' : 'online',
                    payload: buildPayload(),
                }),
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message ?? 'Could not save draft.');
            setAppId(json.id);
            setAppNumber(json.application_number);
            setAutoSaveState('saved');
            if (!silent) {
                setFeedback({
                    type: 'success',
                    text: isAr
                        ? `تم حفظ المسودة! رقم الطلب الخاص بك هو: ${json.application_number}`
                        : `Draft saved! Your Application Number is: ${json.application_number}`,
                });
            }
            return json.id as number;
        } catch (err) {
            setAutoSaveState('idle');
            if (!silent) {
                setFeedback({ type: 'error', text: err instanceof Error ? err.message : 'Error saving draft.' });
            }
            return null;
        } finally {
            if (!silent) setBusy(false);
        }
    };

    // Google Forms-style automatic draft save as soon as the user starts typing or editing
    const isInitialMount = useRef(true);
    const autoSaveSnapshot = JSON.stringify({
        branchId,
        systemId,
        gradeId,
        linkedSiblingId,
        student,
        hasSiblingsInSchool,
        isTransferring,
        previousSchool,
        siblings,
        health,
        guardians,
        studentEmail,
        address,
        emergencyContact,
        services,
        consents,
    });

    useEffect(() => {
        if (isInitialMount.current) {
            isInitialMount.current = false;
            return;
        }
        if (submittedPdfUrl || duplicateModal !== null) return;

        const timer = window.setTimeout(() => {
            void saveDraft(true);
        }, 850);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [autoSaveSnapshot]);

    // Check for duplicate student application using National ID + Date of Birth
    useEffect(() => {
        const nid = student.national_id.trim();
        const dob = student.date_of_birth.trim();
        if (nid.length < 6 || !dob || submittedPdfUrl) return;

        const key = `${nid}|${dob}`;
        if (acknowledgedDuplicateRef.current === key) return;

        const timer = window.setTimeout(async () => {
            try {
                const res = await fetch('/apply/check-duplicate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                    body: JSON.stringify({
                        academic_year_id: academicYear.id,
                        national_id: nid,
                        date_of_birth: dob,
                        exclude_application_number: appNumber || null,
                    }),
                });
                if (!res.ok) return;
                const json = await res.json();
                if (json.duplicate && json.application) {
                    acknowledgedDuplicateRef.current = key;
                    setDuplicateModal({
                        ...json.application,
                        secondsLeft: 5,
                    });
                }
            } catch {
                // Silent network resilience
            }
        }, 500);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [student.national_id, student.date_of_birth]);

    // 5-second countdown for Duplicate Alert Modal -> automatically saves data into the existing application
    useEffect(() => {
        if (!duplicateModal) return;

        if (duplicateModal.secondsLeft <= 0) {
            const targetNumber = duplicateModal.application_number;
            const targetId = duplicateModal.id;
            setAppId(targetId);
            setAppNumber(targetNumber);
            setDuplicateModal(null);
            void saveDraft(true, targetNumber);
            setFeedback({
                type: 'success',
                text: isAr
                    ? `تم حفظ بياناتك تلقائياً على الطلب الموجود (${targetNumber}) دون إنشاء طلب مكرر.`
                    : `Your data was automatically saved to the existing application (${targetNumber}) without creating a duplicate.`,
            });
            return;
        }

        const tick = window.setTimeout(() => {
            setDuplicateModal((prev) => (prev ? { ...prev, secondsLeft: prev.secondsLeft - 1 } : null));
        }, 1000);

        return () => window.clearTimeout(tick);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [duplicateModal]);

    const handleResume = async () => {
        if (!resumeQuery.trim()) return;
        setBusy(true);
        setFeedback(null);
        try {
            const res = await fetch('/apply/resume', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                body: JSON.stringify({ identifier: resumeQuery.trim() }),
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message ?? 'Application not found.');
            window.location.href = `/apply/${academicYear.code}?resume=${encodeURIComponent(json.application.application_number)}`;
        } catch (err) {
            setFeedback({ type: 'error', text: err instanceof Error ? err.message : 'Not found.' });
        } finally {
            setBusy(false);
        }
    };

    const handleSiblingLookup = async (overrideQuery?: string) => {
        const q = (overrideQuery ?? siblingLookupQuery).trim();
        if (!q) return;
        setBusy(true);
        setFeedback(null);
        try {
            const res = await fetch('/apply/sibling-lookup', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                body: JSON.stringify({ query: q }),
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message ?? 'Sibling not found.');
            setLinkedSiblingId(String(json.sibling.id));
            setLinkedSiblingInfo(`${json.sibling.full_name} (${json.sibling.student_number})`);
            setHasSiblingsInSchool(true);
            setSiblings({ has_siblings: true, sibling_name: json.sibling.full_name, sibling_grade: json.sibling.grade ?? '' });
            if (Array.isArray(json.guardians) && json.guardians.length > 0) {
                setGuardians(json.guardians);
                setGuardiansLockedFromSibling(true);
            }
            if (json.address) setAddress((prev) => ({ ...prev, ...json.address }));
            setFeedback({
                type: 'success',
                text: isAr
                    ? `تم ربط ملف الشقيق ${json.sibling.full_name} وسحب بيانات ولي الأمر تلقائياً (مقفلة من التعديل).`
                    : `Linked sibling ${json.sibling.full_name} — guardian details were pulled automatically and locked.`,
            });
        } catch (err) {
            setFeedback({ type: 'error', text: err instanceof Error ? err.message : 'Lookup failed.' });
        } finally {
            setBusy(false);
        }
    };

    const handleEmergencyModeChange = (val: string) => {
        setEmergencyMode(val);
        if (val !== 'other') {
            const idx = Number(val);
            const g = livingGuardians[idx];
            if (g) {
                setEmergencyContact({
                    contact_name: g.full_four_part_name,
                    relationship: relLabel(g.relationship_type),
                    primary_phone: g.primary_phone,
                });
            }
        }
    };

    const handleFileUpload = async (doc: DocConfig, side: 'single' | 'front' | 'back', file: File | null) => {
        if (!file) return;
        if (file.size > 10 * 1024 * 1024) {
            setFeedback({ type: 'error', text: isAr ? 'الحد الأقصى لحجم الملف 10 ميجابايت.' : 'Maximum file size is 10 MB.' });
            return;
        }
        let targetId = appId;
        if (!targetId) {
            targetId = await saveDraft(true);
            if (!targetId) return;
        }
        const formData = new FormData();
        formData.append('document_code', doc.code);
        formData.append('label', isAr ? doc.name_ar : doc.name_en);
        formData.append('side', side);
        formData.append('file', file);

        setBusy(true);
        try {
            const res = await fetch(`/apply/${targetId}/documents`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                body: formData,
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message ?? 'Upload failed.');
            setUploadedDocs((prev) => [
                ...prev.filter((d) => !(d.document_code === doc.code && d.side === side)),
                json.document,
            ]);
            setFeedback({ type: 'success', text: isAr ? `تم رفع ${file.name} بنجاح.` : `Uploaded ${file.name} successfully.` });
        } catch (err) {
            setFeedback({ type: 'error', text: err instanceof Error ? err.message : 'Upload failed.' });
        } finally {
            setBusy(false);
        }
    };

    const handleSubmit = async () => {
        let targetId = appId;
        if (!targetId) {
            targetId = await saveDraft(true);
            if (!targetId) return;
        }
        setBusy(true);
        setFeedback(null);
        try {
            const res = await fetch(`/apply/${targetId}/submit`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                body: JSON.stringify({ payload: buildPayload() }),
            });
            const json = await res.json();
            if (!res.ok) {
                const firstErr = json.errors ? Object.values(json.errors).flat()[0] : json.message;
                throw new Error(String(firstErr ?? 'Submission failed.'));
            }
            setSubmittedPdfUrl(json.pdf_url);
            setFeedback({
                type: 'success',
                text: isAr
                    ? `تم إرسال طلب الالتحاق بنجاح! رقم الطلب: ${json.application_number}`
                    : `Application submitted successfully! Application Number: ${json.application_number}`,
            });
        } catch (err) {
            setFeedback({ type: 'error', text: err instanceof Error ? err.message : 'Submission error.' });
        } finally {
            setBusy(false);
        }
    };

    const applicableDocs = useMemo(() => {
        const hasDeceased = guardians.some((g) => g.is_deceased);
        const hasNonParent = guardians.some((g) => !['father', 'mother', 'grandfather', 'grandmother', ''].includes(g.relationship_type));
        const hasSpecial = health.requires_special_support || health.allergies_or_chronic.trim() !== '';
        return (settings.configured_documents ?? []).filter((doc) => {
            if (!doc.enabled) return false;
            switch (doc.condition) {
                case 'always':
                case 'kg_primary':
                    return true;
                case 'transfer':
                    return isTransferring;
                case 'special_needs':
                    return hasSpecial;
                case 'deceased_parent':
                    return hasDeceased;
                case 'non_parent_guardian':
                    return hasNonParent;
                case 'has_sibling':
                    return hasSiblingsInSchool;
                default:
                    return true;
            }
        });
    }, [settings.configured_documents, guardians, health, hasSiblingsInSchool, isTransferring]);

    const incompleteWarnings = useMemo(() => {
        const issues: string[] = [];
        if (!student.first_name.trim()) issues.push(isAr ? 'الاسم الأول للطالب مطلوب' : 'Student first name is required');
        if (!hasSiblingsInSchool && !student.father_full_name.trim()) {
            issues.push(isAr ? 'اسم الأب الكامل مطلوب' : "Father's full name is required");
        }
        if (!gradeId) issues.push(isAr ? 'الصف الدراسي مطلوب' : 'Grade level is required');
        const hasAnyGuardianEmail = livingGuardians.some((g) => g.email.trim() !== '');
        if (!hasAnyGuardianEmail) {
            issues.push(isAr ? 'يجب إدخال بريد إلكتروني واحد على الأقل لولي الأمر' : 'At least one living guardian email address is required');
        }
        const missingPhoneOrWa = livingGuardians.some((g) => !g.primary_phone.trim() || !g.whatsapp_number.trim());
        if (livingGuardians.length > 0 && missingPhoneOrWa) {
            issues.push(isAr ? 'رقم الموبايل الأساسي ورقم الواتساب إلزاميان لكل ولي أمر' : 'Primary mobile and WhatsApp numbers are mandatory for living guardians');
        }
        if (!address.city.trim() && !address.street_name.trim()) {
            issues.push(isAr ? 'عنوان السكن مطلوب' : 'Home address is mandatory');
        }
        return issues;
    }, [student, hasSiblingsInSchool, gradeId, livingGuardians, address, isAr]);

    if (submittedPdfUrl) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-12">
                <Head title={isAr ? 'تم إرسال الطلب' : 'Application Submitted'} />
                <Card className="border-emerald-200 bg-emerald-50/40 dark:bg-emerald-950/20">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-emerald-700 dark:text-emerald-400">
                            <CheckCircle2 className="h-6 w-6" />
                            {isAr ? 'تم إرسال طلب الالتحاق بنجاح!' : 'Admission Application Submitted!'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <p className="text-sm text-muted-foreground">
                            {isAr ? 'احتفظ برقم الطلب لمتابعة حالة القبول:' : 'Save your unique Application Number to track your admission status:'}
                        </p>
                        <div className="flex items-center justify-between rounded-lg border bg-background p-4">
                            <span className="font-mono text-2xl font-bold">{appNumber}</span>
                            <Button variant="outline" size="sm" onClick={() => navigator.clipboard.writeText(appNumber)}>
                                <Copy className="me-1.5 h-4 w-4" />
                                {isAr ? 'نسخ' : 'Copy'}
                            </Button>
                        </div>
                        <div className="flex flex-wrap gap-3 pt-2">
                            <Button asChild>
                                <a href={submittedPdfUrl} target="_blank" rel="noreferrer">
                                    <Printer className="me-1.5 h-4 w-4" />
                                    {isAr ? 'عرض / طباعة الطلب PDF' : 'View / Print Full Application PDF'}
                                </a>
                            </Button>
                            <Button asChild variant="outline">
                                <a href={`/apply/${academicYear.code}?parent_from=${encodeURIComponent(appNumber)}`}>
                                    <UserPlus className="me-1.5 h-4 w-4" />
                                    {isAr ? 'التقديم لطالب آخر (بنفس بيانات الوالدين)' : 'Apply for Another Student (Reuse Parent Info)'}
                                </a>
                            </Button>
                            {isInternal && (
                                <Button asChild variant="secondary">
                                    <Link href="/students/applications">{isAr ? 'العودة لطلبات الالتحاق' : 'Back to Admission Applications'}</Link>
                                </Button>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        );
    }

    return (
        <div className="mx-auto max-w-5xl space-y-6 px-4 py-6">
            <Head title={`${isAr ? 'طلب التحاق' : 'Admission Application'} — ${localized(school)}`} />

            {/* Top School Header + Live Auto-Save Status */}
            <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-card p-5">
                <div className="flex items-center gap-3">
                    {school.logo_url && <img src={school.logo_url} alt={school.name_en} className="h-12 w-12 rounded-lg object-contain" />}
                    <div>
                        <h1 className="text-xl font-bold">{localized(school)}</h1>
                        <p className="text-sm text-muted-foreground">
                            {isAr ? 'استمارة التقديم للعام الدراسي:' : 'Admission Application — Academic Year:'}{' '}
                            <span className="font-semibold text-foreground">{localized(academicYear)}</span>
                        </p>
                    </div>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
                        <Cloud className="h-3.5 w-3.5" />
                        {autoSaveState === 'saving'
                            ? isAr ? 'جاري الحفظ التلقائي...' : 'Saving draft...'
                            : autoSaveState === 'saved'
                              ? isAr ? 'تم الحفظ تلقائياً' : 'Draft auto-saved'
                              : isAr ? 'الحفظ التلقائي مفعّل' : 'Auto-save enabled'}
                    </span>
                    {appNumber && (
                        <Badge variant="secondary" className="gap-1.5 px-3 py-1 font-mono text-sm">
                            {appNumber}
                            <button type="button" onClick={() => navigator.clipboard.writeText(appNumber)} title="Copy">
                                <Copy className="h-3.5 w-3.5" />
                            </button>
                        </Badge>
                    )}
                    <Button type="button" variant="outline" size="sm" onClick={() => saveDraft(false)} disabled={busy}>
                        <Save className="me-1.5 h-4 w-4" />
                        {isAr ? 'حفظ الآن' : 'Save Draft'}
                    </Button>
                </div>
            </div>

            {/* Continue Existing Application Bar (by App #, Student ID, National ID, Phone, or Email) */}
            {!appNumber && (
                <div className="flex flex-wrap items-center gap-2 rounded-lg border bg-muted/30 p-3 text-sm">
                    <span className="font-medium">
                        {isAr ? 'متابعة طلب محفوظ:' : 'Continue an existing application:'}
                    </span>
                    <Input
                        value={resumeQuery}
                        onChange={(e) => setResumeQuery(e.target.value)}
                        onKeyDown={(e) => e.key === 'Enter' && handleResume()}
                        placeholder={isAr ? 'رقم الطلب، الرقم الطلابي، الرقم القومي، الهاتف أو البريد' : 'App #, Student ID, National ID, phone, or email'}
                        className="max-w-sm bg-background"
                    />
                    <Button type="button" size="sm" variant="secondary" onClick={handleResume} disabled={busy}>
                        <Search className="me-1.5 h-4 w-4" />
                        {isAr ? 'متابعة' : 'Continue'}
                    </Button>
                </div>
            )}

            {feedback && (
                <div
                    className={`flex items-center gap-2 rounded-lg border p-3 text-sm ${
                        feedback.type === 'success'
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300'
                            : 'border-destructive/30 bg-destructive/10 text-destructive'
                    }`}
                >
                    {feedback.type === 'success' ? <CheckCircle2 className="h-4 w-4 shrink-0" /> : <AlertCircle className="h-4 w-4 shrink-0" />}
                    <span>{feedback.text}</span>
                </div>
            )}

            {/* Stepper */}
            <div className="flex gap-1.5 overflow-x-auto pb-1">
                {visibleSteps.map((st, idx) => (
                    <button
                        key={st.key}
                        type="button"
                        onClick={() => setStepKey(st.key)}
                        className={`shrink-0 rounded-lg border px-3 py-2 text-xs font-medium transition ${
                            st.key === stepKey
                                ? 'border-primary bg-primary text-primary-foreground'
                                : idx < currentStepIdx
                                  ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300'
                                  : 'bg-card text-muted-foreground hover:bg-muted'
                        }`}
                    >
                        {st.label}
                    </button>
                ))}
            </div>

            {/* Active Step Card */}
            <Card>
                <CardHeader>
                    <CardTitle>{visibleSteps[currentStepIdx]?.label}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    {/* STEP: Student Info */}
                    {stepKey === 'student' && (
                        <div className="space-y-5">
                            <div className="grid gap-4 md:grid-cols-2">
                                {branches.length > 1 && (
                                    <label className="space-y-1 text-sm">
                                        <span className="font-medium">{isAr ? 'الفرع' : 'Branch'} *</span>
                                        <select value={branchId} onChange={(e) => setBranchId(e.target.value)} className="h-9 w-full rounded-md border bg-background px-3">
                                            {branches.map((b) => <option key={b.id} value={b.id}>{localized(b)}</option>)}
                                        </select>
                                    </label>
                                )}
                                {educationalSystems.length > 1 && (
                                    <label className="space-y-1 text-sm">
                                        <span className="font-medium">{isAr ? 'النظام التعليمي' : 'Educational System'} *</span>
                                        <select value={systemId} onChange={(e) => setSystemId(e.target.value)} className="h-9 w-full rounded-md border bg-background px-3">
                                            <option value="">{isAr ? 'اختر النظام التعليمي' : 'Select Educational System'}</option>
                                            {educationalSystems.map((s) => <option key={s.id} value={s.id}>{localized(s)}</option>)}
                                        </select>
                                    </label>
                                )}
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'الصف الدراسي المتقدم إليه' : 'Grade Level'} *</span>
                                    <select value={gradeId} onChange={(e) => setGradeId(e.target.value)} className="h-9 w-full rounded-md border bg-background px-3">
                                        <option value="">{isAr ? 'اختر الصف المتاح للقبول' : 'Select Open Grade'}</option>
                                        {filteredGrades.map((g) => <option key={g.id} value={g.id}>{localized(g)}</option>)}
                                    </select>
                                </label>
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'الاسم الأول للطالب فقط' : 'Student First Name Only'} *</span>
                                    <Input
                                        value={student.first_name}
                                        onChange={(e) => setStudent({ ...student, first_name: e.target.value })}
                                        placeholder={isAr ? 'مثال: عمر' : 'e.g. Omar'}
                                    />
                                </label>
                                {!hasSiblingsInSchool && (
                                    <label className="space-y-1 text-sm">
                                        <span className="font-medium">{isAr ? 'اسم الأب الكامل' : "Father's Full Name"} *</span>
                                        <Input
                                            value={student.father_full_name}
                                            onChange={(e) => setStudent({ ...student, father_full_name: e.target.value })}
                                            placeholder={isAr ? 'مثال: أحمد محمد فاروق' : 'e.g. Ahmed Mohamed Farouk'}
                                        />
                                    </label>
                                )}
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'الرقم القومي للطالب' : 'Student National ID'} *</span>
                                    <Input value={student.national_id} onChange={(e) => setStudent({ ...student, national_id: e.target.value })} />
                                </label>
                                <div className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'تاريخ الميلاد' : 'Date of Birth'} *</span>
                                    <div className="flex items-center gap-2">
                                        <Input type="date" value={student.date_of_birth} onChange={(e) => setStudent({ ...student, date_of_birth: e.target.value })} />
                                        {age && (
                                            <Badge variant="outline" className="shrink-0">
                                                {isAr ? `${age.years} سنة و ${age.months} شهر` : `${age.years} yrs, ${age.months} mos`}
                                            </Badge>
                                        )}
                                    </div>
                                </div>
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">
                                        {isAr ? 'محل الميلاد (كما هو مكتوب بشهادة الميلاد)' : 'Place of Birth (as written on the birth certificate)'} *
                                    </span>
                                    <Input
                                        value={student.place_of_birth}
                                        onChange={(e) => setStudent({ ...student, place_of_birth: e.target.value })}
                                        placeholder={isAr ? 'أدخل محل الميلاد يدوياً' : 'Enter place of birth manually'}
                                    />
                                </label>
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'النوع' : 'Gender'} *</span>
                                    <select value={student.gender} onChange={(e) => setStudent({ ...student, gender: e.target.value })} className="h-9 w-full rounded-md border bg-background px-3">
                                        <option value="male">{isAr ? 'ذكر' : 'Male'}</option>
                                        <option value="female">{isAr ? 'أنثى' : 'Female'}</option>
                                    </select>
                                </label>
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'الجنسية' : 'Nationality'} *</span>
                                    <select value={student.nationality} onChange={(e) => setStudent({ ...student, nationality: e.target.value })} className="h-9 w-full rounded-md border bg-background px-3">
                                        {NATIONALITIES.map((n) => <option key={n} value={n}>{n}</option>)}
                                    </select>
                                </label>
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'الديانة' : 'Religion'} *</span>
                                    <select value={student.religion} onChange={(e) => setStudent({ ...student, religion: e.target.value })} className="h-9 w-full rounded-md border bg-background px-3">
                                        <option value="muslim">{isAr ? 'مسلم' : 'Muslim'}</option>
                                        <option value="christian">{isAr ? 'مسيحي' : 'Christian'}</option>
                                    </select>
                                </label>
                                <label className="space-y-1 text-sm">
                                    <span className="font-medium">{isAr ? 'اللغة الثانية المفضلة' : 'Preferred Second Language'}</span>
                                    <select value={student.second_language} onChange={(e) => setStudent({ ...student, second_language: e.target.value })} className="h-9 w-full rounded-md border bg-background px-3">
                                        {(settings.second_language_options ?? ['French', 'German', 'Spanish']).map((lang) => (
                                            <option key={lang} value={lang}>{lang}</option>
                                        ))}
                                    </select>
                                </label>
                            </div>

                            {/* Two Conditional Yes/No Questions below Preferred Second Language */}
                            <div className="grid gap-4 rounded-xl border bg-muted/20 p-4 md:grid-cols-2">
                                <div className="space-y-2 text-sm">
                                    <div className="font-semibold">
                                        {isAr ? 'هل للطالب أشقاء مقيدون في نفس المدرسة؟' : 'Does the student have siblings in the same school?'}
                                    </div>
                                    <div className="flex gap-3">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={hasSiblingsInSchool ? 'default' : 'outline'}
                                            onClick={() => setHasSiblingsInSchool(true)}
                                        >
                                            {isAr ? 'نعم' : 'Yes'}
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={!hasSiblingsInSchool ? 'default' : 'outline'}
                                            onClick={() => {
                                                setHasSiblingsInSchool(false);
                                                setGuardiansLockedFromSibling(false);
                                                setLinkedSiblingId('');
                                                setLinkedSiblingInfo('');
                                            }}
                                        >
                                            {isAr ? 'لا' : 'No'}
                                        </Button>
                                    </div>
                                </div>

                                <div className="space-y-2 text-sm">
                                    <div className="font-semibold">
                                        {isAr ? 'هل الطالب محوّل من مدرسة أخرى؟' : 'Is the student transferring from another school?'}
                                    </div>
                                    <div className="flex gap-3">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={isTransferring ? 'default' : 'outline'}
                                            onClick={() => setIsTransferring(true)}
                                        >
                                            {isAr ? 'نعم (محوّل)' : 'Yes (Transfer)'}
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={!isTransferring ? 'default' : 'outline'}
                                            onClick={() => setIsTransferring(false)}
                                        >
                                            {isAr ? 'لا (طالب جديد)' : 'No (New Applicant)'}
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* CONDITIONAL STEP: Siblings & Previous School */}
                    {stepKey === 'siblings_prev' && (
                        <div className="space-y-6">
                            {hasSiblingsInSchool && (
                                <div className="space-y-3 rounded-lg border p-4">
                                    <h3 className="font-semibold">
                                        {isAr ? 'بيانات الأشقاء بالمدرسة' : 'Enrolled Sibling Lookup & Details'}
                                    </h3>

                                    {parentChildren.length > 0 && (
                                        <div className="space-y-2 rounded-md bg-muted/40 p-3 text-sm">
                                            <div className="font-medium">{isAr ? 'أبناؤك المسجلون حالياً (اضغط لسحب بيانات ولي الأمر):' : 'Your enrolled children (click to auto-fill guardians):'}</div>
                                            <div className="flex flex-wrap gap-2">
                                                {parentChildren.map((ch) => (
                                                    <Button key={ch.id} type="button" size="sm" variant="outline" onClick={() => handleSiblingLookup(ch.student_number)}>
                                                        {ch.full_name} ({ch.student_number})
                                                    </Button>
                                                ))}
                                            </div>
                                        </div>
                                    )}

                                    <div className="flex flex-wrap items-center gap-2">
                                        <Input
                                            value={siblingLookupQuery}
                                            onChange={(e) => setSiblingLookupQuery(e.target.value)}
                                            placeholder={isAr ? 'أدخل اسم الشقيق أو الرقم الطلابي لربط بيانات ولي الأمر تلقائياً' : 'Enter sibling name or Student ID to auto-pull guardian info'}
                                            className="max-w-md"
                                        />
                                        <Button type="button" variant="secondary" onClick={() => handleSiblingLookup()} disabled={busy}>
                                            <Search className="me-1.5 h-4 w-4" />
                                            {isAr ? 'بحث وسحب بيانات ولي الأمر' : 'Find & Pull Guardian Info'}
                                        </Button>
                                    </div>
                                    {linkedSiblingInfo && (
                                        <Badge variant="secondary" className="gap-1.5">
                                            <Lock className="h-3 w-3" />
                                            {isAr ? `مرتبط بالشقيق: ${linkedSiblingInfo} — بيانات ولي الأمر مقفلة` : `Linked to sibling: ${linkedSiblingInfo} — Guardian info locked`}
                                        </Badge>
                                    )}

                                    <div className="grid gap-4 pt-2 md:grid-cols-2">
                                        <label className="space-y-1 text-sm">
                                            <span>{isAr ? 'اسم الشقيق / الشقيقة (اختياري)' : 'Sibling Name (Optional)'}</span>
                                            <Input value={siblings.sibling_name} onChange={(e) => setSiblings({ ...siblings, has_siblings: true, sibling_name: e.target.value })} />
                                        </label>
                                        <label className="space-y-1 text-sm">
                                            <span>{isAr ? 'الصف الدراسي الحالي للشقيق (اختياري)' : 'Sibling Current Grade (Optional)'}</span>
                                            <Input value={siblings.sibling_grade} onChange={(e) => setSiblings({ ...siblings, has_siblings: true, sibling_grade: e.target.value })} />
                                        </label>
                                    </div>
                                </div>
                            )}

                            {isTransferring && (
                                <div className="space-y-3 rounded-lg border p-4">
                                    <h3 className="font-semibold">
                                        {isAr ? 'بيانات المدرسة السابقة (اختياري)' : 'Previous School Information (Optional)'}
                                    </h3>
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <label className="space-y-1 text-sm">
                                            <span>{isAr ? 'اسم المدرسة السابقة (اختياري)' : 'Previous School Name (Optional)'}</span>
                                            <Input value={previousSchool.school_name} onChange={(e) => setPreviousSchool({ ...previousSchool, school_name: e.target.value })} />
                                        </label>
                                        <label className="space-y-1 text-sm">
                                            <span>{isAr ? 'نوع المدرسة والنظام التعليمي (اختياري)' : 'School Type & System (Optional)'}</span>
                                            <select value={previousSchool.school_type} onChange={(e) => setPreviousSchool({ ...previousSchool, school_type: e.target.value })} className="h-9 w-full rounded-md border bg-background px-3">
                                                <option value="">—</option>
                                                <option value="public">{isAr ? 'حكومي' : 'Public'}</option>
                                                <option value="private_arabic">{isAr ? 'خاص عربي' : 'Private Arabic'}</option>
                                                <option value="languages">{isAr ? 'لغات' : 'Languages'}</option>
                                                <option value="international">{isAr ? 'دولي' : 'International'}</option>
                                            </select>
                                        </label>
                                        <label className="space-y-1 text-sm">
                                            <span>{isAr ? 'آخر صف دراسي نجح فيه الطالب (اختياري)' : 'Last Grade Successfully Completed (Optional)'}</span>
                                            <Input value={previousSchool.last_grade_name} onChange={(e) => setPreviousSchool({ ...previousSchool, last_grade_name: e.target.value })} />
                                        </label>
                                        <label className="space-y-1 text-sm">
                                            <span>{isAr ? 'سنة إتمام الصف (اختياري)' : 'Year Completed (Optional)'}</span>
                                            <Input value={previousSchool.last_academic_year} onChange={(e) => setPreviousSchool({ ...previousSchool, last_academic_year: e.target.value })} placeholder="2025-2026" />
                                        </label>
                                        <label className="space-y-1 text-sm md:col-span-2">
                                            <span>{isAr ? 'سبب التحويل (اختياري)' : 'Reason for Transferring (Optional)'}</span>
                                            <Input value={previousSchool.leaving_reason} onChange={(e) => setPreviousSchool({ ...previousSchool, leaving_reason: e.target.value })} />
                                        </label>
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {/* STEP 2: Guardians */}
                    {stepKey === 'guardians' && (
                        <div className="space-y-5">
                            {guardiansLockedFromSibling && (
                                <div className="flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800 dark:bg-blue-950/30 dark:text-blue-300">
                                    <Lock className="h-4 w-4 shrink-0" />
                                    <span>
                                        {isAr
                                            ? 'تم سحب بيانات أولياء الأمور تلقائياً من ملف الشقيق المقيد بالمدرسة وهي مقفلة ضد التعديل.'
                                            : 'Guardian information has been automatically populated from the enrolled sibling record and is locked.'}
                                    </span>
                                </div>
                            )}

                            {guardians.map((g, idx) => (
                                <div key={idx} className="space-y-4 rounded-lg border p-4">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="font-semibold">
                                            {relLabel(g.relationship_type)}
                                            {g.full_four_part_name ? ` (${g.full_four_part_name})` : ` #${idx + 1}`}
                                        </h3>
                                        <div className="flex items-center gap-3">
                                            {!guardiansLockedFromSibling && (
                                                <label className="flex items-center gap-1.5 text-xs">
                                                    <input
                                                        type="checkbox"
                                                        checked={g.is_deceased}
                                                        onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, is_deceased: e.target.checked } : x)))}
                                                    />
                                                    {isAr ? 'متوفى (يكفي الاسم فقط)' : 'Deceased (Name only)'}
                                                </label>
                                            )}
                                            {!guardiansLockedFromSibling && guardians.length > 1 && (
                                                <Button type="button" size="sm" variant="ghost" onClick={() => setGuardians((prev) => prev.filter((_, i) => i !== idx))}>
                                                    <Trash2 className="h-4 w-4 text-destructive" />
                                                </Button>
                                            )}
                                        </div>
                                    </div>

                                    {/* If deceased: ONLY Name & Relationship */}
                                    {g.is_deceased ? (
                                        <div className="grid gap-3 md:grid-cols-3">
                                            <label className="space-y-1 text-sm md:col-span-2">
                                                <span>{isAr ? 'الاسم الكامل (للملف فقط)' : 'Full Name (for student file)'} *</span>
                                                <Input
                                                    disabled={guardiansLockedFromSibling}
                                                    value={g.full_four_part_name}
                                                    onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, full_four_part_name: e.target.value } : x)))}
                                                />
                                            </label>
                                            <label className="space-y-1 text-sm">
                                                <span>{isAr ? 'صلة القرابة' : 'Relationship'}</span>
                                                <select
                                                    disabled={guardiansLockedFromSibling}
                                                    value={g.relationship_type}
                                                    onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, relationship_type: e.target.value } : x)))}
                                                    className="h-9 w-full rounded-md border bg-background px-3"
                                                >
                                                    {Object.keys(RELATIONSHIP_LABELS).map((k) => <option key={k} value={k}>{relLabel(k)}</option>)}
                                                </select>
                                            </label>
                                        </div>
                                    ) : (
                                        <>
                                            <div className="grid gap-3 md:grid-cols-3">
                                                <label className="space-y-1 text-sm md:col-span-2">
                                                    <span>{isAr ? 'الاسم الرباعي الكامل' : 'Full Four-Part Name'} *</span>
                                                    <Input
                                                        disabled={guardiansLockedFromSibling}
                                                        value={g.full_four_part_name}
                                                        onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, full_four_part_name: e.target.value } : x)))}
                                                    />
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'صلة القرابة' : 'Relationship'} *</span>
                                                    <select
                                                        disabled={guardiansLockedFromSibling}
                                                        value={g.relationship_type}
                                                        onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, relationship_type: e.target.value } : x)))}
                                                        className="h-9 w-full rounded-md border bg-background px-3"
                                                    >
                                                        {Object.keys(RELATIONSHIP_LABELS).map((k) => <option key={k} value={k}>{relLabel(k)}</option>)}
                                                    </select>
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'الرقم القومي' : 'National ID'} *</span>
                                                    <Input disabled={guardiansLockedFromSibling} value={g.national_id} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, national_id: e.target.value } : x)))} />
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'الجنسية' : 'Nationality'} *</span>
                                                    <select disabled={guardiansLockedFromSibling} value={g.nationality} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, nationality: e.target.value } : x)))} className="h-9 w-full rounded-md border bg-background px-3">
                                                        {NATIONALITIES.map((n) => <option key={n} value={n}>{n}</option>)}
                                                    </select>
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'الديانة' : 'Religion'} *</span>
                                                    <select disabled={guardiansLockedFromSibling} value={g.religion} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, religion: e.target.value } : x)))} className="h-9 w-full rounded-md border bg-background px-3">
                                                        <option value="muslim">{isAr ? 'مسلم' : 'Muslim'}</option>
                                                        <option value="christian">{isAr ? 'مسيحي' : 'Christian'}</option>
                                                    </select>
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'الحالة الاجتماعية' : 'Marital Status'} *</span>
                                                    <select disabled={guardiansLockedFromSibling} value={g.marital_status} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, marital_status: e.target.value } : x)))} className="h-9 w-full rounded-md border bg-background px-3">
                                                        {MARITAL_STATUSES.map((m) => <option key={m.value} value={m.value}>{isAr ? m.ar : m.en}</option>)}
                                                    </select>
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'المؤهل الدراسي' : 'Educational Qualification'}</span>
                                                    <Input disabled={guardiansLockedFromSibling} value={g.educational_qualification} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, educational_qualification: e.target.value } : x)))} />
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'المهنة / الوظيفة' : 'Occupation'}</span>
                                                    <Input disabled={guardiansLockedFromSibling} value={g.occupation} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, occupation: e.target.value, job_title: e.target.value } : x)))} />
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'جهة العمل / الشركة (اختياري)' : 'Employer / Company (Optional)'}</span>
                                                    <Input disabled={guardiansLockedFromSibling} value={g.company_name} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, company_name: e.target.value, employer: e.target.value } : x)))} />
                                                </label>
                                                <label className="space-y-1 text-sm md:col-span-2">
                                                    <span>{isAr ? 'عنوان العمل (اختياري)' : 'Work Address (Optional)'}</span>
                                                    <Input disabled={guardiansLockedFromSibling} value={g.company_address} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, company_address: e.target.value } : x)))} />
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'رقم الموبايل الأساسي' : 'Primary Mobile'} *</span>
                                                    <Input disabled={guardiansLockedFromSibling} required value={g.primary_phone} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, primary_phone: e.target.value } : x)))} />
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'رقم الواتساب' : 'WhatsApp Number'} *</span>
                                                    <Input disabled={guardiansLockedFromSibling} required value={g.whatsapp_number} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, whatsapp_number: e.target.value } : x)))} />
                                                </label>
                                                <label className="space-y-1 text-sm">
                                                    <span>{isAr ? 'البريد الإلكتروني' : 'Email'}</span>
                                                    <Input disabled={guardiansLockedFromSibling} type="email" value={g.email} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, email: e.target.value } : x)))} />
                                                </label>
                                            </div>
                                            <div className="flex flex-wrap gap-4 pt-1 text-xs">
                                                <label className="flex items-center gap-1.5">
                                                    <input disabled={guardiansLockedFromSibling} type="checkbox" checked={g.same_address_as_student} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, same_address_as_student: e.target.checked } : x)))} />
                                                    {isAr ? 'نفس عنوان سكن الطالب' : 'Same home address as student'}
                                                </label>
                                                <label className="flex items-center gap-1.5">
                                                    <input disabled={guardiansLockedFromSibling} type="checkbox" checked={g.is_primary_communicator} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, is_primary_communicator: e.target.checked } : x)))} />
                                                    {isAr ? 'المسؤول الأساسي عن التواصل' : 'Primary Communication Contact'}
                                                </label>
                                                <label className="flex items-center gap-1.5">
                                                    <input disabled={guardiansLockedFromSibling} type="checkbox" checked={g.is_financial_responsible} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, is_financial_responsible: e.target.checked } : x)))} />
                                                    {isAr ? 'المسؤول مالياً عن السداد' : 'Financially Responsible'}
                                                </label>
                                            </div>
                                            {!g.same_address_as_student && (
                                                <label className="block space-y-1 text-sm">
                                                    <span>{isAr ? 'عنوان السكن الخاص بولي الأمر' : 'Guardian Home Address'} *</span>
                                                    <Input disabled={guardiansLockedFromSibling} value={g.address} onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === idx ? { ...x, address: e.target.value } : x)))} />
                                                </label>
                                            )}
                                        </>
                                    )}
                                </div>
                            ))}

                            {!guardiansLockedFromSibling && (
                                <Button type="button" variant="outline" onClick={() => setGuardians((prev) => [...prev, emptyGuardian('legal_guardian')])}>
                                    <Plus className="me-1.5 h-4 w-4" />
                                    {isAr ? 'إضافة شخص آخر / ولي أمر إضافي' : 'Add Another Guardian / Person'}
                                </Button>
                            )}
                        </div>
                    )}

                    {/* STEP 3: Contacts, Address & Services (dynamically reflects entered living guardians!) */}
                    {stepKey === 'contacts' && (
                        <div className="space-y-6">
                            <div className="space-y-3">
                                <h3 className="font-semibold">{isAr ? 'بيانات التواصل لأولياء الأمور المسجلين' : 'Guardian Contact Details'}</h3>
                                {livingGuardians.map((g, lIdx) => {
                                    const origIdx = guardians.indexOf(g);
                                    const heading = `${relLabel(g.relationship_type)}${g.full_four_part_name ? ` (${g.full_four_part_name})` : ''}`;
                                    return (
                                        <div key={lIdx} className="grid gap-3 rounded-lg border bg-muted/20 p-3 md:grid-cols-3">
                                            <div className="text-sm font-semibold md:col-span-3">{heading}</div>
                                            <label className="space-y-1 text-xs">
                                                <span>{isAr ? 'الموبايل الأساسي' : 'Primary Mobile'} *</span>
                                                <Input
                                                    disabled={guardiansLockedFromSibling}
                                                    value={g.primary_phone}
                                                    onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === origIdx ? { ...x, primary_phone: e.target.value } : x)))}
                                                />
                                            </label>
                                            <label className="space-y-1 text-xs">
                                                <span>{isAr ? 'الواتساب' : 'WhatsApp'} *</span>
                                                <Input
                                                    disabled={guardiansLockedFromSibling}
                                                    value={g.whatsapp_number}
                                                    onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === origIdx ? { ...x, whatsapp_number: e.target.value } : x)))}
                                                />
                                            </label>
                                            <label className="space-y-1 text-xs">
                                                <span>{isAr ? 'البريد الإلكتروني' : 'Email'}</span>
                                                <Input
                                                    disabled={guardiansLockedFromSibling}
                                                    type="email"
                                                    value={g.email}
                                                    onChange={(e) => setGuardians((prev) => prev.map((x, i) => (i === origIdx ? { ...x, email: e.target.value } : x)))}
                                                />
                                            </label>
                                        </div>
                                    );
                                })}
                                <label className="block max-w-sm space-y-1 text-sm">
                                    <span>{isAr ? 'البريد الإلكتروني للطالب (اختياري)' : "Student's Own Email (Optional)"}</span>
                                    <Input type="email" value={studentEmail} onChange={(e) => setStudentEmail(e.target.value)} />
                                </label>
                            </div>

                            <div className="space-y-3 border-t pt-4">
                                <h3 className="font-semibold">{isAr ? 'عنوان السكن الرئيسي (إلزامي)' : 'Home Residential Address (Mandatory)'} *</h3>
                                <div className="grid gap-3 md:grid-cols-3">
                                    <Input placeholder={isAr ? 'الدولة' : 'Country'} value={address.country} onChange={(e) => setAddress({ ...address, country: e.target.value })} />
                                    <Input placeholder={isAr ? 'المحافظة' : 'Governorate'} value={address.governorate} onChange={(e) => setAddress({ ...address, governorate: e.target.value })} />
                                    <Input placeholder={isAr ? 'المدينة' : 'City'} value={address.city} onChange={(e) => setAddress({ ...address, city: e.target.value })} />
                                    <Input placeholder={isAr ? 'المنطقة / الحي' : 'Area / District'} value={address.area} onChange={(e) => setAddress({ ...address, area: e.target.value })} />
                                    <Input placeholder={isAr ? 'اسم الشارع' : 'Street Name'} value={address.street_name} onChange={(e) => setAddress({ ...address, street_name: e.target.value })} />
                                    <Input placeholder={isAr ? 'رقم المبنى' : 'Building #'} value={address.building_number} onChange={(e) => setAddress({ ...address, building_number: e.target.value })} />
                                    <Input placeholder={isAr ? 'الدور' : 'Floor #'} value={address.floor_number} onChange={(e) => setAddress({ ...address, floor_number: e.target.value })} />
                                    <Input placeholder={isAr ? 'الشقة' : 'Apartment #'} value={address.apartment_number} onChange={(e) => setAddress({ ...address, apartment_number: e.target.value })} />
                                    <Input placeholder={isAr ? 'أقرب معلم' : 'Nearest Landmark'} value={address.nearest_landmark} onChange={(e) => setAddress({ ...address, nearest_landmark: e.target.value })} />
                                    <Input placeholder={isAr ? 'الرمز البريدي (اختياري)' : 'Postal Code (Optional)'} value={address.postal_code} onChange={(e) => setAddress({ ...address, postal_code: e.target.value })} />
                                </div>
                            </div>

                            <div className="space-y-3 border-t pt-4">
                                <h3 className="font-semibold">{isAr ? 'جهة الاتصال للطوارئ' : 'Emergency Contact'}</h3>
                                <select
                                    value={emergencyMode}
                                    onChange={(e) => handleEmergencyModeChange(e.target.value)}
                                    className="h-9 w-full max-w-md rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="other">{isAr ? 'شخص آخر (إدخال يدوي)' : 'Someone Else (Enter Manually)'}</option>
                                    {livingGuardians.map((g, idx) => (
                                        <option key={idx} value={String(idx)}>
                                            {relLabel(g.relationship_type)} ({g.full_four_part_name || `#${idx + 1}`})
                                        </option>
                                    ))}
                                </select>
                                <div className="grid gap-3 md:grid-cols-3">
                                    <Input placeholder={isAr ? 'الاسم' : 'Name'} value={emergencyContact.contact_name} onChange={(e) => setEmergencyContact({ ...emergencyContact, contact_name: e.target.value })} />
                                    <Input placeholder={isAr ? 'صلة القرابة' : 'Relationship'} value={emergencyContact.relationship} onChange={(e) => setEmergencyContact({ ...emergencyContact, relationship: e.target.value })} />
                                    <Input placeholder={isAr ? 'رقم الهاتف' : 'Phone Number'} value={emergencyContact.primary_phone} onChange={(e) => setEmergencyContact({ ...emergencyContact, primary_phone: e.target.value })} />
                                </div>
                            </div>

                            <div className="space-y-3 border-t pt-4">
                                <label className="flex items-center gap-2 text-sm font-medium">
                                    <input type="checkbox" checked={services.wants_bus_service} onChange={(e) => setServices({ ...services, wants_bus_service: e.target.checked })} className="size-4 accent-primary" />
                                    {isAr ? 'هل ترغب في الاشتراك بخدمة الباص المدرسي؟ (اختياري)' : 'Subscribe to School Bus Service? (Optional)'}
                                </label>
                                {services.wants_bus_service && (
                                    <Input
                                        placeholder={isAr ? 'أقرب نقطة تجمع / ركوب للباص' : 'Nearest Bus Pickup Point'}
                                        value={services.bus_pickup_point}
                                        onChange={(e) => setServices({ ...services, bus_pickup_point: e.target.value })}
                                    />
                                )}
                                <label className="block space-y-1 text-sm">
                                    <span>{isAr ? 'كيف تعرفت على المدرسة؟ (اختياري)' : 'How did you hear about the school? (Optional)'}</span>
                                    <select value={services.heard_about_school} onChange={(e) => setServices({ ...services, heard_about_school: e.target.value })} className="h-9 w-full max-w-sm rounded-md border bg-background px-3">
                                        <option value="">—</option>
                                        {(settings.heard_about_options ?? []).map((opt) => <option key={opt} value={opt}>{opt}</option>)}
                                    </select>
                                </label>
                            </div>
                        </div>
                    )}

                    {/* STEP 4: Documents */}
                    {stepKey === 'documents' && (
                        <div className="space-y-4">
                            <p className="text-xs text-muted-foreground">
                                {isAr
                                    ? 'الصيغ المقبولة: PDF, JPG, JPEG, PNG — الحد الأقصى 10 ميجابايت لكل ملف.'
                                    : 'Accepted formats: PDF, JPG, JPEG, PNG — Maximum size: 10 MB per file.'}
                            </p>
                            {applicableDocs.map((doc) => {
                                const sides: Array<'single' | 'front' | 'back'> = doc.separate_front_back ? ['front', 'back'] : ['single'];
                                return (
                                    <div key={doc.code} className="space-y-2 rounded-lg border p-4">
                                        <div>
                                            <div className="font-medium">
                                                {isAr ? doc.name_ar : doc.name_en}{' '}
                                                {doc.is_required ? (
                                                    <Badge variant="destructive" className="ms-1 text-[10px]">{isAr ? 'مطلوب' : 'Required'}</Badge>
                                                ) : (
                                                    <Badge variant="outline" className="ms-1 text-[10px]">{isAr ? 'اختياري' : 'Optional'}</Badge>
                                                )}
                                            </div>
                                            {(doc.notes_en || doc.notes_ar) && (
                                                <p className="text-xs text-muted-foreground">{isAr ? doc.notes_ar : doc.notes_en}</p>
                                            )}
                                        </div>
                                        <div className="grid gap-3 md:grid-cols-2">
                                            {sides.map((side) => {
                                                const uploaded = uploadedDocs.find((u) => u.document_code === doc.code && u.side === side);
                                                return (
                                                    <label key={side} className="flex cursor-pointer items-center justify-between gap-2 rounded-md border border-dashed p-3 text-xs hover:bg-muted/40">
                                                        <span className="flex items-center gap-2">
                                                            <Upload className="h-4 w-4 text-muted-foreground" />
                                                            {uploaded ? (
                                                                <span className="font-medium text-emerald-700 dark:text-emerald-400">✓ {uploaded.original_filename}</span>
                                                            ) : (
                                                                <span>
                                                                    {side === 'front' ? (isAr ? 'رفع الوجه (Front)' : 'Upload Front') : side === 'back' ? (isAr ? 'رفع الظهر (Back)' : 'Upload Back') : isAr ? 'اختيار ملف' : 'Choose file'}
                                                                </span>
                                                            )}
                                                        </span>
                                                        <input type="file" accept=".pdf,.jpg,.jpeg,.png" className="hidden" onChange={(e) => handleFileUpload(doc, side, e.target.files?.[0] ?? null)} />
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}

                    {/* STEP 6: Health & Inclusion (Optional) */}
                    {stepKey === 'health' && (
                        <div className="grid gap-4 md:grid-cols-2">
                            <label className="space-y-1 text-sm">
                                <span>{isAr ? 'فصيلة الدم (اختياري)' : 'Blood Type (Optional)'}</span>
                                <select value={health.blood_type} onChange={(e) => setHealth({ ...health, blood_type: e.target.value })} className="h-9 w-full rounded-md border bg-background px-3">
                                    <option value="">—</option>
                                    {BLOOD_TYPES.map((bt) => <option key={bt} value={bt}>{bt}</option>)}
                                </select>
                            </label>
                            <label className="space-y-1 text-sm md:col-span-2">
                                <span>{isAr ? 'أي أمراض مزمنة أو حساسية (طعام، أدوية، ربو، سكري...) (اختياري)' : 'Chronic Illnesses or Allergies (Optional)'}</span>
                                <textarea rows={3} value={health.allergies_or_chronic} onChange={(e) => setHealth({ ...health, allergies_or_chronic: e.target.value })} className="w-full rounded-md border bg-background p-2.5 text-sm" />
                            </label>
                            <label className="flex items-center gap-2 text-sm md:col-span-2">
                                <input type="checkbox" checked={health.requires_special_support} onChange={(e) => setHealth({ ...health, requires_special_support: e.target.checked })} className="size-4 accent-primary" />
                                <span>
                                    {isAr
                                        ? 'هل يحتاج الطالب إلى دعم تعليمي خاص أو خدمات دمج؟ (اختياري)'
                                        : 'Does the student require special educational support or inclusion services? (Optional)'}
                                </span>
                            </label>
                            {health.requires_special_support && (
                                <label className="space-y-1 text-sm md:col-span-2">
                                    <span>{isAr ? 'ملخص التقرير الطبي ووصف الحالة (اختياري)' : 'Medical Report Summary & Condition Description (Optional)'}</span>
                                    <textarea rows={3} value={health.special_support_summary} onChange={(e) => setHealth({ ...health, special_support_summary: e.target.value })} className="w-full rounded-md border bg-background p-2.5 text-sm" />
                                </label>
                            )}
                        </div>
                    )}

                    {/* STEP 7: Review & Declarations */}
                    {stepKey === 'review' && (
                        <div className="space-y-5">
                            {incompleteWarnings.length > 0 && (
                                <div className="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-950/30 dark:text-amber-300">
                                    <div className="mb-1 font-semibold">{isAr ? 'يرجى استكمال الحقول الإلزامية التالية:' : 'Please complete the following required fields:'}</div>
                                    <ul className="list-disc ps-5">
                                        {incompleteWarnings.map((w) => <li key={w}>{w}</li>)}
                                    </ul>
                                </div>
                            )}

                            <div className="grid gap-3 rounded-lg border bg-muted/20 p-4 text-sm md:grid-cols-2">
                                <div><span className="text-muted-foreground">{isAr ? 'الطالب:' : 'Student:'}</span> <strong>{student.first_name} {student.father_full_name}</strong></div>
                                <div><span className="text-muted-foreground">{isAr ? 'الرقم القومي:' : 'National ID:'}</span> <strong>{student.national_id || '—'}</strong></div>
                                <div><span className="text-muted-foreground">{isAr ? 'عدد أولياء الأمور:' : 'Guardians:'}</span> <strong>{guardians.length}</strong></div>
                                <div><span className="text-muted-foreground">{isAr ? 'المستندات المرفوعة:' : 'Uploaded Documents:'}</span> <strong>{uploadedDocs.length}</strong></div>
                            </div>

                            <div className="space-y-3 rounded-lg border p-4">
                                <h3 className="font-semibold">{isAr ? 'الإقرارات والموافقات الإلزامية' : 'Required Declarations & Consents'}</h3>
                                {([
                                    ['data_collection', isAr ? settings.consent_data_collection_ar : settings.consent_data_collection_en],
                                    ['privacy', isAr ? settings.consent_privacy_ar : settings.consent_privacy_en],
                                    ['school_rules', isAr ? settings.consent_school_rules_ar : settings.consent_school_rules_en],
                                    ['photos', isAr ? settings.consent_photos_ar : settings.consent_photos_en],
                                ] as const).map(([key, text]) => (
                                    <label key={key} className="flex items-start gap-2.5 text-sm">
                                        <input type="checkbox" checked={consents[key]} onChange={(e) => setConsents({ ...consents, [key]: e.target.checked })} className="mt-1 size-4 accent-primary" />
                                        <span>{text}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Footer Navigation */}
            <div className="flex items-center justify-between">
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setStepKey(visibleSteps[Math.max(0, currentStepIdx - 1)].key)}
                    disabled={currentStepIdx === 0}
                >
                    <ChevronLeft className="me-1 h-4 w-4" />
                    {isAr ? 'السابق' : 'Back'}
                </Button>
                <div className="flex items-center gap-2">
                    {currentStepIdx < visibleSteps.length - 1 ? (
                        <Button type="button" onClick={() => setStepKey(visibleSteps[currentStepIdx + 1].key)}>
                            {isAr ? 'التالي' : 'Next'}
                            <ChevronRight className="ms-1 h-4 w-4" />
                        </Button>
                    ) : (
                        <Button
                            type="button"
                            onClick={handleSubmit}
                            disabled={busy || incompleteWarnings.length > 0 || !consents.data_collection || !consents.privacy || !consents.school_rules || !consents.photos}
                        >
                            <FileText className="me-1.5 h-4 w-4" />
                            {isAr ? 'إرسال طلب الالتحاق' : 'Submit Application'}
                        </Button>
                    )}
                </div>
            </div>

            {/* Polished 5-Second Duplicate Application Alert Modal */}
            {duplicateModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md overflow-hidden rounded-2xl border bg-card shadow-2xl">
                        <div className="flex items-center gap-3 border-b bg-amber-50/80 px-5 py-4 dark:bg-amber-950/40">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300">
                                <AlertTriangle className="h-5 w-5" />
                            </div>
                            <div>
                                <h3 className="text-base font-bold text-amber-900 dark:text-amber-200">
                                    {isAr ? 'تنبيه: بيانات طلب مكرر لنفس الطالب' : 'Duplicate Student Application Detected'}
                                </h3>
                                <p className="text-xs text-amber-800/80 dark:text-amber-300/80">
                                    {isAr ? 'تطابق الرقم القومي وتاريخ الميلاد مع طلب مسجل مسبقاً' : 'National ID and Date of Birth match an existing record'}
                                </p>
                            </div>
                        </div>

                        <div className="space-y-4 p-5 text-sm">
                            <p className="text-muted-foreground">
                                {isAr
                                    ? 'يوجد بالفعل طلب التحاق مسجل لهذا الطالب في نفس العام الدراسي. لن يتم إنشاء طلب مكرر — سيتم حفظ وتحديث بياناتك تلقائياً على نفس الطلب بعد انتهاء العد التنازلي.'
                                    : 'An application already exists for this student in the current academic year. No duplicate will be created — your entered data will be saved automatically to the existing application once the countdown finishes.'}
                            </p>

                            <div className="flex items-center justify-between rounded-lg border bg-muted/40 px-4 py-3">
                                <div>
                                    <div className="text-xs text-muted-foreground">{isAr ? 'رقم الطلب الموجود' : 'Existing Application #'}</div>
                                    <div className="font-mono text-base font-bold">{duplicateModal.application_number}</div>
                                </div>
                                <Badge variant="secondary">{duplicateModal.status}</Badge>
                            </div>

                            <div className="space-y-1.5">
                                <div className="flex items-center justify-between text-xs font-medium">
                                    <span>
                                        {isAr
                                            ? `جاري الحفظ التلقائي خلال ${duplicateModal.secondsLeft} ثوانٍ...`
                                            : `Saving automatically in ${duplicateModal.secondsLeft} second${duplicateModal.secondsLeft === 1 ? '' : 's'}...`}
                                    </span>
                                    <span className="font-mono">{duplicateModal.secondsLeft}s</span>
                                </div>
                                <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full bg-amber-500 transition-all duration-1000 ease-linear"
                                        style={{ width: `${((5 - duplicateModal.secondsLeft) / 5) * 100}%` }}
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
