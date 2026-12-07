import { useId } from 'react';
import FormField from '@/components/shared/form-field';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';

/** Local form values; field names remain proposals until the backend agrees. */
export type EmployeeFieldsValue = {
    name: string;
    document_type: string;
    document_number: string;
    job_title: string;
    email: string;
    phone: string;
    hired_on: string;
    ended_on: string;
};

type Props = {
    initial?: Partial<EmployeeFieldsValue>;
    errors?: Record<string, string | undefined>;
    disabled?: boolean;
};

export default function EmployeeFields({
    initial = {},
    errors = {},
    disabled = false,
}: Props) {
    const prefix = useId();
    return (
        <fieldset
            disabled={disabled}
            className="min-w-0 [color-scheme:light] dark:[color-scheme:dark]"
        >
            <legend className="sr-only">Ficha laboral</legend>
            <Card>
                <CardHeader>
                    <CardTitle className="font-display text-lg">
                        Ficha laboral
                    </CardTitle>
                    <CardDescription>
                        Datos de identificación y contacto del personal.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid items-start gap-6 sm:grid-cols-2">
                    <FormField
                        id={`${prefix}-name`}
                        label="Nombre completo"
                        error={errors.name}
                        className="content-start sm:col-span-2"
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="name"
                                defaultValue={initial.name}
                                required
                                maxLength={255}
                                autoComplete="off"
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                    <FormField
                        id={`${prefix}-document-type`}
                        label="Tipo de documento"
                        error={errors.document_type}
                        className="content-start"
                    >
                        {(control) => (
                            <select
                                {...control}
                                name="document_type"
                                defaultValue={initial.document_type ?? ''}
                                required
                                className="min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <option value="" disabled>
                                    Selecciona un tipo
                                </option>
                                <option value="dni">DNI</option>
                                <option value="ce">Carné de extranjería</option>
                                <option value="passport">Pasaporte</option>
                            </select>
                        )}
                    </FormField>
                    <FormField
                        id={`${prefix}-document-number`}
                        label="Número de documento"
                        error={errors.document_number}
                        className="content-start"
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="document_number"
                                defaultValue={initial.document_number}
                                required
                                autoComplete="off"
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                    <FormField
                        id={`${prefix}-job-title`}
                        label="Cargo"
                        error={errors.job_title}
                        className="content-start sm:col-span-2"
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="job_title"
                                defaultValue={initial.job_title}
                                required
                                autoComplete="off"
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                    <FormField
                        id={`${prefix}-email`}
                        label="Correo electrónico (opcional)"
                        error={errors.email}
                        className="content-start"
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="email"
                                type="email"
                                defaultValue={initial.email}
                                autoComplete="off"
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                    <FormField
                        id={`${prefix}-phone`}
                        label="Teléfono (opcional)"
                        error={errors.phone}
                        className="content-start"
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="phone"
                                type="tel"
                                defaultValue={initial.phone}
                                autoComplete="off"
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                    <FormField
                        id={`${prefix}-hired-on`}
                        label="Fecha de ingreso (opcional)"
                        error={errors.hired_on}
                        className="content-start"
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="hired_on"
                                type="date"
                                defaultValue={initial.hired_on}
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                    <FormField
                        id={`${prefix}-ended-on`}
                        label="Fecha de cese (opcional)"
                        error={errors.ended_on}
                        hint="La fecha de cese no elimina el historial."
                        className="content-start"
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="ended_on"
                                type="date"
                                defaultValue={initial.ended_on}
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                </CardContent>
            </Card>
        </fieldset>
    );
}
