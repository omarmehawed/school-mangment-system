import { useCallback, useState } from 'react';

export type ResourceDialogState<T> =
    | { mode: 'closed'; item: null }
    | { mode: 'create'; item: null }
    | { mode: 'edit'; item: T };

/**
 * Lightweight state hook for standard Create / Edit resource modals.
 */
export function useResourceDialog<T = unknown>() {
    const [state, setState] = useState<ResourceDialogState<T>>({ mode: 'closed', item: null });

    const openCreate = useCallback(() => {
        setState({ mode: 'create', item: null });
    }, []);

    const openEdit = useCallback((item: T) => {
        setState({ mode: 'edit', item });
    }, []);

    const close = useCallback(() => {
        setState({ mode: 'closed', item: null });
    }, []);

    return {
        state,
        isOpen: state.mode !== 'closed',
        isCreate: state.mode === 'create',
        isEdit: state.mode === 'edit',
        editingItem: state.mode === 'edit' ? state.item : null,
        openCreate,
        openEdit,
        close,
        setOpen: (open: boolean) => {
            if (!open) {
                close();
            }
        },
    };
}
