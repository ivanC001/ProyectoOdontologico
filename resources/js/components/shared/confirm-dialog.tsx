import type { ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    /** Element that opens the dialog (rendered with asChild). */
    trigger: ReactNode;
    title: string;
    description: ReactNode;
    confirmLabel: string;
    /** Label of the button that closes without acting (default "Cancelar"). */
    cancelLabel?: string;
    destructive?: boolean;
    processing?: boolean;
    /** Receives a callback that closes the dialog. */
    onConfirm: (close: () => void) => void;
};

/**
 * Confirmation step for actions with relevant consequences.
 */
export default function ConfirmDialog({
    trigger,
    title,
    description,
    confirmLabel,
    cancelLabel = 'Cancelar',
    destructive = false,
    processing = false,
    onConfirm,
}: Props) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{cancelLabel}</Button>
                    </DialogClose>
                    <Button
                        variant={destructive ? 'destructive' : 'default'}
                        disabled={processing}
                        onClick={() => onConfirm(() => setOpen(false))}
                    >
                        {processing && <Spinner />}
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
