export type AuthorizationRoleOption = {
    id: number;
    name: string;
    slug: string;
    label: string | null;
};

export type AuthorizationRegionOption = {
    id: number;
    name: string;
    level: string;
    parent_id?: number | null;
};

export type AuthorizationWorkUnitOption = {
    id: number;
    name: string;
    code: string | null;
};

export type AuthorizationScopeAssignment = {
    id: number;
    scope_type: string;
    region_id?: number | null;
    work_unit_id?: number | null;
    include_descendants: boolean;
    is_primary: boolean;
    is_active: boolean;
    region?: Pick<AuthorizationRegionOption, 'id' | 'name' | 'level'> | null;
    work_unit?: Pick<AuthorizationWorkUnitOption, 'id' | 'name' | 'code'> | null;
};

export type UserAuthorizationData = {
    ready: boolean;
    roles: AuthorizationRoleOption[];
    assigned_role_ids: number[];
    legacy_role_ids: number[];
    scopes: AuthorizationScopeAssignment[];
    work_units: AuthorizationWorkUnitOption[];
    assigned_work_unit_ids: number[];
    regions: AuthorizationRegionOption[];
};
