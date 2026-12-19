import type { CurrencyCode } from '@/shared/types/currency';

export interface StripeMockReceipt {
    id: string;
    currency: CurrencyCode;
    symbol: string;
    formattedAmount: string;
    minorUnits: number;
}

export function createMockPaymentId(): string {
    return `pi_mock_${Math.random().toString(36).slice(2, 12)}`;
}
