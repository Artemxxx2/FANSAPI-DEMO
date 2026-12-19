export interface AdminInfo {
    name: string;
    email: string;
    hasTwoFactor: boolean;
}

export interface AdminPayment {
    rawId: number;
    id: string;
    sessionId: string;
    currency: string;
    formattedAmount: string;
    status: string;
    customerEmail: string | null;
    createdAt: string | null;
    paidAt: string | null;
}

export interface AdminWebhookEvent {
    id: number;
    stripeEventId: string;
    type: string;
    status: string;
    livemode: boolean;
    errorMessage: string | null;
    processedAt: string | null;
    createdAt: string | null;
    payload: Record<string, unknown>;
}

export interface AdminDashboardProps {
    admin: AdminInfo;
    payments: AdminPayment[];
    webhookEvents: AdminWebhookEvent[];
}

export function getAdminStatusBadgeClass(status: string): string {
    switch (status) {
        case 'succeeded':
        case 'processed':
            return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
        case 'refunded':
            return 'bg-blue-500/15 text-blue-700 dark:text-blue-300';
        case 'failed':
        case 'expired':
            return 'bg-destructive/15 text-destructive';
        default:
            return 'bg-amber-500/15 text-amber-700 dark:text-amber-300';
    }
}
