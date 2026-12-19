import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CurrencyOption } from '@/shared/types/currency';

const DEFAULT_PRESETS = ['10', '25', '50', '100'] as const;

interface AmountInputProps {
    id?: string;
    label: string;
    placeholder?: string;
    quickAmountsLabel?: string;
    currency: CurrencyOption;
    value: string;
    error?: string | null;
    presets?: ReadonlyArray<string>;
    onChange: (value: string) => void;
    onPresetSelect?: (preset: string) => void;
}

export function AmountInput({
    id = 'amount-input',
    label,
    placeholder = '0.00',
    quickAmountsLabel,
    currency,
    value,
    error = null,
    presets = DEFAULT_PRESETS,
    onChange,
    onPresetSelect,
}: AmountInputProps) {
    function handleInputChange(rawValue: string) {
        const normalized = rawValue.replace(',', '.');

        if (normalized !== '' && !/^\d*(?:\.\d{0,2})?$/.test(normalized)) {
            return;
        }

        onChange(normalized);
    }

    return (
        <div className="space-y-2.5">
            <Label htmlFor={id}>{label}</Label>

            <div className="relative">
                <span className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-sm font-medium text-muted-foreground">
                    {currency.symbol}
                </span>
                <Input
                    id={id}
                    type="text"
                    inputMode="decimal"
                    value={value}
                    onChange={(e) => handleInputChange(e.target.value)}
                    placeholder={placeholder}
                    aria-invalid={Boolean(error)}
                    className="h-11 pr-14 pl-8 text-base font-medium"
                />
                <span className="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-xs font-medium text-muted-foreground">
                    {currency.code}
                </span>
            </div>

            {error && <p className="text-xs text-destructive">{error}</p>}

            {presets.length > 0 && (
                <div className="flex flex-wrap items-center gap-2 pt-1">
                    {quickAmountsLabel && (
                        <span className="text-xs text-muted-foreground">
                            {quickAmountsLabel}:
                        </span>
                    )}
                    {presets.map((preset) => (
                        <button
                            key={preset}
                            type="button"
                            onClick={() =>
                                onPresetSelect
                                    ? onPresetSelect(preset)
                                    : onChange(`${preset}.00`)
                            }
                            className="cursor-pointer rounded-md border border-border bg-secondary/60 px-2.5 py-1 text-xs font-medium text-secondary-foreground transition-colors hover:bg-secondary"
                        >
                            {currency.symbol}
                            {preset}
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
