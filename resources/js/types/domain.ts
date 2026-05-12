export type Client = {
    id: number;
    team_id: number;
    name: string;
    email: string | null;
    phone: string;
    address: string | null;
    notes: string | null;
    created_at: string;
    updated_at: string;
};

export type FeatureStatus = 'proposed' | 'approved' | 'in_progress' | 'done';

export type Feature = {
    id: number;
    team_id: number;
    category_id: number;
    name_en: string;
    name_ar: string;
    description_en: string | null;
    description_ar: string | null;
    price: string;
    status: FeatureStatus;
    hours: number | null;
    position: number;
    created_at: string;
    updated_at: string;
};

export type Category = {
    id: number;
    team_id: number;
    project_id: number;
    name: string;
    description: string | null;
    position: number;
    features?: Feature[];
    created_at: string;
    updated_at: string;
};

export type ClientSummary = Pick<Client, 'id' | 'name'>;

export type PortalAccess = {
    id: number;
    action: 'view' | 'sign';
    ip_address: string | null;
    accessed_at: string;
};

export type AdjustmentKind = 'add' | 'modify' | 'remove';
export type AdjustmentStatus = 'proposed' | 'invoiced' | 'rejected';

export type Adjustment = {
    id: number;
    team_id: number;
    project_id: number;
    source_feature_id: number | null;
    invoice_id: number | null;
    kind: AdjustmentKind;
    name_en: string;
    name_ar: string;
    description_en: string | null;
    description_ar: string | null;
    price: string;
    currency: string;
    status: AdjustmentStatus;
    notes: string | null;
    source_feature?: { id: number; name_en: string } | null;
    created_at: string;
    updated_at: string;
};

export type Project = {
    id: number;
    team_id: number;
    name: string;
    description: string | null;
    github_url: string | null;
    currency: string;
    clients?: ClientSummary[];
    categories?: Category[];
    adjustments?: Adjustment[];
    categories_count?: number;
    created_at: string;
    updated_at: string;
};

export type InvoiceStatus =
    | 'draft'
    | 'sent'
    | 'partial'
    | 'paid'
    | 'void';

export type InvoiceType = 'initial' | 'adjustment';

export type DiscountType = 'amount' | 'percent';

export type MilestoneStatus = 'pending' | 'paid';

export type InvoiceItem = {
    id: number;
    invoice_id: number;
    feature_id: number | null;
    name_en: string;
    name_ar: string;
    description_en: string | null;
    description_ar: string | null;
    price: string;
    quantity: number;
    position: number;
};

export type Milestone = {
    id: number;
    invoice_id: number;
    name: string;
    due_date: string | null;
    amount: string;
    status: MilestoneStatus;
    position: number;
};

export type Payment = {
    id: number;
    invoice_id: number;
    milestone_id: number | null;
    amount: string;
    paid_at: string;
    method: string | null;
    reference: string | null;
    notes: string | null;
};

export type ContractStatus =
    | 'draft'
    | 'sent'
    | 'partially_signed'
    | 'fully_signed'
    | 'void';

export type SignerType = 'admin' | 'client';

export type ContractTemplate = {
    id: number;
    team_id: number;
    name: string;
    locale: string;
    body: string;
    is_default: boolean;
    created_at: string;
    updated_at: string;
};

export type ContractSignature = {
    id: number;
    contract_id: number;
    signer_type: SignerType;
    signer_name: string;
    signature_image: string;
    signed_at: string;
    ip_address: string | null;
    user_agent: string | null;
};

export type Contract = {
    id: number;
    team_id: number;
    project_id: number;
    contract_template_id: number | null;
    version: number;
    title: string;
    body: string;
    status: ContractStatus;
    dev_team_name: string;
    dev_team_email: string | null;
    dev_team_phone: string | null;
    dev_team_address: string | null;
    client_name: string;
    client_phone: string | null;
    client_address: string | null;
    project?: Pick<Project, 'id' | 'name'> | null;
    signatures?: ContractSignature[];
    created_at: string;
    updated_at: string;
};

export type Invoice = {
    id: number;
    team_id: number;
    project_id: number;
    number: string;
    type: InvoiceType;
    status: InvoiceStatus;
    currency: string;
    subtotal: string;
    discount_type: DiscountType | null;
    discount_value: string | null;
    discount_label: string | null;
    discount_amount: string;
    total: string;
    issue_date: string;
    due_date: string | null;
    notes: string | null;
    project?: Pick<Project, 'id' | 'name' | 'currency'> | null;
    items?: InvoiceItem[];
    milestones?: Milestone[];
    payments?: Payment[];
    created_at: string;
    updated_at: string;
};

export type FeatureStatusOption = {
    value: FeatureStatus;
    label: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
};
