import { Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { AdminLoginForm } from '@/components/pages/admin/admin-login-form';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useTranslation } from '@/i18n';
import { BackHomeLink } from '@/shared/components/back-home-link';
import { LanguageSwitcher } from '@/shared/components/language-switcher';

export default function AdminLogin() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('admin.login.pageTitle')} />

            <div className="relative flex min-h-screen flex-col items-center justify-center bg-background px-6 py-12 text-foreground">
                <div className="absolute top-6 right-6 left-6 mx-auto flex max-w-2xl items-center justify-between">
                    <BackHomeLink label={t('admin.home')} />
                    <LanguageSwitcher />
                </div>

                <Card className="w-full max-w-md shadow-md">
                    <CardHeader className="text-center">
                        <div className="mx-auto mb-2 inline-flex size-11 items-center justify-center rounded-xl border border-border bg-secondary">
                            <ShieldCheck className="size-5" />
                        </div>
                        <CardTitle className="text-2xl">
                            {t('admin.login.title')}
                        </CardTitle>
                        <CardDescription>
                            {t('admin.login.subtitle')}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        <AdminLoginForm />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
