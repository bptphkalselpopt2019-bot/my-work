<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authorization Feature Flags
    |--------------------------------------------------------------------------
    |
    | Phase 3A adds additive RBAC/SBAC schema and tooling only. Runtime
    | enforcement stays disabled until parity tests and explicit rollout
    | approval. Legacy role/access_modules/can_verify_reports remain the
    | effective source when fallback is enabled.
    |
    */

    'rbac_enabled' => (bool) env('AUTHORIZATION_RBAC_ENABLED', false),
    'rbac_enforce' => (bool) env('AUTHORIZATION_RBAC_ENFORCE', false),
    'sbac_enabled' => (bool) env('AUTHORIZATION_SBAC_ENABLED', false),
    'sbac_enforce' => (bool) env('AUTHORIZATION_SBAC_ENFORCE', false),
    'legacy_fallback' => (bool) env('AUTHORIZATION_LEGACY_FALLBACK', true),
    'audit_denials' => (bool) env('AUTHORIZATION_AUDIT_DENIALS', false),
];
