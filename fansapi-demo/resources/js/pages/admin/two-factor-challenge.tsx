import { Head, useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useTranslation } from '@/i18n';
import { BackHomeLink } from '@/shared/components/back-home-link';
import { TextField } from '@/shared/components/form/text-field';
import { LanguageSwitcher } from '@/shared/components/language-switcher';

export default function AdminTwoFactorChallenge() {
    const { t } = useTranslation();
    const [useRecovery, setUseRecovery] = useState(false);
    const form = useForm({
        code: '',
        recovery_code: '',
    });

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/admin/two-factor-challenge');
    }

    function toggleMode() {
        setUseRecovery((prev) => !prev);
        form.reset();
        form.clearErrors();
    }

    return (
        <>
            <Head title={t('admin.twoFactorChallenge.pageTitle')} />

            <div className="relative flex min-h-screen flex-col items-center justify-center bg-background px-6 py-12 text-foreground">
                <div className="absolute top-6 right-6 left-6 mx-auto flex max-w-2xl items-center justify-between">
                    <BackHomeLink label={t('admin.home')} />
                    <LanguageSwitcher />
                </div>

                <Card className="w-full max-w-md shadow-md">
                    <CardHeader className="text-center">
                        <div className="mx-auto mb-2 inline-flex size-11 items-center justify-center rounded-xl border border-border bg-secondary">
                            <ShieldCheck className="size-5 text-[#635BFF]" />
                        </div>
                        <CardTitle className="text-2xl">
                            {t('admin.twoFactorChallenge.title')}
                        </CardTitle>
                        <CardDescription>
                            {useRecovery
                                ? t('admin.twoFactorChallenge.subtitleRecovery')
                                : t('admin.twoFactorChallenge.subtitleCode')}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            {useRecovery ? (
                                <TextField
                                    id="admin-recovery-code"
                                    label={t(
                                        'admin.twoFactorChallenge.recoveryCodeLabel',
                                    )}
                                    value={form.data.recovery_code}
                                    onChange={(value) =>
                                        form.setData('recovery_code', value)
                                    }
                                    error={form.errors.recovery_code}
                                    required
                                />
                            ) : (
                                <TextField
                                    id="admin-2fa-code"
                                    label={t(
                                        'admin.twoFactorChallenge.codeLabel',
                                    )}
                                    autoComplete="one-time-code"
                                    placeholder="123456"
                                    value={form.data.code}
                                    onChange={(value) =>
                                        form.setData('code', value)
                                    }
                                    error={form.errors.code}
                                    required
                                />
                            )}

                            <Button
                                type="submit"
                                className="w-full cursor-pointer"
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? t('admin.twoFactorChallenge.submitting')
                                    : t('admin.twoFactorChallenge.submit')}
                            </Button>

                            <button
                                type="button"
                                onClick={toggleMode}
                                className="w-full cursor-pointer text-center text-xs text-muted-foreground underline underline-offset-4 hover:text-foreground"
                            >
                                {useRecovery
                                    ? t('admin.twoFactorChallenge.useCode')
                                    : t('admin.twoFactorChallenge.useRecovery')}
                            </button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
