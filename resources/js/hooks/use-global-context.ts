import { usePage } from '@inertiajs/react';

export type GlobalBranchOption = {
    id: number;
    name_en: string;
    name_ar: string;
    code?: string;
};

export type GlobalAcademicYearOption = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    status: string;
    is_current: boolean;
};

export type GlobalContextProps = {
    activeAcademicYear?: GlobalAcademicYearOption | null;
    academicYears?: GlobalAcademicYearOption[];
    branchContext?: {
        selected_branch_id: number | null;
        selected_branch: GlobalBranchOption | null;
        branches: GlobalBranchOption[];
        is_all_branches: boolean;
        can_switch: boolean;
    };
};

/**
 * Single source of truth for the active Top-Bar Branch & Academic Year inside pages and creation modals.
 */
export function useGlobalContext() {
    const { props } = usePage<GlobalContextProps>();
    const branchCtx = props.branchContext;
    const activeBranchId = branchCtx?.selected_branch_id ?? null;
    const activeAcademicYearId = props.activeAcademicYear?.id ?? null;

    return {
        activeBranchId,
        activeBranch: branchCtx?.selected_branch ?? null,
        isAllBranches: activeBranchId === null,
        branches: branchCtx?.branches ?? [],
        canSwitchBranch: Boolean(branchCtx?.can_switch),
        activeAcademicYear: props.activeAcademicYear ?? null,
        activeAcademicYearId,
        academicYears: props.academicYears ?? [],
    };
}
