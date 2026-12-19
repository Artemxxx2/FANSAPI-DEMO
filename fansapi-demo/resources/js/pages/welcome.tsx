import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    CreditCard,
    LayoutDashboard,
    Sparkles,
} from 'lucide-react';
import { LanguageSwitcher } from '@/shared/components/language-switcher';
import { useTranslation } from '@/i18n';

export default function Welcome() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('welcome.pageTitle')} />

            <div className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-background px-6 py-12 text-foreground">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60%_50%_at_50%_0%,rgba(99,91,255,0.12),transparent_70%)] dark:bg-[radial-gradient(60%_50%_at_50%_0%,rgba(99,91,255,0.2),transparent_70%)]"
                />

                <div className="absolute top-6 right-6">
                    <LanguageSwitcher />
                </div>

                <div className="w-full max-w-3xl">
                    <div className="mb-10 text-center">
                        <div className="mb-4 inline-flex items-center gap-2 rounded-full border border-border bg-card/80 px-3.5 py-1 text-xs font-medium text-muted-foreground shadow-xs backdrop-blur-xs">
                            <Sparkles className="size-3.5 text-[#635BFF]" />
                            <span>{t('welcome.badge')}</span>
                        </div>

                        <h1 className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl">
                            {t('welcome.title')}
                        </h1>
                        <p className="mx-auto mt-3 max-w-lg text-sm text-muted-foreground sm:text-base">
                            {t('welcome.subtitle')}
                        </p>
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Link
                            href="/admin"
                            className="group relative flex flex-col justify-between rounded-2xl border border-border bg-card p-6 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-foreground/25 hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <div>
                                <div className="mb-5 inline-flex size-12 items-center justify-center rounded-xl border border-border bg-secondary text-foreground transition-colors group-hover:bg-primary group-hover:text-primary-foreground">
                                    <LayoutDashboard className="size-5" />
                                </div>

                                <h2 className="text-lg font-semibold tracking-tight text-card-foreground">
                                    {t('welcome.admin.title')}
                                </h2>
                                <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                    {t('welcome.admin.description')}
                                </p>
                            </div>

                            <div className="mt-6 inline-flex items-center gap-2 text-sm font-medium text-foreground">
                                <span>{t('welcome.admin.cta')}</span>
                                <ArrowRight className="size-4 transition-transform duration-200 group-hover:translate-x-1" />
                            </div>
                        </Link>

                        <Link
                            href="/stripe"
                            className="group relative flex flex-col justify-between rounded-2xl border border-border bg-card p-6 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#635BFF]/50 hover:shadow-md focus-visible:ring-2 focus-visible:ring-[#635BFF]/50 focus-visible:outline-none"
                        >
                            <div>
                                <div className="mb-5 inline-flex size-12 items-center justify-center rounded-xl border border-[#635BFF]/20 bg-[#635BFF]/10 text-[#635BFF] transition-colors group-hover:bg-[#635BFF] group-hover:text-white">
                                    <CreditCard className="size-5" />
                                </div>

                                <h2 className="text-lg font-semibold tracking-tight text-card-foreground">
                                    {t('welcome.stripe.title')}
                                </h2>
                                <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                    {t('welcome.stripe.description')}
                                </p>
                            </div>

                            <div className="mt-6 inline-flex items-center gap-2 text-sm font-medium text-[#635BFF]">
                                <span>{t('welcome.stripe.cta')}</span>
                                <ArrowRight className="size-4 transition-transform duration-200 group-hover:translate-x-1" />
                            </div>
                        </Link>
                    </div>
                </div>
            </div>
        </>
    );
}
