import { router } from '@inertiajs/react';
import { CreditCard, RotateCcw } from 'lucide-react';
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
import { getAdminStatusBadgeClass, type AdminPayment } from './types';

interface AdminPaymentsCardProps {
    payments: AdminPayment[];
}

export function AdminPaymentsCard({ payments }: AdminPaymentsCardProps) {
    const { t } = useTranslation();
    const [refundingId, setRefundingId] = useState<number | null>(null);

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

    return (
        <Card>
            <CardHeader>
                <div className="flex items-center gap-2">
                    <CreditCard className="size-5 text-[#635BFF]" />
                    <CardTitle>
                        {t('admin.dashboard.payments.title')} ({payments.length}
                        )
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
                                            {payment.formattedAmount}{' '}
                                            {payment.currency}
                                        </td>
                                        <td className="py-3 pr-4">
                                            <Badge
                                                variant="secondary"
                                                className={getAdminStatusBadgeClass(
                                                    payment.status,
                                                )}
                                            >
                                                {payment.status}
                                            </Badge>
                                        </td>
                                        <td className="py-3 pr-4 text-muted-foreground">
                                            {payment.customerEmail ?? '—'}
                                        </td>
                                        <td className="py-3 pr-4 text-xs text-muted-foreground">
                                            {payment.createdAt ?? '—'}
                                        </td>
                                        <td className="py-3 text-right">
                                            {payment.status === 'succeeded' ? (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    disabled={
                                                        refundingId ===
                                                        payment.rawId
                                                    }
                                                    onClick={() =>
                                                        handleRefund(payment)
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
    );
}
