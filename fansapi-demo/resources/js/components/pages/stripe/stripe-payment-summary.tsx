import { useTranslation } from '@/i18n';
import type { CurrencyCode } from '@/shared/types/currency';

interface StripePaymentSummaryProps {
    currency: CurrencyCode;
    formattedTotal: string;
    minorUnits: number;
}

export function StripePaymentSummary({
    currency,
    formattedTotal,
    minorUnits,
}: StripePaymentSummaryProps) {
    const { t } = useTranslation();

    return (
        <div className="space-y-2.5 rounded-xl border border-border bg-muted/40 p-4 text-sm">
            <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {t('stripe.summaryTitle')}
            </div>

            <div className="flex items-center justify-between">
                <span className="text-muted-foreground">
                    {t('stripe.totalLabel')}
                </span>
                <span className="text-base font-semibold text-foreground">
                    {formattedTotal} {currency}
                </span>
            </div>

            <div className="flex items-center justify-between">
                <span className="text-muted-foreground">
                    {t('stripe.minorUnitsLabel')}
                </span>
                <span className="font-mono text-xs text-foreground">
                    {minorUnits}
                </span>
            </div>

            <div className="flex items-center justify-between gap-4">
                <span className="text-muted-foreground">
                    {t('stripe.modeLabel')}
                </span>
                <span className="text-right text-xs text-muted-foreground">
                    {t('stripe.modeValue')}
                </span>
            </div>
        </div>
    );
}
