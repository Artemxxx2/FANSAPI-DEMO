import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CreditCard } from 'lucide-react';
import { StripePaymentForm } from '@/components/pages/stripe/stripe-payment-form';
import { StripePaymentReceiptCard } from '@/components/pages/stripe/stripe-payment-receipt';
import type { StripeReceipt } from '@/components/pages/stripe/types';
import { useTranslation } from '@/i18n';
import { LanguageSwitcher } from '@/shared/components/language-switcher';

interface StripePageProps {
    receipt?: StripeReceipt | null;
    cancelled?: boolean;
}

export default function StripePage({
    receipt = null,
    cancelled = false,
}: StripePageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('stripe.pageTitle')} />

            <div className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-background px-6 py-12 text-foreground">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60%_50%_at_50%_0%,rgba(99,91,255,0.12),transparent_70%)] dark:bg-[radial-gradient(60%_50%_at_50%_0%,rgba(99,91,255,0.2),transparent_70%)]"
                />

                <div className="absolute top-6 right-6 left-6 mx-auto flex max-w-2xl items-center justify-between">
                    <Link
                        href="/"
                        className="inline-flex items-center gap-2 rounded-full border border-border bg-card/80 px-3.5 py-1.5 text-xs font-medium text-muted-foreground shadow-xs backdrop-blur-xs transition-colors hover:text-foreground"
                    >
                        <ArrowLeft className="size-3.5" />
                        <span>{t('stripe.backHome')}</span>
                    </Link>

                    <LanguageSwitcher />
                </div>

                <div className="mt-10 w-full max-w-xl">
                    <div className="mb-8 text-center">
                        <div className="mb-3 inline-flex items-center gap-2 rounded-full border border-[#635BFF]/25 bg-[#635BFF]/10 px-3.5 py-1 text-xs font-medium text-[#635BFF]">
                            <CreditCard className="size-3.5" />
                            <span>{t('stripe.badge')}</span>
                        </div>

                        <h1 className="text-3xl font-semibold tracking-tight text-foreground">
                            {t('stripe.title')}
                        </h1>
                        <p className="mx-auto mt-2 max-w-md text-sm text-muted-foreground">
                            {t('stripe.subtitle')}
                        </p>
                    </div>

                    {cancelled && !receipt && (
                        <div className="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-center text-sm text-amber-800 dark:text-amber-300">
                            {t('stripe.cancelledMessage')}
                        </div>
                    )}

                    {receipt ? (
                        <StripePaymentReceiptCard
                            receipt={receipt}
                            onReset={() => router.visit('/stripe')}
                        />
                    ) : (
                        <StripePaymentForm />
                    )}
                </div>
            </div>
        </>
    );
}
