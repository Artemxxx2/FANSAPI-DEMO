import type { TranslationKey } from '@/i18n';

export type CurrencyCode = 'EUR' | 'USD' | 'UAH';

export interface CurrencyOption {
    code: CurrencyCode;
    symbol: string;
    nameKey: TranslationKey;
}

export const CURRENCIES: ReadonlyArray<CurrencyOption> = [
    { code: 'EUR', symbol: '€', nameKey: 'stripe.currencies.EUR' },
    { code: 'USD', symbol: '$', nameKey: 'stripe.currencies.USD' },
    { code: 'UAH', symbol: '₴', nameKey: 'stripe.currencies.UAH' },
];

export function getCurrencyOption(code: CurrencyCode): CurrencyOption {
    return CURRENCIES.find((item) => item.code === code) ?? CURRENCIES[0];
}
