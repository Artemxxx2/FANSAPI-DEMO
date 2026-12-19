import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CreditCard,
    LogOut,
    RotateCcw,
    ShieldCheck,
    Webhook,
} from 'lucide-react';
import { useState } from 'react';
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
import { LanguageSwitcher } from '@/shared/components/language-switcher';

interface AdminInfo {
    name: string;
    email: string;
    hasTwoFactor: boolean;
}

interface AdminPayment {
    rawId: number;
    id: string;
    sessionId: string;
    currency: string;
    formattedAmount: string;
    status: string;
    customerEmail: string | null;
    createdAt: string | null;
    paidAt: string | null;
}

interface AdminWebhookEvent {
    id: number;
    stripeEventId: string;
    type: string;
    status: string;
    livemode: boolean;
    errorMessage: string | null;
    processedAt: string | null;
    createdAt: string | null;
    payload: Record<string, unknown>;
}

interface AdminDashboardProps {
    admin: AdminInfo;
    payments: AdminPayment[];
    webhookEvents: AdminWebhookEvent[];
}

function getStatusBadgeClass(status: string): string {
    switch (status) {
        case 'succeeded':
        case 'processed':
            return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
        case 'refunded':
            return 'bg-blue-500/15 text-blue-700 dark:text-blue-300';
        case 'failed':
        case 'expired':
            return 'bg-destructive/15 text-destructive';
        default:
            return 'bg-amber-500/15 text-amber-700 dark:text-amber-300';
    }
}

export default function AdminDashboard({
    admin,
    payments,
    webhookEvents,
}: AdminDashboardProps) {
    const { t } = useTranslation();
    const [refundingId, setRefundingId] = useState<number | null>(null);
    const [expandedEventId, setExpandedEventId] = useState<number | null>(null);

    function handleRefund(payment: AdminPayment) {
        setRefundingId(payment.rawId);
        router.post(
            `/admin/payments/${payment.rawId}/refund`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setRefundingId(null),
            },
        );
    }

    function handleLogout() {
        router.post('/admin/logout');
    }

    return (
        <>
            <Head title={t('admin.dashboard.pageTitle')} />

            <div className="min-h-screen bg-background text-foreground">
                <header className="border-b border-border bg-card">
                    <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-4">
                        <div className="flex items-center gap-4">
                            <Link
                                href="/"
                                className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                            >
                                <ArrowLeft className="size-4" />
                                <span>{t('admin.home')}</span>
                            </Link>
                            <div className="h-4 w-px bg-border" />
                            <h1 className="text-lg font-semibold">
                                {t('admin.dashboard.title')}
                            </h1>
                        </div>

                        <div className="flex items-center gap-3">
                            <LanguageSwitcher />
                            <Badge variant="secondary" className="gap-1.5">
                                <ShieldCheck className="size-3.5" />
                                <span>
                                    {admin.email}
                                    {admin.hasTwoFactor ? ' · 2FA' : ''}
                                </span>
                            </Badge>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={handleLogout}
                                className="cursor-pointer"
                            >
                                <LogOut className="size-4" />
                                <span>{t('admin.dashboard.logout')}</span>
                            </Button>
                        </div>
                    </div>
                </header>

                <main className="mx-auto max-w-6xl space-y-8 px-6 py-8">
                    <Card>
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <CreditCard className="size-5 text-[#635BFF]" />
                                <CardTitle>
                                    {t('admin.dashboard.payments.title')} (
                                    {payments.length})
                                </CardTitle>
                            </div>
                            <CardDescription>
                                {t('admin.dashboard.payments.description')}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {payments.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('admin.dashboard.payments.empty')}
                                </p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead>
                                            <tr className="border-b border-border text-xs text-muted-foreground">
                                                <th className="py-2 pr-4 font-medium">
                                                    {t(
                                                        'admin.dashboard.payments.columns.id',
                                                    )}
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    {t(
                                                        'admin.dashboard.payments.columns.amount',
                                                    )}
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    {t(
                                                        'admin.dashboard.payments.columns.status',
                                                    )}
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    {t(
                                                        'admin.dashboard.payments.columns.email',
                                                    )}
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    {t(
                                                        'admin.dashboard.payments.columns.created',
                                                    )}
                                                </th>
                                                <th className="py-2 text-right font-medium">
                                                    {t(
                                                        'admin.dashboard.payments.columns.action',
                                                    )}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {payments.map((payment) => (
                                                <tr
                                                    key={payment.rawId}
                                                    className="border-b border-border/60 last:border-0"
                                                >
                                                    <td className="py-3 pr-4 font-mono text-xs">
                                                        {payment.id}
                                                    </td>
                                                    <td className="py-3 pr-4 font-medium">
                                                        {
                                                            payment.formattedAmount
                                                        }{' '}
                                                        {payment.currency}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <Badge
                                                            variant="secondary"
                                                            className={getStatusBadgeClass(
                                                                payment.status,
                                                            )}
                                                        >
                                                            {payment.status}
                                                        </Badge>
                                                    </td>
                                                    <td className="py-3 pr-4 text-muted-foreground">
                                                        {payment.customerEmail ??
                                                            '—'}
                                                    </td>
                                                    <td className="py-3 pr-4 text-xs text-muted-foreground">
                                                        {payment.createdAt ??
                                                            '—'}
                                                    </td>
                                                    <td className="py-3 text-right">
                                                        {payment.status ===
                                                        'succeeded' ? (
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                disabled={
                                                                    refundingId ===
                                                                    payment.rawId
                                                                }
                                                                onClick={() =>
                                                                    handleRefund(
                                                                        payment,
                                                                    )
                                                                }
                                                                className="cursor-pointer"
                                                            >
                                                                <RotateCcw className="size-3.5" />
                                                                <span>
                                                                    {refundingId ===
                                                                    payment.rawId
                                                                        ? t(
                                                                              'admin.dashboard.payments.refunding',
                                                                          )
                                                                        : t(
                                                                              'admin.dashboard.payments.refund',
                                                                          )}
                                                                </span>
                                                            </Button>
                                                        ) : (
                                                            <span className="text-xs text-muted-foreground">
                                                                —
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <Webhook className="size-5 text-[#635BFF]" />
                                <CardTitle>
                                    {t('admin.dashboard.webhooks.title')} (
                                    {webhookEvents.length})
                                </CardTitle>
                            </div>
                            <CardDescription>
                                {t('admin.dashboard.webhooks.description')}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {webhookEvents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('admin.dashboard.webhooks.empty')}
                                </p>
                            ) : (
                                <div className="space-y-2">
                                    {webhookEvents.map((event) => {
                                        const isExpanded =
                                            expandedEventId === event.id;

                                        return (
                                            <div
                                                key={event.id}
                                                className="rounded-lg border border-border bg-muted/20"
                                            >
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setExpandedEventId(
                                                            isExpanded
                                                                ? null
                                                                : event.id,
                                                        )
                                                    }
                                                    className="flex w-full cursor-pointer flex-wrap items-center justify-between gap-3 px-4 py-3 text-left text-sm"
                                                >
                                                    <div className="flex flex-wrap items-center gap-3">
                                                        <span className="font-mono text-xs text-muted-foreground">
                                                            {
                                                                event.stripeEventId
                                                            }
                                                        </span>
                                                        <span className="font-medium">
                                                            {event.type}
                                                        </span>
                                                        <Badge
                                                            variant="secondary"
                                                            className={getStatusBadgeClass(
                                                                event.status,
                                                            )}
                                                        >
                                                            {event.status}
                                                        </Badge>
                                                    </div>
                                                    <span className="text-xs text-muted-foreground">
                                                        {event.createdAt ?? '—'}
                                                    </span>
                                                </button>

                                                {isExpanded && (
                                                    <div className="border-t border-border bg-background p-4">
                                                        {event.errorMessage && (
                                                            <p className="mb-3 text-xs text-destructive">
                                                                {
                                                                    event.errorMessage
                                                                }
                                                            </p>
                                                        )}
                                                        <pre className="max-h-96 overflow-auto rounded-md bg-muted p-3 text-xs">
                                                            {JSON.stringify(
                                                                event.payload,
                                                                null,
                                                                2,
                                                            )}
                                                        </pre>
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </main>
            </div>
        </>
    );
}
