import { Webhook } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useTranslation } from '@/i18n';
import { getAdminStatusBadgeClass, type AdminWebhookEvent } from './types';

interface AdminWebhooksCardProps {
    webhookEvents: AdminWebhookEvent[];
}

export function AdminWebhooksCard({ webhookEvents }: AdminWebhooksCardProps) {
    const { t } = useTranslation();
    const [expandedEventId, setExpandedEventId] = useState<number | null>(null);

    return (
        <Card>
            <CardHeader>
                <div className="flex items-center gap-2">
                    <Webhook className="size-5 text-[#635BFF]" />
                    <CardTitle>
                        {t('admin.dashboard.webhooks.title')} (
                        {webhookEvents.length})
                    </CardTitle>
                </div>
                <CardDescription>
                    {t('admin.dashboard.webhooks.description')}
                </CardDescription>
            </CardHeader>
            <CardContent>
                {webhookEvents.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('admin.dashboard.webhooks.empty')}
                    </p>
                ) : (
                    <div className="space-y-2">
                        {webhookEvents.map((event) => {
                            const isExpanded = expandedEventId === event.id;

                            return (
                                <div
                                    key={event.id}
                                    className="rounded-lg border border-border bg-muted/20"
                                >
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setExpandedEventId(
                                                isExpanded ? null : event.id,
                                            )
                                        }
                                        className="flex w-full cursor-pointer flex-wrap items-center justify-between gap-3 px-4 py-3 text-left text-sm"
                                    >
                                        <div className="flex flex-wrap items-center gap-3">
                                            <span className="font-mono text-xs text-muted-foreground">
                                                {event.stripeEventId}
                                            </span>
                                            <span className="font-medium">
                                                {event.type}
                                            </span>
                                            <Badge
                                                variant="secondary"
                                                className={getAdminStatusBadgeClass(
                                                    event.status,
                                                )}
                                            >
                                                {event.status}
                                            </Badge>
                                        </div>
                                        <span className="text-xs text-muted-foreground">
                                            {event.createdAt ?? '—'}
                                        </span>
                                    </button>

                                    {isExpanded && (
                                        <div className="border-t border-border bg-background p-4">
                                            {event.errorMessage && (
                                                <p className="mb-3 text-xs text-destructive">
                                                    {event.errorMessage}
                                                </p>
                                            )}
                                            <pre className="max-h-96 overflow-auto rounded-md bg-muted p-3 text-xs">
                                                {JSON.stringify(
                                                    event.payload,
                                                    null,
                                                    2,
                                                )}
                                            </pre>
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
