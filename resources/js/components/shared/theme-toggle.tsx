import type { LucideIcon } from 'lucide-react';
import { Check, Monitor, Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';

const options: { value: Appearance; label: string; icon: LucideIcon }[] = [
    { value: 'light', label: 'Claro', icon: Sun },
    { value: 'dark', label: 'Oscuro', icon: Moon },
    { value: 'system', label: 'Según el sistema', icon: Monitor },
];

/**
 * Light / dark / system theme selector. The preference is persisted by
 * useAppearance (localStorage + cookie, so the server renders it too).
 *
 * The trigger icon is switched with CSS (`dark:`) instead of React state:
 * the server cannot know the OS theme, so state-based icons would cause a
 * hydration mismatch with SSR.
 */
export default function ThemeToggle() {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Cambiar tema de color"
                    data-test="theme-toggle"
                >
                    <Sun className="size-5 dark:hidden" aria-hidden="true" />
                    <Moon
                        className="hidden size-5 dark:block"
                        aria-hidden="true"
                    />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-48">
                <DropdownMenuLabel>Tema</DropdownMenuLabel>
                <DropdownMenuSeparator />
                {options.map(({ value, label, icon: Icon }) => (
                    <DropdownMenuItem
                        key={value}
                        onSelect={() => updateAppearance(value)}
                        aria-checked={appearance === value}
                        role="menuitemradio"
                    >
                        <Icon className="size-4" aria-hidden="true" />
                        <span className="flex-1">{label}</span>
                        {appearance === value && (
                            <Check className="size-4" aria-hidden="true" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
