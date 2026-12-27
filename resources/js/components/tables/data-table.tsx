import { router } from '@inertiajs/react';
import {
    flexRender,
    type RowData,
    type RowSelectionState,
    type SortingState,
} from '@tanstack/react-table';
import {
    getCoreRowModel,
    getSortedRowModel,
    useLegacyTable,
    type LegacyColumnDef,
} from '@tanstack/react-table/legacy';
import { ArrowUpDown, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { TableSkeleton } from '@/components/feedback/loading-states';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type DataTableProps<TData extends RowData> = {
    data: TData[];
    columns: LegacyColumnDef<TData, unknown>[];
    loading?: boolean;
    toolbar?: ReactNode;
    bulkActions?: (selectedRows: TData[]) => ReactNode;
    paginationLinks?: PaginationLink[];
    emptyTitle?: string;
    emptyDescription?: string;
};

export function DataTable<TData extends RowData>({
    data,
    columns,
    loading = false,
    toolbar,
    bulkActions,
    paginationLinks,
    emptyTitle,
    emptyDescription,
}: DataTableProps<TData>) {
    const { t } = useLocale();
    const [sorting, setSorting] = useState<SortingState>([]);
    const [columnVisibility, setColumnVisibility] = useState<Record<string, boolean>>({});
    const [rowSelection, setRowSelection] = useState<RowSelectionState>({});

    const table = useLegacyTable({
        data,
        columns,
        state: {
            sorting,
            columnVisibility,
            rowSelection,
        },
        onSortingChange: setSorting,
        onColumnVisibilityChange: setColumnVisibility,
        onRowSelectionChange: setRowSelection,
        getCoreRowModel: getCoreRowModel(),
        getSortedRowModel: getSortedRowModel(),
    });

    const selectedRows = table.getSelectedRowModel().rows.map((r) => r.original);

    if (loading) {
        return <TableSkeleton rows={5} columns={Math.max(columns.length, 4)} />;
    }

    return (
        <div className="space-y-3">
            {/* Toolbar + Column Visibility */}
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-1 flex-wrap items-center gap-2">{toolbar}</div>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button type="button" variant="outline" size="sm">
                            <SlidersHorizontal className="size-4" />
                            <span>{t('common.columns')}</span>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        {table
                            .getAllColumns()
                            .filter((column) => column.getCanHide())
                            .map((column) => (
                                <DropdownMenuCheckboxItem
                                    key={column.id}
                                    checked={column.getIsVisible()}
                                    onCheckedChange={(value) => column.toggleVisibility(Boolean(value))}
                                >
                                    {column.id}
                                </DropdownMenuCheckboxItem>
                            ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            {/* Bulk Actions Bar */}
            {selectedRows.length > 0 && bulkActions && (
                <div className="flex items-center justify-between rounded-md border bg-muted/40 px-3 py-2 text-sm">
                    <span>
                        {selectedRows.length} {t('common.selected')}
                    </span>
                    <div className="flex items-center gap-2">{bulkActions(selectedRows)}</div>
                </div>
            )}

            {/* Table or Empty State */}
            {data.length === 0 ? (
                <EmptyState title={emptyTitle ?? t('common.no_data')} description={emptyDescription} />
            ) : (
                <>
                    {/* Mobile Card View (< md) */}
                    <div className="space-y-3 md:hidden">
                        {table.getRowModel().rows.map((row) => {
                            const visibleCells = row.getVisibleCells();
                            const selectCell = visibleCells.find((c) => c.column.id === 'select');
                            const actionCell = visibleCells.find((c) => c.column.id === 'actions');
                            const dataCells = visibleCells.filter(
                                (c) => c.column.id !== 'select' && c.column.id !== 'actions',
                            );
                            const primaryCell = dataCells[0];
                            const restCells = dataCells.slice(1);

                            return (
                                <div
                                    key={row.id}
                                    className="rounded-xl border bg-white p-3.5 shadow-xs"
                                    data-state={row.getIsSelected() ? 'selected' : undefined}
                                >
                                    <div className="flex items-start justify-between gap-2.5">
                                        <div className="flex min-w-0 flex-1 items-start gap-2.5">
                                            {selectCell && (
                                                <div className="mt-0.5 shrink-0">
                                                    {flexRender(selectCell.column.columnDef.cell, selectCell.getContext())}
                                                </div>
                                            )}
                                            {primaryCell && (
                                                <div className="min-w-0 flex-1 text-sm font-semibold text-foreground">
                                                    {flexRender(primaryCell.column.columnDef.cell, primaryCell.getContext())}
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    {restCells.length > 0 && (
                                        <div className="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 border-t border-border/60 pt-2.5 text-xs">
                                            {restCells.map((cell) => {
                                                const headerDef = cell.column.columnDef.header;
                                                const headerLabel =
                                                    typeof headerDef === 'string' ? headerDef : cell.column.id;
                                                return (
                                                    <div key={cell.id} className="min-w-0">
                                                        <div className="text-[11px] text-muted-foreground">{headerLabel}</div>
                                                        <div className="mt-0.5 break-words font-medium text-foreground">
                                                            {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                                        </div>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    )}

                                    {actionCell && (
                                        <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-border/60 pt-3">
                                            {flexRender(actionCell.column.columnDef.cell, actionCell.getContext())}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    {/* Desktop Table View (>= md) */}
                    <div className="hidden rounded-lg border md:block">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                {table.getHeaderGroups().map((headerGroup) => (
                                    <TableRow key={headerGroup.id}>
                                        {headerGroup.headers.map((header) => (
                                            <TableHead key={header.id}>
                                                {header.isPlaceholder ? null : header.column.getCanSort() ? (
                                                    <button
                                                        type="button"
                                                        onClick={header.column.getToggleSortingHandler()}
                                                        className="inline-flex items-center gap-1 hover:text-foreground"
                                                    >
                                                        {flexRender(header.column.columnDef.header, header.getContext())}
                                                        <ArrowUpDown className="size-3.5" />
                                                    </button>
                                                ) : (
                                                    flexRender(header.column.columnDef.header, header.getContext())
                                                )}
                                            </TableHead>
                                        ))}
                                    </TableRow>
                                ))}
                            </TableHeader>
                            <TableBody>
                                {table.getRowModel().rows.map((row) => (
                                    <TableRow key={row.id} data-state={row.getIsSelected() ? 'selected' : undefined}>
                                        {row.getVisibleCells().map((cell) => (
                                            <TableCell key={cell.id}>
                                                {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                            </TableCell>
                                        ))}
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </>
            )}

            {/* Server-side Pagination */}
            {paginationLinks && paginationLinks.length > 3 && (
                <div className="flex flex-wrap gap-1">
                    {paginationLinks.map((link, idx) => (
                        <Button
                            key={idx}
                            type="button"
                            size="sm"
                            variant={link.active ? 'default' : 'outline'}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}
