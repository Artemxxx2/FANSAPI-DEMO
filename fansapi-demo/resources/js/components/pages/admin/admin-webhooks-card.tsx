import { router } from '@inertiajs/react';
import { AlertTriangle, RefreshCw, Webhook } from 'lucide-react';
import { useState } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
    const [retryingId, setRetryingId] = useState<number | null>(null);

    const failedCount = webhookEvents.filter(
        (event) => event.status === 'failed',
    ).length;

    function handleRetry(event: AdminWebhookEvent) {
        setRetryingId(event.id);
        router.post(
            `/admin/webhooks/${event.id}/retry`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setRetryingId(null),
            },
        );
    }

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
            <CardContent className="space-y-4">
                {failedCount > 0 && (
                    <Alert className="flex items-center gap-3 border-destructive/40 bg-destructive/10 text-destructive">
                        <AlertTriangle className="size-4 shrink-0" />
                        <AlertDescription>
                            {t('admin.dashboard.webhooks.failedAlert')} (
                            {failedCount})
                        </AlertDescription>
                    </Alert>
                )}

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
                                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setExpandedEventId(
                                                    isExpanded
                                                        ? null
                                                        : event.id,
                                                )
                                            }
                                            className="flex flex-1 cursor-pointer flex-wrap items-center gap-3 text-left"
                                        >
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
                                        </button>

                                        <div className="flex items-center gap-3">
                                            {event.status === 'failed' && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={
                                                        retryingId === event.id
                                                    }
                                                    onClick={() =>
                                                        handleRetry(event)
                                                    }
                                                    className="cursor-pointer"
                                                >
                                                    <RefreshCw className="size-3.5" />
                                                    <span>
                                                        {retryingId === event.id
                                                            ? t(
                                                                  'admin.dashboard.webhooks.retrying',
                                                              )
                                                            : t(
                                                                  'admin.dashboard.webhooks.retry',
                                                              )}
                                                    </span>
                                                </Button>
                                            )}
                                            <span className="text-xs text-muted-foreground">
                                                {event.createdAt ?? '—'}
                                            </span>
                                        </div>
                                    </div>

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
