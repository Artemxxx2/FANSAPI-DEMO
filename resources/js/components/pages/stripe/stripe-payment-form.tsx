import { Loader2, ShieldCheck } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useTranslation } from '@/i18n';
import { AmountInput } from '@/shared/components/form/amount-input';
import { CurrencyRadioGroup } from '@/shared/components/form/currency-radio-group';
import { getCurrencyOption, type CurrencyCode } from '@/shared/types/currency';
import { StripePaymentSummary } from './stripe-payment-summary';

interface StripePaymentFormProps {
    defaultCurrency?: CurrencyCode;
    defaultAmount?: string;
}

function getXsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
}

export function StripePaymentForm({
    defaultCurrency = 'EUR',
    defaultAmount = '25.00',
}: StripePaymentFormProps) {
    const { t } = useTranslation();

    const [currency, setCurrency] = useState<CurrencyCode>(defaultCurrency);
    const [amountInput, setAmountInput] = useState<string>(defaultAmount);
    const [amountError, setAmountError] = useState<string | null>(null);
    const [isProcessing, setIsProcessing] = useState<boolean>(false);

    const activeCurrency = getCurrencyOption(currency);
    const parsedAmount = Number.parseFloat(amountInput);
    const isValidAmount = Number.isFinite(parsedAmount) && parsedAmount > 0;
    const minorUnits = isValidAmount ? Math.round(parsedAmount * 100) : 0;
    const formattedTotal = isValidAmount
        ? `${activeCurrency.symbol}${parsedAmount.toFixed(2)}`
        : `${activeCurrency.symbol}0.00`;

    function handleAmountChange(nextValue: string) {
        setAmountInput(nextValue);

        if (amountError) {
            setAmountError(null);
        }
    }

    async function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!isValidAmount) {
            setAmountError(t('stripe.amountError'));
            return;
        }

        setAmountError(null);
        setIsProcessing(true);

        try {
            const xsrfToken = getXsrfToken();
            const response = await fetch('/stripe/checkout', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...(xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
                },
                body: JSON.stringify({
                    currency: activeCurrency.code,
                    amount: parsedAmount,
                }),
            });

            const data = (await response.json()) as {
                checkout_url?: string;
                message?: string;
            };

            if (!response.ok || !data.checkout_url) {
                throw new Error(data.message ?? t('stripe.amountError'));
            }

            window.location.href = data.checkout_url;
        } catch (error) {
            const message =
                error instanceof Error
                    ? error.message
                    : t('stripe.amountError');
            setAmountError(message);
            toast.error(message);
            setIsProcessing(false);
        }
    }

    return (
        <Card className="shadow-md">
            <CardContent>
                <form onSubmit={handleSubmit} className="space-y-6">
                    <CurrencyRadioGroup
                        label={t('stripe.currencyLabel')}
                        value={currency}
                        onChange={setCurrency}
                    />

                    <AmountInput
                        id="stripe-amount"
                        label={t('stripe.amountLabel')}
                        placeholder={t('stripe.amountPlaceholder')}
                        quickAmountsLabel={t('stripe.quickAmounts')}
                        currency={activeCurrency}
                        value={amountInput}
                        error={amountError}
                        onChange={handleAmountChange}
                        onPresetSelect={(preset) =>
                            handleAmountChange(`${preset}.00`)
                        }
                    />

                    <StripePaymentSummary
                        currency={activeCurrency.code}
                        formattedTotal={formattedTotal}
                        minorUnits={minorUnits}
                    />

                    <Button
                        type="submit"
                        size="lg"
                        disabled={isProcessing}
                        className="h-11 w-full cursor-pointer bg-[#635BFF] text-white hover:bg-[#5851ea]"
                    >
                        {isProcessing ? (
                            <>
                                <Loader2 className="size-4 animate-spin" />
                                <span>{t('stripe.processingButton')}</span>
                            </>
                        ) : (
                            <>
                                <ShieldCheck className="size-4" />
                                <span>{t('stripe.payButton')}</span>
                            </>
                        )}
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}
