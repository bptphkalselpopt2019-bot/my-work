// Components
import { Form, Head } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import CsrfField from '@/components/csrf-field';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useEffect, useRef } from 'react';
import { login } from '@/routes';
import { email } from '@/routes/password';

import { useI18n } from '@/hooks/use-i18n';
export default function ForgotPassword({ status }: { status?: string }) {
    const { t } = useI18n();
    const statusRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (status) {
            statusRef.current?.focus();
        }
    }, [status]);

    return (
        <>
            <Head title="Lupa Kata Sandi" />

            {status && (
                <div
                    ref={statusRef}
                    role="status"
                    aria-live="polite"
                    tabIndex={-1}
                    className="mb-4 text-center text-sm font-medium text-success focus-visible:outline-none"
                >
                    {status}
                </div>
            )}

            <div className="space-y-6">
                <Form {...email.form()}>
                    {({ processing, errors }) => (
                        <>
                            <CsrfField />
                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('common.email')}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="off"
                                    autoFocus
                                    placeholder="email@contoh.com"
                                    aria-required
                                    aria-invalid={!!errors.email}
                                    aria-describedby={
                                        errors.email ? 'email-error' : undefined
                                    }
                                />

                                <InputError
                                    id="email-error"
                                    message={errors.email}
                                />
                            </div>

                            <div className="my-6 flex items-center justify-start">
                                <Button
                                    className="w-full"
                                    disabled={processing}
                                    data-test="email-password-reset-link-button"
                                >
                                    {processing && (
                                        <LoaderCircle className="h-4 w-4 animate-spin" />
                                    )}
                                    Kirim Tautan Reset Kata Sandi
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>Atau, kembali ke</span>
                    <TextLink href={login()}>halaman masuk</TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Lupa Kata Sandi',
    description: 'Masukkan email Anda untuk menerima tautan reset kata sandi',
};
