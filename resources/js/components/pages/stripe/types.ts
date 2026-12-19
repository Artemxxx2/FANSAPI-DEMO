import type { CurrencyCode } from '@/shared/types/currency';

export interface StripeReceipt {
    id: string;
    sessionId?: string;
    currency: CurrencyCode;
    symbol: string;
    formattedAmount: string;
    minorUnits: number;
    status?: string;
    customerEmail?: string | null;
}
