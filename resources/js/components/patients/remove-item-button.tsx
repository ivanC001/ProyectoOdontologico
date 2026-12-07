import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import { Button } from '@/components/ui/button';

type Props = {
    /** Wayfinder URL of the DELETE route. */
    url: string;
    /** Accessible name of the icon button, e.g. "Eliminar DNI 12345678". */
    label: string;
    title: string;
    description: string;
};

/**
 * Icon button that removes an item of the patient file after confirmation.
 */
export default function RemoveItemButton({
    url,
    label,
    title,
    description,
}: Props) {
    const [busy, setBusy] = useState(false);

    return (
        <ConfirmDialog
            trigger={
                <Button variant="ghost" size="sm" aria-label={label}>
                    <Trash2 aria-hidden="true" />
                </Button>
            }
            title={title}
            description={description}
            confirmLabel="Eliminar"
            cancelLabel="Conservar"
            destructive
            processing={busy}
            onConfirm={(close) =>
                router.delete(url, {
                    preserveScroll: true,
                    onStart: () => setBusy(true),
                    onFinish: () => {
                        setBusy(false);
                        close();
                    },
                })
            }
        />
    );
}
