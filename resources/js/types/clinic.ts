/**
 * Clinic summary shared with every page (HandleInertiaRequests).
 */
export type ClinicSummary = {
    configured: boolean;
    logoUrl: string | null;
};

/**
 * Editable clinic data (clinic/edit page).
 */
export type ClinicData = {
    legal_name: string;
    trade_name: string;
    ruc: string;
    fiscal_address: string;
    ubigeo: string;
    phone: string | null;
    email: string | null;
    website: string | null;
};
