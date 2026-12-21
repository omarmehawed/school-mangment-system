import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type FormDialogSize = 'sm' | 'md' | 'lg' | 'xl';

const SIZE_CLASSES: Record<FormDialogSize, string> = {
    sm: 'sm:max-w-md',
    md: 'sm:max-w-lg',
    lg: 'sm:max-w-2xl',
    xl: 'sm:max-w-3xl',
};

type FormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    size?: FormDialogSize;
    submitLabel?: string;
    cancelLabel?: string;
    processing?: boolean;
    isDirty?: boolean;
    onSubmit: (e: FormEvent) => void;
    onReset?: () => void;
    children: ReactNode;
};

/**
 * Standard modal dialog for Create and Edit forms across the application.
 * - Scrollable body with sticky header and sticky footer
 * - Blocks closing on outside click or Escape while submitting
 * - Prompts confirmation when closing with unsaved changes (translated EN/AR)
 * - Uses logical RTL/LTR spacing and responsive near-fullscreen layout on mobile
 */
export function FormDialog({
    open,
    onOpenChange,
    title,
    description,
    size = 'md',
    submitLabel,
    cancelLabel,
    processing = false,
    isDirty = false,
    onSubmit,
    onReset,
    children,
}: FormDialogProps) {
    const { t } = useLocale();
    const [confirmDiscardOpen, setConfirmDiscardOpen] = useState(false);

    const requestClose = () => {
        if (processing) {
            return;
        }
        if (isDirty) {
            setConfirmDiscardOpen(true);
            return;
        }
        onReset?.();
        onOpenChange(false);
    };

    const confirmDiscard = () => {
        setConfirmDiscardOpen(false);
        onReset?.();
        onOpenChange(false);
    };

    return (
        <>
            <Dialog
                open={open}
                onOpenChange={(next) => {
                    if (!next) {
                        requestClose();
                    } else {
                        onOpenChange(true);
                    }
                }}
            >
                <DialogContent
                    className={cn(
                        'flex max-h-[90vh] w-[calc(100vw-1.5rem)] flex-col gap-0 overflow-hidden p-0',
                        SIZE_CLASSES[size],
                    )}
                    onPointerDownOutside={(e) => {
                        if (processing || isDirty) {
                            e.preventDefault();
                            if (!processing && isDirty) {
                                setConfirmDiscardOpen(true);
                            }
                        }
                    }}
                    onEscapeKeyDown={(e) => {
                        if (processing || isDirty) {
                            e.preventDefault();
                            if (!processing && isDirty) {
                                setConfirmDiscardOpen(true);
                            }
                        }
                    }}
                >
                    <DialogHeader className="shrink-0 border-b px-6 py-4 text-start">
                        <DialogTitle>{title}</DialogTitle>
                        {description && <DialogDescription>{description}</DialogDescription>}
                    </DialogHeader>

                    <form onSubmit={onSubmit} className="flex min-h-0 flex-1 flex-col">
                        <div className="flex-1 space-y-4 overflow-y-auto px-6 py-4">{children}</div>

                        <DialogFooter className="shrink-0 gap-2 border-t bg-muted/20 px-6 py-3 sm:justify-end">
                            <Button type="button" variant="outline" disabled={processing} onClick={requestClose}>
                                {cancelLabel ?? t('actions.cancel')}
                            </Button>
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                {submitLabel ?? t('actions.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmDiscardOpen}
                onOpenChange={setConfirmDiscardOpen}
                title={t('common.unsaved_changes_title')}
                description={t('common.unsaved_changes_desc')}
                confirmLabel={t('actions.discard')}
                cancelLabel={t('actions.keep_editing')}
                destructive
                onConfirm={confirmDiscard}
            />
        </>
    );
}
