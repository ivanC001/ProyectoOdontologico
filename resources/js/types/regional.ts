/**
 * Regional presentation settings shared by the backend (config/regional.php).
 */
export type Regional = {
    /** BCP 47 locale used by Intl, e.g. "es-PE". */
    locale: string;
    /** IANA time zone used only for display, e.g. "America/Lima". */
    timezone: string;
    /** ISO 4217 currency code, e.g. "PEN". */
    currency: string;
    currencySymbol: string;
};
