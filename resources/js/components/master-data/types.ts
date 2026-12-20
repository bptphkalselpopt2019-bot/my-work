import type { ReactNode } from 'react';

export type MasterDataRow = Record<string, unknown>;

export type MasterDataAction = {
    key: string;
    label: string;
    icon?: ReactNode;
    onSelect: () => void;
    destructive?: boolean;
    disabled?: boolean;
    separatorBefore?: boolean;
};

export type MasterDataHistoryItem = {
    id: number;
    actor: string;
    action: string;
    description: string;
    model_type?: string | null;
    model_id?: number | null;
    created_at?: string | null;
};

export type MasterDataStatResource = {
    key: string;
    label: string;
    url: string;
    total: number;
    active: number;
    inactive: number;
    new: number;
};

export type MasterDataSummary = {
    total: number;
    active: number;
    inactive: number;
    categories: number;
    new: number;
    groups: number;
};

export type MasterDataStatsData = {
    summary: MasterDataSummary;
    resources: MasterDataStatResource[];
    recentActivity: MasterDataHistoryItem[];
    recentDays: number;
    auditHref: string;
};
