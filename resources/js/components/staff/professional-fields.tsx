import { useId } from 'react';
import AssignmentFields from '@/components/staff/assignment-fields';
import type { StaffAssignmentOption } from '@/components/staff/assignment-fields';
import FormField from '@/components/shared/form-field';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Props = {
    copNumber?: string;
    specialties: StaffAssignmentOption[];
    selectedSpecialtyIds: number[];
    errors?: Record<string, string | undefined>;
    disabled?: boolean;
};

export default function ProfessionalFields({
    copNumber,
    specialties,
    selectedSpecialtyIds,
    errors = {},
    disabled = false,
}: Props) {
    const prefix = useId();
    const specialtyError = Object.entries(errors).find(
        ([key, message]) => key.startsWith('specialty_ids.') && message,
    )?.[1];
    return (
        <div className="grid min-w-0 gap-6">
            <fieldset disabled={disabled}>
                <legend className="sr-only">Datos odontológicos</legend>
                <Card>
                    <CardHeader>
                        <CardTitle className="font-display text-lg">
                            Datos odontológicos
                        </CardTitle>
                        <CardDescription>
                            Información del profesional. Registrar el COP no
                            verifica su habilitación.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <FormField
                            id={`${prefix}-cop`}
                            label="Número de COP"
                            error={errors.cop_number}
                            hint="Colegio Odontológico del Perú. Conserva los ceros iniciales."
                            className="max-w-sm content-start"
                        >
                            {(control) => (
                                <Input
                                    {...control}
                                    name="cop_number"
                                    defaultValue={copNumber}
                                    required
                                    inputMode="numeric"
                                    autoComplete="off"
                                    className="min-h-11"
                                />
                            )}
                        </FormField>
                    </CardContent>
                </Card>
            </fieldset>
            <AssignmentFields
                title="Especialidades"
                description="Selecciona únicamente las especialidades registradas del profesional."
                name="specialty_ids"
                options={specialties}
                selectedIds={selectedSpecialtyIds}
                error={errors.specialty_ids ?? specialtyError}
                disabled={disabled}
                emptyMessage="Aún no hay especialidades disponibles."
            />
        </div>
    );
}
