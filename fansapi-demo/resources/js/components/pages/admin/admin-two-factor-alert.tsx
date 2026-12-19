import { Link } from '@inertiajs/react';
import { AlertTriangle, ShieldAlert } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n';

export function AdminTwoFactorAlert() {
    const { t } = useTranslation();

    return (
        <Alert className="flex flex-wrap items-center justify-between gap-4 border-amber-500/40 bg-amber-500/10 text-amber-900 dark:text-amber-200">
            <div className="flex items-start gap-3">
                <AlertTriangle className="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                <div>
                    <AlertTitle className="font-semibold">
                        {t('admin.dashboard.twoFactorAlert.title')}
                    </AlertTitle>
                    <AlertDescription className="text-amber-800/90 dark:text-amber-200/80">
                        {t('admin.dashboard.twoFactorAlert.description')}
                    </AlertDescription>
                </div>
            </div>

            <Button asChild size="sm" variant="outline" className="shrink-0">
                <Link href="/admin/two-factor">
                    <ShieldAlert className="size-4" />
                    <span>{t('admin.dashboard.twoFactorAlert.cta')}</span>
                </Link>
            </Button>
        </Alert>
    );
}
