export type NotificationItem = {
    id: number;
    title: string;
    message: string;
    type: 'info' | 'success' | 'warning' | 'error' | string;
    link?: string | null;
    is_read: boolean;
    created_at: string;
};

export type SimpleUser = {
    id: number;
    name: string;
    email?: string;
    role?: 'admin' | 'petugas';
    access_modules?: string[] | null;
    nip?: string | null;
    phone?: string | null;
    kabupaten?: string | null;
    kecamatan?: string | null;
    desa?: string | null;
    kelompok_tani?: string | null;
    is_active?: boolean;
    must_change_password?: boolean;
    can_verify_reports?: boolean;
    created_at?: string;
};

export type Category = {
    id: number;
    code: string;
    name: string;
    description?: string | null;
    is_active: boolean;
    pesticides_count?: number;
};

export type ActiveIngredient = {
    id: number;
    name: string;
    common_name?: string | null;
    chemical_group?: string | null;
    mechanism?: string | null;
    description?: string | null;
    is_active: boolean;
    pesticides_count?: number;
    pivot?: {
        concentration?: string | null;
        concentration_unit?: string | null;
    };
};

export type RegionLevel = 'provinsi' | 'kabupaten' | 'kecamatan' | 'desa';

export type Region = {
    id: number;
    parent_id?: number | null;
    level: RegionLevel | string;
    level_label?: string;
    code?: string | null;
    name: string;
    is_active: boolean;
    children_count?: number;
    parent?: Pick<Region, 'id' | 'name' | 'level' | 'level_label'> | null;
    created_at?: string | null;
    updated_at?: string | null;
};

export type OptTarget = {
    id: number;
    code?: string | null;
    name: string;
    scientific_name?: string | null;
    type: 'Hama' | 'Penyakit' | 'Gulma' | 'Lainnya' | string;
    commodities?: string | null;
    plant_parts?: string | null;
    description?: string | null;
    symptoms?: string | null;
    notes?: string | null;
    is_active: boolean;
    pesticides_count?: number;
    products_count?: number;
    verified_products_count?: number;
    commodity_links?: Commodity[];
    commodityLinks?: Commodity[];
    pesticide_relations?: PestisidaOpt[];
    pesticides?: { id: number; trade_name: string }[];
    created_at?: string | null;
    updated_at?: string | null;
};

export type Commodity = {
    id: number;
    code?: string | null;
    name: string;
    scientific_name?: string | null;
    group_name?: string | null;
    population_per_ha?: string | number | null;
    description?: string | null;
    image_path?: string | null;
    is_active?: boolean;
    pesticides_count?: number;
    opt_targets_count?: number;
    opt_targets?: OptTarget[];
};

export type PestisidaOpt = {
    id: number;
    pesticide_id: number;
    opt_target_id: number;
    commodity_id: number;
    dose?: string | null;
    dose_unit?: string | null;
    application_method?: string | null;
    usage_notes?: string | null;
    reference_source?: string | null;
    verification_status:
        | 'belum_diverifikasi'
        | 'terverifikasi'
        | 'ditolak'
        | string;
    verified_at?: string | null;
    verified_by?: number | null;
    pesticide?: Pesticide;
    opt_target?: OptTarget;
    commodity?: Commodity;
    verifier?: SimpleUser | null;
    created_at?: string;
};

export type PesticideActiveIngredient = {
    id?: number;
    pesticide_id?: number;
    name: string;
    concentration?: string | null;
    position?: number;
};

export type Batch = {
    id: number;
    pesticide_id: number;
    batch_number: string;
    storage_location?: string | null;
    production_date?: string | null;
    expiry_date: string;
    quantity: string | number;
    reserved_quantity?: string | number;
    unit: string;
    price?: string | number | null;
    pesticide?: Pesticide;
    status?: string;
    created_at?: string;
};

export type Pesticide = {
    id: number;
    code: string;
    trade_name: string;
    inventory_type: 'pestisida' | 'aph' | 'bahan_lain' | string;
    active_ingredient: string;
    concentration?: string | null;
    active_ingredients?: PesticideActiveIngredient[];
    ingredient_links?: ActiveIngredient[];
    ingredientLinks?: ActiveIngredient[];
    commodities?: Commodity[];
    opt_targets_count?: number;
    category_id: number;
    category?: Category;
    type?: string | null;
    formulation?: string | null;
    manufacturer?: string | null;
    origin_country?: string | null;
    registration_number?: string | null;
    registration_holder?: string | null;
    registration_date?: string | null;
    registration_expiry_date?: string | null;
    registration_status?:
        | 'aktif'
        | 'kedaluwarsa'
        | 'dicabut'
        | 'belum_diverifikasi'
        | string;
    reference_source?: string | null;
    unit: string;
    measurement_unit_id?: number | null;
    min_stock: string | number;
    description?: string | null;
    is_active: boolean;
    photo_path?: string | null;
    stock_sum?: string | number | null;
    available_stock?: string | number | null;
    batches?: Batch[];
    opt_targets?: OptTarget[];
    opt_relations?: PestisidaOpt[];
    created_at?: string;
    updated_at?: string;
};

export type RequestDetail = {
    id: number;
    pesticide_request_id: number;
    pesticide_id: number;
    quantity_requested: string | number;
    quantity_approved: string | number;
    quantity_distributed?: string | number;
    approval_reason?: string | null;
    unit: string;
    notes?: string | null;
    pesticide?: Pesticide;
};

export type PesticideRequest = {
    id: number;
    number: string;
    user_id: number;
    user?: SimpleUser;
    date: string;
    address?: string | null;
    farmer_group?: string | null;
    kabupaten?: string | null;
    kecamatan?: string | null;
    desa?: string | null;
    impact_type?: 'opt' | 'dpi' | null;
    dpi_hazard_type?: string | null;
    commodity_id?: number | null;
    commodity?: { id: number; name: string } | null;
    opt_target_id?: number | null;
    opt_target?: OptTarget | null;
    attack_area?: string | number | null;
    control_area?: string | number | null;
    reason?: string | null;
    method?: string | null;
    notes?: string | null;
    admin_notes?: string | null;
    status: string;
    status_label?: string;
    document_path?: string | null;
    photo_path?: string | null;
    submitted_at?: string | null;
    approved_at?: string | null;
    rejected_at?: string | null;
    approved_by?: number | null;
    approver?: SimpleUser | null;
    details?: RequestDetail[];
    details_count?: number;
    distribution?: Distribution | null;
    created_at?: string;
};

export type DistributionDetail = {
    id: number;
    distribution_id: number;
    pesticide_request_detail_id?: number | null;
    request_detail?: Pick<
        RequestDetail,
        'id' | 'quantity_requested' | 'quantity_approved' | 'unit'
    > | null;
    stock_transaction_details?: Pick<
        StockTransactionDetail,
        'id' | 'quantity' | 'unit'
    >[];
    pesticide_id: number;
    batch_id?: number | null;
    quantity: string | number;
    unit: string;
    pesticide?: Pesticide;
    batch?: Batch | null;
};

export type BastUpload = {
    id: number;
    bast_document_id: number;
    file_path: string;
    original_name: string;
    mime_type?: string | null;
    size?: number | null;
    uploaded_by: number;
    uploader?: SimpleUser;
    status: string;
    admin_notes?: string | null;
    created_at: string;
};

export type BastHistory = {
    id: number;
    bast_document_id: number;
    status: string;
    notes?: string | null;
    user_id?: number | null;
    user?: SimpleUser | null;
    created_at: string;
};

export type BastDocument = {
    id: number;
    number: string;
    pesticide_request_id: number;
    distribution_id: number;
    request?: PesticideRequest | null;
    distribution?: Distribution | null;
    date: string;
    address?: string | null;
    status: string;
    status_label?: string;
    admin_notes?: string | null;
    verified_at?: string | null;
    verified_by?: number | null;
    verifier?: SimpleUser | null;
    uploads?: BastUpload[];
    latest_upload?: BastUpload | null;
    histories?: BastHistory[];
    created_at?: string;
};

export type Distribution = {
    id: number;
    number: string;
    pesticide_request_id: number;
    request?: PesticideRequest | null;
    date: string;
    location?: string | null;
    issued_by?: string | null;
    received_by?: string | null;
    notes?: string | null;
    total_quantity: string | number;
    details_count?: number;
    details?: DistributionDetail[];
    stock_transaction?: StockTransaction | null;
    bast?: BastDocument | null;
    creator?: SimpleUser | null;
    created_at?: string;
};

export type ProcurementDetail = {
    id: number;
    procurement_id: number;
    pesticide_id: number;
    batch_number?: string | null;
    production_date?: string | null;
    expiry_date?: string | null;
    quantity: string | number;
    unit: string;
    unit_price: string | number;
    subtotal: string | number;
    pesticide?: Pesticide;
    batch?: Batch | null;
    receipt_details?: ProcurementReceiptDetail[];
};

export type ProcurementReceiptDetail = {
    id: number;
    procurement_receipt_id: number;
    procurement_detail_id: number;
    pesticide_id: number;
    batch_id?: number | null;
    batch_number: string;
    storage_location?: string | null;
    production_date?: string | null;
    expiry_date: string;
    quantity: string | number;
    unit: string;
    unit_price: string | number;
    subtotal: string | number;
    pesticide?: Pesticide;
};

export type ProcurementReceipt = {
    id: number;
    procurement_id: number;
    number: string;
    received_on: string;
    delivery_document_number?: string | null;
    received_by?: string | null;
    document_path?: string | null;
    notes?: string | null;
    status: string;
    verified_at?: string | null;
    creator?: SimpleUser | null;
    verifier?: SimpleUser | null;
    details?: ProcurementReceiptDetail[];
};

export type Procurement = {
    id: number;
    number: string;
    date: string;
    source?: string | null;
    requirement?: string | null;
    budget_amount?: string | number | null;
    receipt_origin?: 'procurement' | 'other';
    supplier?: string | null;
    document_number?: string | null;
    received_by?: string | null;
    notes?: string | null;
    status: string;
    status_label?: string;
    total_value: string | number;
    document_path?: string | null;
    verified_by?: number | null;
    verified_at?: string | null;
    creator?: SimpleUser | null;
    verifier?: SimpleUser | null;
    details?: ProcurementDetail[];
    receipts?: ProcurementReceipt[];
    details_count?: number;
    total_quantity?: number;
    created_at?: string;
};

export type StockTransactionDetail = {
    id: number;
    stock_transaction_id: number;
    distribution_detail_id?: number | null;
    pesticide_id: number;
    batch_id?: number | null;
    batch_number?: string | null;
    direction: 'in' | 'out';
    quantity: string | number;
    balance_after?: string | number;
    unit: string;
    price?: string | number | null;
    pesticide?: Pesticide;
    batch?: Batch | null;
    transaction?: StockTransaction;
};

export type StockTransaction = {
    id: number;
    number: string;
    type: string;
    date: string;
    total_quantity: string | number;
    reference_type?: string | null;
    reference_id?: number | null;
    notes?: string | null;
    user?: SimpleUser | null;
    details?: StockTransactionDetail[];
};

export type StockRequest = {
    id: number;
    number: string;
    date: string;
    pesticide_id: number;
    pesticide?: Pesticide;
    available_stock: string | number;
    previous_usage?: string | number | null;
    unmet_requests?: string | number | null;
    needed_quantity: string | number;
    proposed_quantity: string | number;
    reason?: string | null;
    priority: 'rendah' | 'sedang' | 'tinggi' | string;
    status: string;
    status_label?: string;
    notes?: string | null;
    creator?: SimpleUser | null;
    created_at?: string;
};

export type AuditLog = {
    id: number;
    user_id?: number | null;
    user?: SimpleUser | null;
    action: string;
    description: string;
    model_type?: string | null;
    model_id?: number | null;
    old_values?: Record<string, unknown> | null;
    new_values?: Record<string, unknown> | null;
    ip_address?: string | null;
    created_at: string;
    target_exists?: boolean;
    target_label?: string | null;
};

export type AiMessage = {
    id: number;
    ai_conversation_id: number;
    role: 'user' | 'assistant';
    content: string;
    created_at: string;
};

export type AiConversation = {
    id: number;
    title: string;
    messages_count?: number;
    messages?: AiMessage[];
    updated_at: string;
};
