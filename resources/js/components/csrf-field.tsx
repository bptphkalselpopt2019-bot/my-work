import { usePage } from '@inertiajs/react';

/**
 * Fallback CSRF field for forms that may not have access to the XSRF-TOKEN
 * cookie (for example when cookies are restricted by an embedded browser).
 */
export default function CsrfField() {
    const { csrf_token } = usePage().props;

    return <input type="hidden" name="_token" value={csrf_token} />;
}
