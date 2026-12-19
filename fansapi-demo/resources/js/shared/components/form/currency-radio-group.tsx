import { Label } from '@/components/ui/label';
import { useTranslation } from '@/i18n';
import { cn } from '@/lib/utils';
import {
    CURRENCIES,
    type CurrencyCode,
    type CurrencyOption,
} from '@/shared/types/currency';

interface CurrencyRadioGroupProps {
    label: string;
    value: CurrencyCode;
    onChange: (currency: CurrencyCode) => void;
    options?: ReadonlyArray<CurrencyOption>;
}

export function CurrencyRadioGroup({
    label,
    value,
    onChange,
    options = CURRENCIES,
}: CurrencyRadioGroupProps) {
    const { t } = useTranslation();

    return (
        <div className="space-y-2.5">
            <Label>{label}</Label>
            <div
                role="radiogroup"
                aria-label={label}
                className="grid grid-cols-3 gap-3"
            >
                {options.map((item) => {
                    const checked = item.code === value;

                    return (
                        <button
                            key={item.code}
                            type="button"
                            role="radio"
                            aria-checked={checked}
                            onClick={() => onChange(item.code)}
                            className={cn(
                                'flex cursor-pointer flex-col items-start rounded-xl border p-3 text-left transition-all focus-visible:ring-2 focus-visible:ring-[#635BFF]/50 focus-visible:outline-none',
                                checked
                                    ? 'border-[#635BFF] bg-[#635BFF]/8 shadow-xs'
                                    : 'border-border bg-background hover:border-foreground/25',
                            )}
                        >
                            <div className="flex w-full items-center justify-between">
                                <span className="text-sm font-semibold text-foreground">
                                    {item.code}
                                </span>
                                <span
                                    className={cn(
                                        'text-sm font-semibold',
                                        checked
                                            ? 'text-[#635BFF]'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {item.symbol}
                                </span>
                            </div>
                            <span className="mt-1 line-clamp-1 text-xs text-muted-foreground">
                                {t(item.nameKey)}
                            </span>
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
