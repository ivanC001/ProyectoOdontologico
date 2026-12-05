import type { Auth } from '@/types/auth';
import type { ClinicSummary } from '@/types/clinic';
import type { Regional } from '@/types/regional';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            clinic: ClinicSummary;
            auth: Auth;
            regional: Regional;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
