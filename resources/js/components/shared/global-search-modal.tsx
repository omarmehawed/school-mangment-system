import { router, usePage } from '@inertiajs/react';
import { FileText, GraduationCap, Search, Users } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';

type SearchHit = { id: number; label: string; sublabel: string; href: string };
type SearchPayload = { students: SearchHit[]; staff: SearchHit[]; applications: SearchHit[] };

export function GlobalSearchTrigger() {
    const page = usePage<{ auth?: { permissions?: string[]; is_school_administrator?: boolean } }>();
    const { t } = useLocale();
    const canSearch =
        Boolean(page.props.auth?.is_school_administrator) ||
        Boolean(page.props.auth?.permissions?.includes('global_search.use'));

    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [loading, setLoading] = useState(false);
    const [results, setResults] = useState<SearchPayload>({ students: [], staff: [], applications: [] });

    useEffect(() => {
        if (!canSearch) return;
        const onKeyDown = (e: KeyboardEvent) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setOpen((v) => !v);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [canSearch]);

    useEffect(() => {
        if (!open) return;
        const trimmed = query.trim();
        if (trimmed.length < 2) {
            setResults({ students: [], staff: [], applications: [] });
            return;
        }
        const timer = window.setTimeout(async () => {
            setLoading(true);
            try {
                const res = await fetch(`/global-search?q=${encodeURIComponent(trimmed)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (res.ok) {
                    setResults((await res.json()) as SearchPayload);
                }
            } finally {
                setLoading(false);
            }
        }, 250);
        return () => window.clearTimeout(timer);
    }, [query, open]);

    if (!canSearch) return null;

    const goTo = (href: string) => {
        setOpen(false);
        setQuery('');
        router.visit(href);
    };

    const hasAny = results.students.length > 0 || results.staff.length > 0 || results.applications.length > 0;

    return (
        <>
            <Button
                variant="outline"
                size="sm"
                onClick={() => setOpen(true)}
                className="h-8 gap-2 px-2.5 text-xs text-muted-foreground"
            >
                <Search className="size-3.5" />
                <span className="hidden sm:inline">{t('global_search.placeholder')}</span>
                <kbd className="hidden rounded border bg-muted px-1.5 py-0.5 font-mono text-[10px] md:inline">Ctrl+K</kbd>
            </Button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{t('global_search.title')}</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-3">
                        <div className="relative">
                            <Search className="pointer-events-none absolute start-2.5 top-2.5 size-4 text-muted-foreground" />
                            <Input
                                autoFocus
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder={t('global_search.input_placeholder')}
                                className="ps-8"
                            />
                        </div>

                        {loading && <p className="text-xs text-muted-foreground">{t('global_search.searching')}</p>}

                        {!loading && query.trim().length >= 2 && !hasAny && (
                            <p className="py-4 text-center text-sm text-muted-foreground">{t('global_search.no_results')}</p>
                        )}

                        {results.students.length > 0 && (
                            <div>
                                <div className="mb-1 flex items-center gap-1.5 text-xs font-semibold text-muted-foreground">
                                    <GraduationCap className="size-3.5" />
                                    {t('global_search.students')}
                                </div>
                                <div className="divide-y rounded-lg border">
                                    {results.students.map((s) => (
                                        <button
                                            key={s.id}
                                            type="button"
                                            onClick={() => goTo(s.href)}
                                            className="flex w-full items-center justify-between px-3 py-2 text-start text-sm hover:bg-muted/60"
                                        >
                                            <span className="font-medium">{s.label}</span>
                                            <span className="font-mono text-xs text-muted-foreground">{s.sublabel}</span>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}

                        {results.staff.length > 0 && (
                            <div>
                                <div className="mb-1 flex items-center gap-1.5 text-xs font-semibold text-muted-foreground">
                                    <Users className="size-3.5" />
                                    {t('global_search.staff')}
                                </div>
                                <div className="divide-y rounded-lg border">
                                    {results.staff.map((s) => (
                                        <button
                                            key={s.id}
                                            type="button"
                                            onClick={() => goTo(s.href)}
                                            className="flex w-full items-center justify-between px-3 py-2 text-start text-sm hover:bg-muted/60"
                                        >
                                            <span className="font-medium">{s.label}</span>
                                            <span className="font-mono text-xs text-muted-foreground">{s.sublabel}</span>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}

                        {results.applications.length > 0 && (
                            <div>
                                <div className="mb-1 flex items-center gap-1.5 text-xs font-semibold text-muted-foreground">
                                    <FileText className="size-3.5" />
                                    {t('global_search.applications')}
                                </div>
                                <div className="divide-y rounded-lg border">
                                    {results.applications.map((a) => (
                                        <button
                                            key={a.id}
                                            type="button"
                                            onClick={() => goTo(a.href)}
                                            className="flex w-full items-center justify-between px-3 py-2 text-start text-sm hover:bg-muted/60"
                                        >
                                            <span className="font-medium">{a.label}</span>
                                            <span className="font-mono text-xs text-muted-foreground">{a.sublabel}</span>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
