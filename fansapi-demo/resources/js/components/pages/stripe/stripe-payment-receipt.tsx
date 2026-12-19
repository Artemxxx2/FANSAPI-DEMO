import { CheckCircle2, RotateCcw } from 'lucide-react';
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
import type { StripeReceipt } from './types';

interface StripePaymentReceiptCardProps {
    receipt: StripeReceipt;
    onReset: () => void;
}

export function StripePaymentReceiptCard({
    receipt,
    onReset,
}: StripePaymentReceiptCardProps) {
    const { t } = useTranslation();

    return (
        <Card className="border-[#635BFF]/30 shadow-md">
            <CardHeader>
                <div className="mb-2 inline-flex size-12 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <CheckCircle2 className="size-6" />
                </div>
                <CardTitle className="text-xl">
                    {t('stripe.success.title')}
                </CardTitle>
                <CardDescription>
                    {t('stripe.success.description')}
                </CardDescription>
            </CardHeader>

            <CardContent className="space-y-5">
                <div className="space-y-3 rounded-xl border border-border bg-muted/40 p-4 text-sm">
                    <div className="flex items-center justify-between gap-4">
                        <span className="text-muted-foreground">
                            {t('stripe.totalLabel')}
                        </span>
                        <span className="text-base font-semibold text-foreground">
                            {receipt.formattedAmount} {receipt.currency}
                        </span>
                    </div>

                    <div className="flex items-center justify-between gap-4">
                        <span className="text-muted-foreground">
                            {t('stripe.minorUnitsLabel')}
                        </span>
                        <span className="font-mono text-xs text-foreground">
                            {receipt.minorUnits}
                        </span>
                    </div>

                    <div className="flex items-center justify-between gap-4">
                        <span className="text-muted-foreground">
                            {t('stripe.success.paymentId')}
                        </span>
                        <span className="font-mono text-xs text-foreground">
                            {receipt.id}
                        </span>
                    </div>

                    <div className="flex items-center justify-between gap-4">
                        <span className="text-muted-foreground">
                            {t('stripe.success.status')}
                        </span>
                        <Badge
                            variant="secondary"
                            className="bg-emerald-500/15 font-mono text-emerald-700 dark:text-emerald-300"
                        >
                            {receipt.status ?? t('stripe.success.statusValue')}
                        </Badge>
                    </div>
                </div>

                <Button
                    type="button"
                    variant="outline"
                    onClick={onReset}
                    className="w-full cursor-pointer"
                >
                    <RotateCcw className="size-4" />
                    <span>{t('stripe.success.resetButton')}</span>
                </Button>
            </CardContent>
        </Card>
    );
}
