import { Head } from '@inertiajs/react';
import { AdminHeader } from '@/components/pages/admin/admin-header';
import { AdminPaymentsCard } from '@/components/pages/admin/admin-payments-card';
import { AdminTwoFactorAlert } from '@/components/pages/admin/admin-two-factor-alert';
import { AdminWebhooksCard } from '@/components/pages/admin/admin-webhooks-card';
import type { AdminDashboardProps } from '@/components/pages/admin/types';
import { useTranslation } from '@/i18n';

export default function AdminDashboard({
    admin,
    payments,
    webhookEvents,
}: AdminDashboardProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('admin.dashboard.pageTitle')} />

            <div className="min-h-screen bg-background text-foreground">
                <AdminHeader admin={admin} />

                <main className="mx-auto max-w-6xl space-y-8 px-6 py-8">
                    {!admin.hasTwoFactor && <AdminTwoFactorAlert />}
                    <AdminPaymentsCard payments={payments} />
                    <AdminWebhooksCard webhookEvents={webhookEvents} />
                </main>
            </div>
        </>
    );
}
