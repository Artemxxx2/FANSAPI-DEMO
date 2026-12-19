import { Link, router } from '@inertiajs/react';
import { ArrowLeft, LogOut, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n';
import { LanguageSwitcher } from '@/shared/components/language-switcher';
import type { AdminInfo } from './types';

interface AdminHeaderProps {
    admin: AdminInfo;
}

export function AdminHeader({ admin }: AdminHeaderProps) {
    const { t } = useTranslation();

    function handleLogout() {
        router.post('/admin/logout');
    }

    return (
        <header className="border-b border-border bg-card">
            <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-4">
                <div className="flex items-center gap-4">
                    <Link
                        href="/"
                        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        <span>{t('admin.home')}</span>
                    </Link>
                    <div className="h-4 w-px bg-border" />
                    <h1 className="text-lg font-semibold">
                        {t('admin.dashboard.title')}
                    </h1>
                </div>

                <div className="flex items-center gap-3">
                    <LanguageSwitcher />
                    <Link href="/admin/two-factor">
                        <Badge
                            variant="secondary"
                            className="cursor-pointer gap-1.5 hover:bg-secondary/80"
                        >
                            <ShieldCheck className="size-3.5" />
                            <span>
                                {admin.email}
                                {admin.hasTwoFactor ? ' · 2FA' : ''}
                            </span>
                        </Badge>
                    </Link>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={handleLogout}
                        className="cursor-pointer"
                    >
                        <LogOut className="size-4" />
                        <span>{t('admin.dashboard.logout')}</span>
                    </Button>
                </div>
            </div>
        </header>
    );
}
