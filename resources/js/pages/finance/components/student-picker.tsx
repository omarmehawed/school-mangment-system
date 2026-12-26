import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Input } from '@/components/ui/input';
import type { StudentLookup } from '../types';
import { studentOptionLabel } from '../types';

type Props = {
    students: StudentLookup[];
    value: string;
    onChange: (studentId: string) => void;
    isAr: boolean;
    placeholder?: string;
    required?: boolean;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function StudentPicker({ students, value, onChange, isAr, placeholder, required }: Props) {
    const [query, setQuery] = useState('');

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return students;
        return students.filter((s) => studentOptionLabel(s, isAr).toLowerCase().includes(q));
    }, [students, query, isAr]);

    return (
        <div className="space-y-1.5">
            <div className="relative">
                <Search className="pointer-events-none absolute top-2.5 start-2.5 size-3.5 text-muted-foreground" />
                <Input
                    type="text"
                    className="h-8 ps-8 text-xs"
                    placeholder={placeholder ?? (isAr ? 'ابحث باسم الطالب أو الرقم أو الصف...' : 'Search by student name, code, or grade...')}
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                />
            </div>
            <select
                className={SELECT_CLASS}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                required={required}
            >
                <option value="">{isAr ? 'اختر طالباً...' : 'Select a student...'}</option>
                {filtered.map((s) => (
                    <option key={s.id} value={s.id}>
                        {studentOptionLabel(s, isAr)}
                    </option>
                ))}
            </select>
        </div>
    );
}
