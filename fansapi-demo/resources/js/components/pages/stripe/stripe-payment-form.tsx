import { Loader2, ShieldCheck } from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useTranslation } from '@/i18n';
import { AmountInput } from '@/shared/components/form/amount-input';
import { CurrencyRadioGroup } from '@/shared/components/form/currency-radio-group';
import { getCurrencyOption, type CurrencyCode } from '@/shared/types/currency';
import { StripePaymentSummary } from './stripe-payment-summary';
import { createMockPaymentId, type StripeMockReceipt } from './types';

interface StripePaymentFormProps {
    defaultCurrency?: CurrencyCode;
    defaultAmount?: string;
    onSuccess: (receipt: StripeMockReceipt) => void;
}

export function StripePaymentForm({
    defaultCurrency = 'EUR',
    defaultAmount = '25.00',
    onSuccess,
}: StripePaymentFormProps) {
    const { t } = useTranslation();

    const [currency, setCurrency] = useState<CurrencyCode>(defaultCurrency);
    const [amountInput, setAmountInput] = useState<string>(defaultAmount);
    const [amountError, setAmountError] = useState<string | null>(null);
    const [isProcessing, setIsProcessing] = useState<boolean>(false);

    const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => {
        return () => {
            if (timerRef.current !== null) {
                clearTimeout(timerRef.current);
            }
        };
    }, []);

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

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!isValidAmount) {
            setAmountError(t('stripe.amountError'));
            return;
        }

        setAmountError(null);
        setIsProcessing(true);

        if (timerRef.current !== null) {
            clearTimeout(timerRef.current);
        }

        timerRef.current = setTimeout(() => {
            const receipt: StripeMockReceipt = {
                id: createMockPaymentId(),
                currency: activeCurrency.code,
                symbol: activeCurrency.symbol,
                formattedAmount: `${activeCurrency.symbol}${parsedAmount.toFixed(2)}`,
                minorUnits,
            };

            setIsProcessing(false);
            toast.success(t('stripe.success.title'));
            onSuccess(receipt);
        }, 500);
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
