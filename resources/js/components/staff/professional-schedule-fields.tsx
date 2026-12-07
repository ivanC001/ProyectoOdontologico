import { Info } from 'lucide-react';
import InputError from '@/components/input-error';
import WeeklyScheduleEditor from '@/components/shared/weekly-schedule-editor';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { ScheduleInterval } from '@/types';

type Props = {
    branchName: string;
    initial: ScheduleInterval[];
    name?: string;
    errors?: Record<string, string | undefined>;
    disabled?: boolean;
};

export default function ProfessionalScheduleFields({
    branchName,
    initial,
    name = 'schedule',
    errors = {},
    disabled = false,
}: Props) {
    return (
        <Card className="min-w-0">
            <CardHeader>
                <CardTitle className="font-display text-lg">
                    Horario en {branchName}
                </CardTitle>
                <CardDescription>
                    Horario semanal del profesional para esta sucursal.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid min-w-0 gap-5 [color-scheme:light] dark:[color-scheme:dark]">
                <Alert role="note">
                    <Info aria-hidden="true" />
                    <AlertTitle>Disponibilidad de atención</AlertTitle>
                    <AlertDescription>
                        Los horarios deben respetar la atención de la sucursal y
                        las asignaciones en otras sedes. Las ausencias se
                        registran por separado.
                    </AlertDescription>
                </Alert>
                <InputError message={errors[name]} />
                <WeeklyScheduleEditor
                    name={name}
                    initial={initial}
                    errors={errors}
                    disabled={disabled}
                />
            </CardContent>
        </Card>
    );
}
