import { Head, useForm } from '@inertiajs/react';
import { Megaphone, Send, Users } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string; grade_level_id?: number };

type AnnouncementRow = {
    id: number;
    title_en: string;
    title_ar: string;
    body_en: string;
    body_ar: string;
    priority: string;
    target_scope: string;
    recipients_count: number;
    published_at: string | null;
    publisher?: { id: number; name: string } | null;
};

type Props = {
    announcements: AnnouncementRow[];
    options: {
        branches: Option[];
        grades: Option[];
        classes: Option[];
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function AdminAnnouncementsPage({ announcements, options }: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    const form = useForm({
        title_en: '',
        title_ar: '',
        body_en: '',
        body_ar: '',
        priority: 'normal' as 'normal' | 'important' | 'urgent',
        target_scope: 'everyone' as 'everyone' | 'branch' | 'grade_class' | 'parents' | 'students' | 'staff',
        target_branch_id: '',
        target_grade_level_id: '',
        target_school_class_id: '',
    });

    const filteredClasses = options.classes.filter(
        (c) => !form.data.target_grade_level_id || String(c.grade_level_id) === form.data.target_grade_level_id,
    );

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'الإعلانات والتنبيهات' : 'Announcements & Broadcasts'} />

            <PageHeader
                title={isAr ? 'الإعلانات والتنبيهات' : 'Announcements & Broadcasts'}
                description={
                    isAr
                        ? 'إرسال إعلانات داخلية فورية لأولياء الأمور والطلاب والمعلمين عبر مركز الإشعارات.'
                        : 'Publish targeted in-app announcements to parents, students, teachers, or specific grades.'
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Megaphone className="size-4 text-primary" />
                        {isAr ? 'إنشاء إعلان جديد' : 'Compose New Broadcast'}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <form
                        className="space-y-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/admin/announcements', {
                                preserveScroll: true,
                                onSuccess: () => form.reset(),
                            });
                        }}
                    >
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label className="text-xs">{isAr ? 'العنوان (عربي)' : 'Title (Arabic)'}</Label>
                                <Input
                                    value={form.data.title_ar}
                                    onChange={(e) => form.setData('title_ar', e.target.value)}
                                    placeholder={isAr ? 'عنوان الإعلان...' : 'Arabic title...'}
                                />
                            </div>
                            <div>
                                <Label className="text-xs">{isAr ? 'العنوان (إنجليزي)' : 'Title (English)'}</Label>
                                <Input
                                    value={form.data.title_en}
                                    onChange={(e) => form.setData('title_en', e.target.value)}
                                    placeholder={isAr ? 'English title...' : 'Announcement title...'}
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label className="text-xs">{isAr ? 'نص الإعلان (عربي)' : 'Message (Arabic)'}</Label>
                                <Textarea
                                    rows={3}
                                    value={form.data.body_ar}
                                    onChange={(e) => form.setData('body_ar', e.target.value)}
                                />
                            </div>
                            <div>
                                <Label className="text-xs">{isAr ? 'نص الإعلان (إنجليزي)' : 'Message (English)'}</Label>
                                <Textarea
                                    rows={3}
                                    value={form.data.body_en}
                                    onChange={(e) => form.setData('body_en', e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-3">
                            <div>
                                <Label className="text-xs">{isAr ? 'الأولوية' : 'Priority'}</Label>
                                <select
                                    className={SELECT_CLASS}
                                    value={form.data.priority}
                                    onChange={(e) => form.setData('priority', e.target.value as 'normal' | 'important' | 'urgent')}
                                >
                                    <option value="normal">{isAr ? 'عادي' : 'Normal'}</option>
                                    <option value="important">{isAr ? 'مهم' : 'Important'}</option>
                                    <option value="urgent">{isAr ? 'عاجل' : 'Urgent'}</option>
                                </select>
                            </div>
                            <div>
                                <Label className="text-xs">{isAr ? 'الفئة المستهدفة' : 'Target Audience'}</Label>
                                <select
                                    className={SELECT_CLASS}
                                    value={form.data.target_scope}
                                    onChange={(e) =>
                                        form.setData(
                                            'target_scope',
                                            e.target.value as 'everyone' | 'branch' | 'grade_class' | 'parents' | 'students' | 'staff',
                                        )
                                    }
                                >
                                    <option value="everyone">{isAr ? 'الجميع' : 'Everyone'}</option>
                                    <option value="parents">{isAr ? 'جميع أولياء الأمور' : 'All Parents'}</option>
                                    <option value="students">{isAr ? 'جميع الطلاب' : 'All Students'}</option>
                                    <option value="staff">{isAr ? 'المعلمون والموظفون' : 'All Teachers & Staff'}</option>
                                    <option value="branch">{isAr ? 'فرع محدد' : 'Specific Branch'}</option>
                                    <option value="grade_class">{isAr ? 'صف / فصل محدد' : 'Specific Grade / Class'}</option>
                                </select>
                            </div>

                            {form.data.target_scope === 'branch' && (
                                <div>
                                    <Label className="text-xs">{isAr ? 'الفرع' : 'Branch'}</Label>
                                    <select
                                        className={SELECT_CLASS}
                                        value={form.data.target_branch_id}
                                        onChange={(e) => form.setData('target_branch_id', e.target.value)}
                                    >
                                        <option value="">{isAr ? 'اختر الفرع...' : 'Select branch...'}</option>
                                        {options.branches.map((b) => (
                                            <option key={b.id} value={b.id}>
                                                {isAr ? b.name_ar : b.name_en}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {form.data.target_scope === 'grade_class' && (
                                <div className="grid grid-cols-2 gap-2">
                                    <div>
                                        <Label className="text-xs">{isAr ? 'الصف' : 'Grade'}</Label>
                                        <select
                                            className={SELECT_CLASS}
                                            value={form.data.target_grade_level_id}
                                            onChange={(e) => form.setData('target_grade_level_id', e.target.value)}
                                        >
                                            <option value="">{isAr ? 'اختر الصف' : 'Grade'}</option>
                                            {options.grades.map((g) => (
                                                <option key={g.id} value={g.id}>
                                                    {isAr ? g.name_ar : g.name_en}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <Label className="text-xs">{isAr ? 'الفصل' : 'Class'}</Label>
                                        <select
                                            className={SELECT_CLASS}
                                            value={form.data.target_school_class_id}
                                            onChange={(e) => form.setData('target_school_class_id', e.target.value)}
                                        >
                                            <option value="">{isAr ? 'الكل' : 'All'}</option>
                                            {filteredClasses.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    {isAr ? c.name_ar : c.name_en}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing} data-test="publish-announcement-btn">
                                <Send className="me-1.5 size-4" />
                                {isAr ? 'نشر الإعلان الآن' : 'Publish Announcement'}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            {/* Sent Announcements Log */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{isAr ? 'سجل الإعلانات المرسلة' : 'Sent Announcements Log'}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {announcements.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {isAr ? 'لم يتم إرسال أي إعلانات بعد.' : 'No announcements published yet.'}
                        </p>
                    ) : (
                        announcements.map((a) => (
                            <div key={a.id} className="rounded-xl border p-3.5 text-sm">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <span className="font-semibold">{isAr ? a.title_ar : a.title_en}</span>
                                        <Badge variant={a.priority === 'urgent' ? 'destructive' : 'secondary'}>
                                            {a.priority}
                                        </Badge>
                                        <Badge variant="outline">{a.target_scope}</Badge>
                                    </div>
                                    <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                        <Users className="size-3.5" />
                                        {a.recipients_count} {isAr ? 'مستلم' : 'recipients'}
                                    </span>
                                </div>
                                <p className="mt-1.5 text-xs text-muted-foreground">{isAr ? a.body_ar : a.body_en}</p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    {a.publisher?.name ? `${a.publisher.name} · ` : ''}
                                    {a.published_at ? formatDateTime(a.published_at) : ''}
                                </p>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
