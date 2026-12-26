import { Camera } from 'lucide-react';
import { cn } from '@/lib/utils';

export type UserAvatarSize = 'xs' | 'sm' | 'md' | 'lg' | 'xl' | '2xl';

type Props = {
    src?: string | null;
    thumbSrc?: string | null;
    name?: string | null;
    size?: UserAvatarSize;
    shape?: 'circle' | 'square';
    className?: string;
    editable?: boolean;
    eager?: boolean;
    onClick?: () => void;
    ariaLabel?: string;
};

const SIZE_MAP: Record<UserAvatarSize, string> = {
    xs: 'size-5 text-[9px]',
    sm: 'size-7 text-[11px]',
    md: 'size-9 text-xs',
    lg: 'size-12 text-sm',
    xl: 'size-16 text-lg',
    '2xl': 'size-20 text-xl',
};

const PIXEL_SIZE_MAP: Record<UserAvatarSize, number> = {
    xs: 20,
    sm: 28,
    md: 36,
    lg: 48,
    xl: 64,
    '2xl': 80,
};

function deriveOfficialThumbUrl(src?: string | null): string | null {
    if (!src || !src.includes('/official-photos/') || src.includes('_thumb.')) {
        return null;
    }
    return src.replace(/\.(webp|jpg|jpeg)$/i, '_thumb.$1');
}

function computeInitials(name?: string | null): string {
    const clean = (name ?? '').trim();
    if (!clean) return '?';
    const parts = clean.split(/\s+/).filter(Boolean);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

export function UserAvatar({
    src,
    thumbSrc,
    name,
    size = 'md',
    shape = 'circle',
    className,
    editable = false,
    eager = false,
    onClick,
    ariaLabel,
}: Props) {
    const initials = computeInitials(name);
    const radius = shape === 'square' ? 'rounded-xl' : 'rounded-full';
    const isInteractive = Boolean(onClick);
    const useThumb = size === 'xs' || size === 'sm' || size === 'md';
    const resolvedSrc = useThumb ? (thumbSrc ?? deriveOfficialThumbUrl(src) ?? src) : src;
    const px = PIXEL_SIZE_MAP[size];

    const inner = (
        <span
            className={cn(
                'relative inline-flex shrink-0 items-center justify-center overflow-hidden bg-primary/10 font-bold text-primary ring-1 ring-border select-none',
                SIZE_MAP[size],
                radius,
                isInteractive && 'group cursor-pointer transition-transform hover:scale-[1.02]',
                className,
            )}
            data-test="user-avatar"
        >
            {resolvedSrc ? (
                <img
                    src={resolvedSrc}
                    alt={name ?? 'Avatar'}
                    width={px}
                    height={px}
                    className="h-full w-full object-cover object-top"
                    loading={eager ? 'eager' : 'lazy'}
                    fetchPriority={eager ? 'high' : undefined}
                    decoding="async"
                />
            ) : (
                <span>{initials}</span>
            )}

            {editable && (
                <span
                    className={cn(
                        'absolute inset-0 flex items-center justify-center bg-black/45 text-white opacity-0 transition-opacity group-hover:opacity-100',
                        radius,
                    )}
                >
                    <Camera className={size === 'xl' || size === '2xl' ? 'size-5' : 'size-3.5'} />
                </span>
            )}
        </span>
    );

    if (isInteractive) {
        return (
            <button
                type="button"
                onClick={onClick}
                aria-label={ariaLabel ?? name ?? 'Update photo'}
                className="relative inline-flex shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-full"
            >
                {inner}
                {editable && (size === 'lg' || size === 'xl' || size === '2xl') && (
                    <span className="absolute -bottom-0.5 -end-0.5 flex size-6 items-center justify-center rounded-full border-2 border-white bg-primary text-primary-foreground shadow-xs">
                        <Camera className="size-3" />
                    </span>
                )}
            </button>
        );
    }

    return inner;
}
