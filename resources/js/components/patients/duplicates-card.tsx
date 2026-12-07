import { Link } from '@inertiajs/react';
import { GitMerge } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { show } from '@/routes/patients';
import { create as compare } from '@/routes/patients/merge';
import type { PatientSummary } from '@/types';

/**
 * Possible duplicates of the patient, for users who can merge. Merging is
 * never automatic: it opens a comparison that must be confirmed.
 */
export default function DuplicatesCard({
    patientId,
    duplicates,
}: {
    patientId: number;
    duplicates: PatientSummary[];
}) {
    const format = useRegionalFormat();

    return (
        <Card className="shadow-card">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 font-display text-lg">
                    <GitMerge
                        className="size-5 text-brand-secondary-strong"
                        aria-hidden="true"
                    />
                    Posibles duplicados
                </CardTitle>
                <CardDescription>
                    Registros con el mismo nombre, o con la misma fecha de
                    nacimiento, teléfono o correo y el mismo primer nombre. Al
                    fusionar se conserva esta ficha.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {duplicates.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No se encontraron registros parecidos.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {duplicates.map((duplicate) => (
                            <li
                                key={duplicate.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <div className="grid min-w-0 gap-0.5">
                                    <span className="flex flex-wrap items-center gap-2">
                                        <span className="font-mono text-xs text-muted-foreground">
                                            {duplicate.code}
                                        </span>
                                        <Link
                                            href={show(duplicate.id)}
                                            className="font-medium hover:underline"
                                        >
                                            {duplicate.name}
                                        </Link>
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {[
                                            duplicate.document ??
                                                'Sin documento',
                                            format.civilDate(
                                                duplicate.birth_date,
                                            ),
                                            duplicate.phone,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </div>
                                <Button asChild variant="outline" size="sm">
                                    <Link
                                        href={compare({
                                            patient: patientId,
                                            duplicate: duplicate.id,
                                        })}
                                    >
                                        Comparar y fusionar
                                    </Link>
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
