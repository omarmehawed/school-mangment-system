import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';

export type PermissionOptionItem = {
    id: number;
    name: string;
    module: string;
    display_name_en: string | null;
    display_name_ar: string | null;
};

type Props = {
    permissions: PermissionOptionItem[];
    inheritedPermissions: string[];
    directPermissions: string[];
    onChange: (nextDirect: string[]) => void;
};

/**
 * Grouped module-level permission picker distinguishing Inherited Role Permissions
 * from Direct / External Extra Permissions.
 */
export function DirectPermissionsPicker({
    permissions,
    inheritedPermissions,
    directPermissions,
    onChange,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const [search, setSearch] = useState('');

    const inheritedSet = useMemo(() => new Set(inheritedPermissions), [inheritedPermissions]);
    const directSet = useMemo(() => new Set(directPermissions), [directPermissions]);

    const grouped = useMemo(() => {
        const q = search.trim().toLowerCase();
        const map = new Map<string, PermissionOptionItem[]>();
        for (const p of permissions) {
            if (q) {
                const hay = `${p.name} ${p.module} ${p.display_name_en ?? ''} ${p.display_name_ar ?? ''}`.toLowerCase();
                if (!hay.includes(q)) continue;
            }
            const list = map.get(p.module) ?? [];
            list.push(p);
            map.set(p.module, list);
        }
        return Array.from(map.entries());
    }, [permissions, search]);

    const toggleOne = (name: string) => {
        if (directSet.has(name)) {
            onChange(directPermissions.filter((x) => x !== name));
        } else {
            onChange([...directPermissions, name]);
        }
    };

    const toggleModule = (items: PermissionOptionItem[]) => {
        const selectable = items.filter((p) => !inheritedSet.has(p.name)).map((p) => p.name);
        const allChecked = selectable.length > 0 && selectable.every((n) => directSet.has(n));
        if (allChecked) {
            onChange(directPermissions.filter((n) => !selectable.includes(n)));
        } else {
            onChange(Array.from(new Set([...directPermissions, ...selectable])));
        }
    };

    return (
        <div className="space-y-3">
            <div className="relative">
                <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                <Input
                    className="ps-9"
                    placeholder={isAr ? 'ابحث في الصلاحيات...' : 'Search permissions...'}
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                />
            </div>

            <div className="max-h-96 space-y-3 overflow-y-auto rounded-lg border p-3">
                {grouped.map(([moduleName, items]) => (
                    <div key={moduleName} className="space-y-2 rounded-md border bg-slate-50/50 p-3">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-bold uppercase tracking-wide text-slate-700">{moduleName}</span>
                            <Button type="button" size="sm" variant="ghost" className="h-6 text-[11px]" onClick={() => toggleModule(items)}>
                                {isAr ? 'تحديد / إلغاء الكل' : 'Toggle All'}
                            </Button>
                        </div>
                        <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                            {items.map((perm) => {
                                const isInherited = inheritedSet.has(perm.name);
                                const isDirect = directSet.has(perm.name);
                                const label = (isAr ? perm.display_name_ar : perm.display_name_en) || perm.name;

                                return (
                                    <label
                                        key={perm.id}
                                        className={`flex cursor-pointer items-center justify-between gap-2 rounded border px-2.5 py-1.5 text-xs ${
                                            isInherited
                                                ? 'border-slate-200 bg-slate-100/80'
                                                : isDirect
                                                  ? 'border-primary/40 bg-primary/5'
                                                  : 'border-transparent bg-white'
                                        }`}
                                    >
                                        <div className="flex items-center gap-2 min-w-0">
                                            <input
                                                type="checkbox"
                                                checked={isInherited || isDirect}
                                                disabled={isInherited}
                                                onChange={() => toggleOne(perm.name)}
                                            />
                                            <span className="truncate">{label}</span>
                                        </div>
                                        {isInherited ? (
                                            <Badge variant="secondary" className="shrink-0 px-1.5 py-0 text-[10px]">
                                                {isAr ? 'من الدور' : 'Role'}
                                            </Badge>
                                        ) : isDirect ? (
                                            <Badge className="shrink-0 bg-primary px-1.5 py-0 text-[10px] text-white">
                                                {isAr ? 'صلاحية إضافية' : 'Direct'}
                                            </Badge>
                                        ) : null}
                                    </label>
                                );
                            })}
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
