import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

type Props = {
    /** Classes for the square container (size, colors, radius). */
    className?: string;
    /** Classes for the provisional icon shown when there is no logo. */
    iconClassName?: string;
};

/**
 * The clinic logo configured in "Clínica", or the provisional mark when no
 * logo has been uploaded yet. Decorative: the clinic name is always shown
 * next to it.
 */
export default function ClinicLogo({ className, iconClassName }: Props) {
    const { clinic } = usePage().props;

    if (clinic.logoUrl) {
        return (
            <span
                className={cn(
                    'flex shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white',
                    className,
                )}
            >
                <img
                    src={clinic.logoUrl}
                    alt=""
                    className="size-full object-contain"
                />
            </span>
        );
    }

    return (
        <span
            className={cn(
                'flex shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground',
                className,
            )}
        >
            <AppLogoIcon className={cn('size-3/5', iconClassName)} />
        </span>
    );
}
