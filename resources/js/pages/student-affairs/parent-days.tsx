import { Head, router, useForm } from '@inertiajs/react';
import { Calendar, CheckCircle2, Clock, Mail, Plus, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string };

type Props = {
    parentDays: { data: any[] };
    stats: { total_days: number; published_days: number; booked_slots: number; attended_slots: number };
    academicYears: Option[];
    branches: Option[];
    students: Array<{ id: number; student_number: string | null; first_name?: string | null; father_full_name?: string | null }>;
    guardians: Array<{ id: number; first_name?: string | null; last_name?: string | null; full_four_part_name?: string | null }>;
};

export default function ParentDaysPage({ parentDays, stats, academicYears, branches, students, guardians }: Props) {
    const { locale, localized, formatDate, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const [showCreate, setShowCreate] = useState(false);
    const [bookingSlotId, setBookingSlotId] = useState<number | null>(null);
    const [bookStudentId, setBookStudentId] = useState(String(students[0]?.id ?? ''));
    const [bookGuardianId, setBookGuardianId] = useState(String(guardians[0]?.id ?? ''));

    const form = useForm({
        academic_year_id: String(academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        title_en: 'Monthly Parent Day',
        title_ar: 'يوم أولياء الأمور الشهري',
        event_date: new Date().toISOString().slice(0, 10),
        start_time: '09:00',
        end_time: '12:00',
        slot_duration_minutes: 15,
        location: 'Main Campus Classrooms',
        description: '',
    });

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: isAr ? 'يوم أولياء الأمور (Parent Day)' : 'Parent Day & Slot Booking', href: '/student-affairs/parent-days' },
    ]);

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/parent-days', { onSuccess: () => setShowCreate(false) });
    };

    const submitBooking = (slotId: number) => {
        router.post(
            `/student-affairs/parent-day-slots/${slotId}/book`,
            { student_id: Number(bookStudentId), guardian_id: bookGuardianId ? Number(bookGuardianId) : null },
            { onSuccess: () => setBookingSlotId(null) },
        );
    };

    return (
        <>
            <Head title={isAr ? 'يوم أولياء الأمور' : 'Parent Day & Slot Booking'} />
            <PageHeader
                title={isAr ? 'يوم أولياء الأمور (Parent Day)' : 'Parent Day — Notifications & Teacher Slot Booking'}
                description={isAr ? 'تحديد مواعيد يوم أولياء الأمور، إرسال إشعارات البريد الإلكتروني، وحجز المواعيد مع المعلمين.' : 'Schedule Parent Days, notify guardians by email, and manage teacher appointment slot bookings.'}
                actions={
                    <Button size="sm" onClick={() => setShowCreate((v) => !v)}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {isAr ? 'إضافة يوم أولياء أمور' : 'Schedule Parent Day'}
                    </Button>
                }
            />

            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={isAr ? 'إجمالي الأيام' : 'Scheduled Parent Days'} value={formatNumber(stats.total_days)} icon={Calendar} />
                <StatCard label={isAr ? 'تم نشرها وإشعار أولياء الأمور' : 'Published & Notified'} value={formatNumber(stats.published_days)} icon={Mail} />
                <StatCard label={isAr ? 'مواعيد محجوزة' : 'Booked Teacher Slots'} value={formatNumber(stats.booked_slots)} icon={Clock} />
                <StatCard label={isAr ? 'تم الحضور' : 'Attended Meetings'} value={formatNumber(stats.attended_slots)} icon={CheckCircle2} />
            </div>

            {showCreate && (
                <Card className="mb-5 border-primary/40">
                    <CardHeader><CardTitle>{isAr ? 'جدولة يوم أولياء أمور جديد' : 'Schedule New Parent Day'}</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={submitCreate} className="grid gap-3 md:grid-cols-3">
                            <Input value={form.data.title_en} onChange={(e) => form.setData('title_en', e.target.value)} placeholder="Title (EN)" required />
                            <Input dir="rtl" value={form.data.title_ar} onChange={(e) => form.setData('title_ar', e.target.value)} placeholder="العنوان (AR)" required />
                            <Input type="date" value={form.data.event_date} onChange={(e) => form.setData('event_date', e.target.value)} required />
                            <Input type="time" value={form.data.start_time} onChange={(e) => form.setData('start_time', e.target.value)} required />
                            <Input type="time" value={form.data.end_time} onChange={(e) => form.setData('end_time', e.target.value)} required />
                            <Input type="number" min={10} max={60} value={form.data.slot_duration_minutes} onChange={(e) => form.setData('slot_duration_minutes', Number(e.target.value))} placeholder="Minutes per slot" />
                            <Input value={form.data.location} onChange={(e) => form.setData('location', e.target.value)} placeholder="Location" className="md:col-span-2" />
                            <Button type="submit" disabled={form.processing}>{isAr ? 'إنشاء وتوليد المواعيد' : 'Create & Generate Slots'}</Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-4">
                {parentDays.data.map((day) => (
                    <Card key={day.id}>
                        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <span>{localized(day, 'title')}</span>
                                    <StatusBadge status={day.status} />
                                </CardTitle>
                                <p className="text-xs text-muted-foreground">
                                    {formatDate(day.event_date)} • {String(day.start_time).slice(0, 5)}–{String(day.end_time).slice(0, 5)} • {day.location || '—'}
                                </p>
                            </div>
                            {day.status === 'draft' && (
                                <Button size="sm" onClick={() => router.post(`/student-affairs/parent-days/${day.id}/publish`)}>
                                    <Mail className="me-1.5 h-4 w-4" />
                                    {isAr ? 'نشر وإرسال إشعارات البريد الإلكتروني' : 'Publish & Email Parents'}
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            {(day.slots ?? []).slice(0, 12).map((slot: any) => {
                                const sp = slot.teacher_profile?.staff_profile;
                                const teacherName = sp ? `${sp.first_name ?? sp.first_name_en ?? ''} ${sp.last_name ?? sp.last_name_en ?? ''}`.trim() : 'Teacher';
                                return (
                                    <div key={slot.id} className="rounded-lg border p-3 text-xs">
                                        <div className="flex items-center justify-between font-semibold">
                                            <span>{teacherName}</span>
                                            <Badge variant={slot.status === 'available' ? 'outline' : 'secondary'}>{slot.status}</Badge>
                                        </div>
                                        <div className="mt-0.5 text-muted-foreground">
                                            {String(slot.start_time).slice(0, 5)} – {String(slot.end_time).slice(0, 5)}
                                        </div>
                                        {slot.student && (
                                            <div className="mt-1 flex items-center gap-1 font-medium text-primary">
                                                <Users className="h-3 w-3" />
                                                {slot.student.first_name} ({slot.student.student_number})
                                            </div>
                                        )}
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            {slot.status === 'available' && (
                                                <Button size="sm" variant="outline" className="h-7 text-xs" onClick={() => setBookingSlotId(slot.id)}>
                                                    {isAr ? 'حجز الموعد' : 'Book Slot'}
                                                </Button>
                                            )}
                                            {slot.status === 'booked' && (
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    className="h-7 text-xs"
                                                    onClick={() => router.patch(`/student-affairs/parent-day-slots/${slot.id}/status`, { status: 'attended' })}
                                                >
                                                    {isAr ? 'تأكيد الحضور' : 'Mark Attended'}
                                                </Button>
                                            )}
                                        </div>
                                        {bookingSlotId === slot.id && (
                                            <div className="mt-2 space-y-1.5 border-t pt-2">
                                                <select value={bookStudentId} onChange={(e) => setBookStudentId(e.target.value)} className="h-8 w-full rounded border bg-background px-2">
                                                    {students.map((st) => <option key={st.id} value={st.id}>{st.first_name} ({st.student_number})</option>)}
                                                </select>
                                                <select value={bookGuardianId} onChange={(e) => setBookGuardianId(e.target.value)} className="h-8 w-full rounded border bg-background px-2">
                                                    {guardians.map((g) => <option key={g.id} value={g.id}>{g.full_four_part_name || `${g.first_name ?? ''} ${g.last_name ?? ''}`}</option>)}
                                                </select>
                                                <Button size="sm" className="h-7 w-full text-xs" onClick={() => submitBooking(slot.id)}>
                                                    {isAr ? 'تأكيد الحجز' : 'Confirm Booking'}
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}
