import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n';
import { TextField } from '@/shared/components/form/text-field';

export function AdminLoginForm() {
    const { t } = useTranslation();
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/admin/login');
    }

    return (
        <form onSubmit={handleSubmit} className="space-y-4">
            <TextField
                id="admin-email"
                label={t('admin.login.emailLabel')}
                type="email"
                autoComplete="email"
                value={form.data.email}
                onChange={(value) => form.setData('email', value)}
                placeholder={t('admin.login.emailPlaceholder')}
                error={form.errors.email}
                required
            />

            <TextField
                id="admin-password"
                label={t('admin.login.passwordLabel')}
                type="password"
                autoComplete="current-password"
                value={form.data.password}
                onChange={(value) => form.setData('password', value)}
                error={form.errors.password}
                required
            />

            <Button
                type="submit"
                className="w-full cursor-pointer"
                disabled={form.processing}
            >
                {form.processing
                    ? t('admin.login.submitting')
                    : t('admin.login.submit')}
            </Button>
        </form>
    );
}
