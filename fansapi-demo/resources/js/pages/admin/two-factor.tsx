import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, KeyRound, RefreshCw, ShieldCheck, ShieldOff } from 'lucide-react';
import type { FormEvent } from 'react';
import type { AdminInfo } from '@/components/pages/admin/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useTranslation } from '@/i18n';
import { TextField } from '@/shared/components/form/text-field';
import { LanguageSwitcher } from '@/shared/components/language-switcher';

interface AdminTwoFactorPageProps {
    admin: AdminInfo;
    enabled: boolean;
    pending: boolean;
    qrCodeSvg: string | null;
    setupKey: string | null;
    recoveryCodes: string[];
}

export default function AdminTwoFactor({
    admin,
    enabled,
    pending,
    qrCodeSvg,
    setupKey,
    recoveryCodes,
}: AdminTwoFactorPageProps) {
    const { t } = useTranslation();
    const confirmForm = useForm({ code: '' });

    function handleConfirm(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        confirmForm.post('/admin/two-factor/confirm', {
            onSuccess: () => confirmForm.reset(),
        });
    }

    function handleEnable() {
        router.post('/admin/two-factor/enable');
    }

    function handleDisable() {
        router.delete('/admin/two-factor');
    }

    function handleRegenerate() {
        router.post('/admin/two-factor/recovery-codes');
    }

    const statusBadge = enabled
        ? {
              label: t('admin.twoFactor.statusEnabled'),
              className: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
          }
        : pending
          ? {
                label: t('admin.twoFactor.statusPending'),
                className: 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
            }
          : {
                label: t('admin.twoFactor.statusDisabled'),
                className: 'bg-destructive/15 text-destructive',
            };

    return (
        <>
            <Head title={t('admin.twoFactor.pageTitle')} />

            <div className="min-h-screen bg-background px-6 py-10 text-foreground">
                <div className="mx-auto max-w-2xl space-y-6">
                    <div className="flex items-center justify-between gap-4">
                        <Link
                            href="/admin"
                            className="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3.5 py-1.5 text-xs font-medium text-muted-foreground shadow-xs hover:text-foreground"
                        >
                            <ArrowLeft className="size-3.5" />
                            <span>{t('admin.twoFactor.backToDashboard')}</span>
                        </Link>
                        <LanguageSwitcher />
                    </div>

                    <Card className="shadow-md">
                        <CardHeader>
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div className="flex items-center gap-2.5">
                                    <ShieldCheck className="size-5 text-[#635BFF]" />
                                    <CardTitle className="text-xl">
                                        {t('admin.twoFactor.title')}
                                    </CardTitle>
                                </div>
                                <Badge
                                    variant="secondary"
                                    className={statusBadge.className}
                                >
                                    {statusBadge.label}
                                </Badge>
                            </div>
                            <CardDescription>
                                {t('admin.twoFactor.subtitle')} ({admin.email})
                            </CardDescription>
                        </CardHeader>

                        <CardContent className="space-y-6">
                            {!enabled && !pending && (
                                <Button
                                    type="button"
                                    onClick={handleEnable}
                                    className="cursor-pointer bg-[#635BFF] text-white hover:bg-[#5851ea]"
                                >
                                    <ShieldCheck className="size-4" />
                                    <span>
                                        {t('admin.twoFactor.enableButton')}
                                    </span>
                                </Button>
                            )}

                            {pending && (
                                <div className="space-y-5">
                                    <p className="text-sm text-muted-foreground">
                                        {t('admin.twoFactor.scanDescription')}
                                    </p>

                                    {qrCodeSvg && (
                                        <div
                                            className="inline-block rounded-xl border border-border bg-white p-4"
                                            dangerouslySetInnerHTML={{
                                                __html: qrCodeSvg,
                                            }}
                                        />
                                    )}

                                    {setupKey && (
                                        <div className="space-y-1">
                                            <div className="text-xs font-medium text-muted-foreground">
                                                {t(
                                                    'admin.twoFactor.setupKeyLabel',
                                                )}
                                            </div>
                                            <div className="inline-flex items-center gap-2 rounded-md border border-border bg-muted px-3 py-1.5 font-mono text-xs">
                                                <KeyRound className="size-3.5" />
                                                <span>{setupKey}</span>
                                            </div>
                                        </div>
                                    )}

                                    <form
                                        onSubmit={handleConfirm}
                                        className="max-w-xs space-y-4"
                                    >
                                        <TextField
                                            id="two-factor-code"
                                            label={t(
                                                'admin.twoFactor.codeLabel',
                                            )}
                                            placeholder={t(
                                                'admin.twoFactor.codePlaceholder',
                                            )}
                                            autoComplete="one-time-code"
                                            value={confirmForm.data.code}
                                            onChange={(value) =>
                                                confirmForm.setData(
                                                    'code',
                                                    value,
                                                )
                                            }
                                            error={confirmForm.errors.code}
                                            required
                                        />

                                        <div className="flex items-center gap-3">
                                            <Button
                                                type="submit"
                                                disabled={
                                                    confirmForm.processing
                                                }
                                                className="cursor-pointer"
                                            >
                                                {t(
                                                    'admin.twoFactor.confirmButton',
                                                )}
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={handleDisable}
                                                className="cursor-pointer"
                                            >
                                                {t(
                                                    'admin.twoFactor.disableButton',
                                                )}
                                            </Button>
                                        </div>
                                    </form>
                                </div>
                            )}

                            {enabled && (
                                <div className="space-y-5">
                                    <div className="space-y-2 rounded-xl border border-border bg-muted/40 p-4">
                                        <div className="text-sm font-medium">
                                            {t(
                                                'admin.twoFactor.recoveryCodesTitle',
                                            )}
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            {t(
                                                'admin.twoFactor.recoveryCodesDescription',
                                            )}
                                        </p>
                                        <div className="grid grid-cols-2 gap-2 pt-2 font-mono text-xs">
                                            {recoveryCodes.map((code) => (
                                                <div
                                                    key={code}
                                                    className="rounded-md border border-border bg-background px-2.5 py-1.5"
                                                >
                                                    {code}
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-3">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={handleRegenerate}
                                            className="cursor-pointer"
                                        >
                                            <RefreshCw className="size-4" />
                                            <span>
                                                {t(
                                                    'admin.twoFactor.regenerateButton',
                                                )}
                                            </span>
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="destructive"
                                            onClick={handleDisable}
                                            className="cursor-pointer"
                                        >
                                            <ShieldOff className="size-4" />
                                            <span>
                                                {t(
                                                    'admin.twoFactor.disableButton',
                                                )}
                                            </span>
                                        </Button>
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
