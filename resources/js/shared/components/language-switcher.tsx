import { Languages } from 'lucide-react';
import { SUPPORTED_LOCALES, useTranslation } from '@/i18n';
import { cn } from '@/lib/utils';

export function LanguageSwitcher({ className }: { className?: string }) {
    const { locale, setLocale, t } = useTranslation();

    return (
        <div
            role="group"
            aria-label={t('common.language')}
            className={cn(
                'inline-flex items-center gap-1 rounded-full border border-border bg-card/80 p-1 shadow-xs backdrop-blur-xs',
                className,
            )}
        >
            <span className="flex items-center pr-1 pl-2 text-muted-foreground">
                <Languages className="size-3.5" />
            </span>

            {SUPPORTED_LOCALES.map((item) => {
                const isActive = item.code === locale;

                return (
                    <button
                        key={item.code}
                        type="button"
                        onClick={() => setLocale(item.code)}
                        aria-pressed={isActive}
                        title={item.nativeName}
                        className={cn(
                            'cursor-pointer rounded-full px-2.5 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                            isActive
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {item.label}
                    </button>
                );
            })}
        </div>
    );
}
