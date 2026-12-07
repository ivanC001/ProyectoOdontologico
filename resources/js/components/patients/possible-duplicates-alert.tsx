import { TriangleAlert } from 'lucide-react';
import CheckboxField from '@/components/patients/checkbox-field';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { show } from '@/routes/patients';
import type { PatientSummary } from '@/types';

/**
 * Similar patients found when registering. Must be rendered inside the
 * registration <Form>: the checkbox sends confirm_duplicates.
 */
export default function PossibleDuplicatesAlert({
    duplicates,
    error,
}: {
    duplicates: PatientSummary[];
    error?: string;
}) {
    const format = useRegionalFormat();

    return (
        <Alert className="border-warning/40 bg-warning-soft [&>svg]:text-warning">
            <TriangleAlert aria-hidden="true" />
            <AlertTitle>¿Ya está registrado?</AlertTitle>
            <AlertDescription className="grid gap-3">
                <p>
                    Encontramos pacientes con datos parecidos. Ábrelos (se abren
                    en otra pestaña) y, si es la misma persona, usa su ficha en
                    lugar de registrar una nueva.
                </p>
                <ul className="grid gap-1.5">
                    {duplicates.map((duplicate) => (
                        <li key={duplicate.id} className="text-sm">
                            <a
                                href={show.url(duplicate.id)}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-medium text-foreground underline underline-offset-2"
                            >
                                {duplicate.code} · {duplicate.name}
                                <span className="sr-only">
                                    {' '}
                                    (se abre en otra pestaña)
                                </span>
                            </a>
                            <span className="text-muted-foreground">
                                {' '}
                                ·{' '}
                                {[
                                    duplicate.document ?? 'Sin documento',
                                    format.civilDate(duplicate.birth_date),
                                    duplicate.phone,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </span>
                        </li>
                    ))}
                </ul>
                <CheckboxField
                    id="confirm_duplicates"
                    name="confirm_duplicates"
                    label="Revisé la lista y es un paciente distinto"
                    error={error}
                />
            </AlertDescription>
        </Alert>
    );
}
