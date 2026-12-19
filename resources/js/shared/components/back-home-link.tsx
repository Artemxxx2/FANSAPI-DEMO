import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { cn } from '@/lib/utils';

interface BackHomeLinkProps {
    href?: string;
    label?: string;
    className?: string;
}

export function BackHomeLink({
    href = '/',
    label = 'Home',
    className,
}: BackHomeLinkProps) {
    return (
        <Link
            href={href}
            className={cn(
                'inline-flex items-center gap-2 rounded-full border border-border bg-card/80 px-3.5 py-1.5 text-xs font-medium text-muted-foreground shadow-xs backdrop-blur-xs transition-colors hover:text-foreground',
                className,
            )}
        >
            <ArrowLeft className="size-3.5" />
            <span>{label}</span>
        </Link>
    );
}
