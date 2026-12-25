export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type FinanceFilters = {
    tab?: string;
    search?: string;
    branch_id?: number | string | null;
    academic_year_id?: number | string | null;
    status?: string;
    report_type?: string;
    page?: number | string;
};

export type FinanceMetrics = {
    collected_cash: string;
    outstanding_receivables: string;
    overdue_receivables: string;
    total_discounts: string;
    total_refunds: string;
    pending_verifications_count: number;
    open_cash_drawers_count: number;
    under_review_payments_count: number;
};

export type BranchLookup = {
    id: number;
    name_en: string;
    name_ar: string;
};

export type AcademicYearLookup = {
    id: number;
    name_en: string;
    name_ar: string;
    is_current?: boolean;
};

export type StudentLookup = {
    id: number;
    first_name_en: string;
    last_name_en: string;
    first_name_ar: string;
    last_name_ar: string;
    student_number?: string | null;
};

export type BillableCategoryRow = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    category_type?: string | null;
    sort_order: number;
    is_active: boolean;
};

export type BillableItemRow = {
    id: number;
    billable_category_id: number;
    code: string;
    name_en: string;
    name_ar: string;
    description_en?: string | null;
    description_ar?: string | null;
    billing_frequency?: string | null;
    source_module?: string | null;
    is_mandatory: boolean;
    allow_installments: boolean;
    allow_discounts: boolean;
    is_active: boolean;
    category?: BillableCategoryRow | null;
};

export type PriceListItemRow = {
    id: number;
    price_list_id: number;
    billable_item_id: number;
    price: string;
    effective_from?: string | null;
    effective_to?: string | null;
    billable_item?: BillableItemRow | null;
};

export type PriceListRow = {
    id: number;
    academic_year_id: number;
    branch_id?: number | null;
    code: string;
    name_en: string;
    name_ar: string;
    status: string;
    effective_from: string;
    effective_to?: string | null;
    currency_code: string;
    academic_year?: AcademicYearLookup | null;
    branch?: BranchLookup | null;
    items?: PriceListItemRow[];
};

export type ChargeRow = {
    id: number;
    charge_number: string;
    student_id: number;
    student_financial_account_id?: number | null;
    branch_id: number;
    academic_year_id: number;
    billable_item_id: number;
    description_en_snapshot?: string | null;
    description_ar_snapshot?: string | null;
    quantity: number;
    unit_amount: string;
    gross_amount: string;
    discount_amount: string;
    net_amount: string;
    paid_amount: string;
    balance_amount: string;
    currency_code: string;
    status: string;
    due_date?: string | null;
    student?: StudentLookup | null;
    billable_item?: BillableItemRow | null;
};

export type InvoiceRow = {
    id: number;
    invoice_number: string;
    student_id?: number | null;
    branch_id: number;
    academic_year_id: number;
    subtotal_amount?: string;
    discount_amount?: string;
    total_amount: string;
    paid_amount: string;
    balance_amount: string;
    currency_code: string;
    status: string;
    issue_date?: string | null;
    due_date?: string | null;
    student?: StudentLookup | null;
};

export type InstallmentRow = {
    id: number;
    installment_number: number;
    due_date: string;
    amount: string;
    paid_amount: string;
    status: string;
};

export type InstallmentPlanRow = {
    id: number;
    student_financial_account_id: number;
    invoice_id?: number | null;
    academic_year_id: number;
    name_en: string;
    name_ar: string;
    total_planned_amount: string;
    installment_count: number;
    status: string;
    financial_account?: {
        id: number;
        student?: StudentLookup | null;
    } | null;
    installments?: InstallmentRow[];
};

export type PaymentMethodLookup = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    gateway_driver?: string | null;
    is_active: boolean;
};

export type PaymentTransactionRow = {
    id: number;
    reference: string;
    provider_reference?: string | null;
    external_bank_reference?: string | null;
    branch_id: number;
    student_financial_account_id?: number | null;
    payment_method_id: number;
    cash_drawer_session_id?: number | null;
    amount: string;
    allocated_amount?: string;
    currency_code: string;
    status: string;
    paid_at?: string | null;
    created_at?: string | null;
    financial_account?: {
        id: number;
        student?: StudentLookup | null;
    } | null;
    payment_method?: PaymentMethodLookup | null;
};

export type CashDrawerSessionRow = {
    id: number;
    branch_id: number;
    cashier_id: number;
    status: string;
    opening_float: string;
    expected_cash_total?: string | null;
    counted_cash_total?: string | null;
    variance_amount?: string | null;
    currency_code: string;
    opened_at?: string | null;
    closed_at?: string | null;
    cashier?: {
        id: number;
        name: string;
    } | null;
};

export type DiscountLookup = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    discount_type: string;
    value: string;
    max_amount?: string | null;
    is_stackable: boolean;
    requires_approval: boolean;
    is_active: boolean;
};

export type ChargeDiscountRow = {
    id: number;
    charge_id: number;
    discount_id: number;
    computed_amount: string;
    status: string;
    reason?: string | null;
    charge?: ChargeRow | null;
    discount?: DiscountLookup | null;
};

export type RefundRow = {
    id: number;
    refund_number?: string | null;
    payment_transaction_id: number;
    student_financial_account_id?: number | null;
    amount: string;
    currency_code: string;
    refund_method: string;
    reason: string;
    status: string;
    processed_at?: string | null;
    transaction?: PaymentTransactionRow | null;
    financial_account?: {
        id: number;
        student?: StudentLookup | null;
    } | null;
};

export type FinanceReportPayload = {
    report_type: string;
    title: string;
    headers: string[];
    rows: Array<Array<string | number | null>>;
    pagination: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
};

export type FinanceLookups = {
    branches: BranchLookup[];
    academic_years: AcademicYearLookup[];
    categories: BillableCategoryRow[];
    billable_items: BillableItemRow[];
    payment_methods: PaymentMethodLookup[];
    discounts: DiscountLookup[];
    students: StudentLookup[];
    sandbox_scenarios: string[];
    report_types: string[];
};

export function studentDisplayName(student: StudentLookup | null | undefined, isAr: boolean): string {
    if (!student) {
        return '—';
    }
    const first = isAr ? student.first_name_ar || student.first_name_en : student.first_name_en || student.first_name_ar;
    const last = isAr ? student.last_name_ar || student.last_name_en : student.last_name_en || student.last_name_ar;
    return `${first} ${last}`.trim() || `#${student.id}`;
}
