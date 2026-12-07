import { Power } from 'lucide-react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import { Button } from '@/components/ui/button';

type Props = {
    name: string;
    isActive: boolean;
    canChangeStatus: boolean;
    processing?: boolean;
    onConfirm: (close: () => void) => void;
};

/** The caller closes only after a successful server response. */
export default function StaffStatusAction({
    name,
    isActive,
    canChangeStatus,
    processing = false,
    onConfirm,
}: Props) {
    if (!canChangeStatus) return null;
    return (
        <ConfirmDialog
            trigger={
                <Button
                    type="button"
                    variant="outline"
                    disabled={processing}
                    className="min-h-11"
                >
                    <Power aria-hidden="true" />
                    {isActive ? 'Desactivar' : 'Activar'}
                </Button>
            }
            title={
                isActive
                    ? `¿Desactivar la ficha de ${name}?`
                    : `¿Activar la ficha de ${name}?`
            }
            description={
                isActive
                    ? 'Se conservará su historial. Si la persona tiene un perfil odontológico, no podrá recibir nuevas atenciones mientras esté inactiva. Esto no cancela citas existentes ni modifica su cuenta de acceso.'
                    : 'El personal volverá a estar activo. Antes de asignar atenciones, revisa sus sucursales, horarios y ausencias.'
            }
            confirmLabel={isActive ? 'Desactivar ficha' : 'Activar ficha'}
            destructive={isActive}
            processing={processing}
            onConfirm={onConfirm}
        />
    );
}
