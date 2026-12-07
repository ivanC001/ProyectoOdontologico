import type { Auth } from '@/types/auth';
import type { BranchContext } from '@/types/branch';
import type { ClinicSummary } from '@/types/clinic';
import type { PatientSummary } from '@/types/patients';
import type { Regional } from '@/types/regional';
import type { FlashToast } from '@/types/ui';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        /** One-time data flashed by the backend (`Inertia::flash`). */
        flashDataType: {
            toast?: FlashToast;
            /** `patients.store`: similar patients to review before registering. */
            possibleDuplicates?: PatientSummary[];
        };
        sharedPageProps: {
            name: string;
            clinic: ClinicSummary;
            auth: Auth;
            branchContext: BranchContext | null;
            regional: Regional;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
