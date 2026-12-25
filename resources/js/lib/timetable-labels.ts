const ENTRY_TYPE_LABELS: Record<string, { en: string; ar: string }> = {
    teaching: { en: 'Teaching Lesson', ar: 'حصة دراسية' },
    activity: { en: 'Activity', ar: 'نشاط' },
    study: { en: 'Study Period', ar: 'حصة مذاكرة / مراجعة' },
    approved_free: { en: 'Approved Free Period', ar: 'فترة حرة معتمدة' },
};

const DELIVERY_MODE_LABELS: Record<string, { en: string; ar: string }> = {
    in_person: { en: 'In-Person', ar: 'حضوري' },
    hybrid: { en: 'Hybrid', ar: 'مدمج' },
    online_sync: { en: 'Live Online', ar: 'عن بُعد متزامن' },
    lab: { en: 'Laboratory', ar: 'معمل / عملي' },
    activity: { en: 'Activity', ar: 'نشاط' },
};

const PERIOD_TYPE_LABELS: Record<string, { en: string; ar: string }> = {
    teaching: { en: 'Teaching Period', ar: 'حصة دراسية' },
    break: { en: 'Break', ar: 'فسحة' },
    lunch: { en: 'Lunch Break', ar: 'استراحة غداء' },
    assembly: { en: 'Morning Assembly', ar: 'طابور الصباح' },
    prayer_break: { en: 'Prayer Break', ar: 'استراحة صلاة' },
    activity: { en: 'Activity', ar: 'نشاط' },
    study: { en: 'Study Period', ar: 'حصة مذاكرة' },
    free: { en: 'Free Period', ar: 'فترة حرة' },
    other: { en: 'Other', ar: 'أخرى' },
};

const ASSIGNMENT_ROLE_LABELS: Record<string, { en: string; ar: string }> = {
    primary: { en: 'Primary Teacher', ar: 'معلم أساسي' },
    co_teacher: { en: 'Co-Teacher', ar: 'معلم مشارك' },
    assistant: { en: 'Assistant Teacher', ar: 'معلم مساعد' },
};

const AVAILABILITY_POLICY_LABELS: Record<string, { en: string; ar: string }> = {
    branch_hours_available: { en: 'Available During Branch Hours', ar: 'متاح خلال ساعات عمل الفرع' },
    require_explicit_rules: { en: 'Require Explicit Availability Rules', ar: 'اشتراط قواعد توافر صريحة' },
};

const EXCEPTION_TYPE_LABELS: Record<string, { en: string; ar: string }> = {
    moved: { en: 'Session Moved', ar: 'نقل الحصة' },
    cancelled: { en: 'Session Cancelled', ar: 'إلغاء الحصة' },
    room_changed: { en: 'Classroom Changed', ar: 'تغيير القاعة' },
    time_adjusted: { en: 'Time Adjusted', ar: 'تعديل الوقت' },
};

const CLASSROOM_TYPE_LABELS: Record<string, { en: string; ar: string }> = {
    standard: { en: 'Standard Classroom', ar: 'قاعة دراسية عادية' },
    computer_lab: { en: 'Computer Lab', ar: 'معمل حاسب آلي' },
    science_lab: { en: 'Science Lab', ar: 'معمل علوم' },
    laboratory: { en: 'Laboratory', ar: 'معمل' },
    art_room: { en: 'Art Room', ar: 'قاعة فنون' },
    sports_hall: { en: 'Sports Hall', ar: 'صالة رياضية' },
    auditorium: { en: 'Auditorium', ar: 'مسرح / قاعة محاضرات' },
    other: { en: 'Other', ar: 'أخرى' },
};

function lookup(map: Record<string, { en: string; ar: string }>, value: string, isAr: boolean): string {
    const entry = map[value];
    if (!entry) return value;
    return isAr ? entry.ar : entry.en;
}

export const entryTypeLabel = (value: string, isAr: boolean) => lookup(ENTRY_TYPE_LABELS, value, isAr);
export const deliveryModeLabel = (value: string, isAr: boolean) => lookup(DELIVERY_MODE_LABELS, value, isAr);
export const periodTypeLabel = (value: string, isAr: boolean) => lookup(PERIOD_TYPE_LABELS, value, isAr);
export const assignmentRoleLabel = (value: string, isAr: boolean) => lookup(ASSIGNMENT_ROLE_LABELS, value, isAr);
export const availabilityPolicyLabel = (value: string, isAr: boolean) => lookup(AVAILABILITY_POLICY_LABELS, value, isAr);
export const exceptionTypeLabel = (value: string, isAr: boolean) => lookup(EXCEPTION_TYPE_LABELS, value, isAr);
export const classroomTypeLabel = (value: string, isAr: boolean) => lookup(CLASSROOM_TYPE_LABELS, value, isAr);
