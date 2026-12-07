/**
 * Data contract of module 07 (patients). Identification and contact data
 * only: clinical data belongs to later modules.
 */

export type PatientOption = { value: string; label: string };

export type PatientOptions = {
    documentTypes: PatientOption[];
    sexes: PatientOption[];
    relationships: PatientOption[];
    channels: PatientOption[];
};

/** Row of `patients/index` and of the possible duplicates. */
export type PatientSummary = {
    id: number;
    code: string;
    /** "Pérez García, Ana Lucía". */
    name: string;
    /** Primary document, e.g. "DNI 12345678". */
    document: string | null;
    /** Civil date (YYYY-MM-DD). */
    birth_date: string;
    age: number;
    is_minor: boolean;
    phone: string | null;
    registered_branch: string | null;
    is_merged: boolean;
};

export type PatientFilters = {
    search: string;
    status: 'active' | 'merged';
};

export type PatientPagination = {
    data: PatientSummary[];
    total: number;
    current_page: number;
    last_page: number;
};

/** `patient` prop of `patients/form` (null when registering). */
export type PatientDetail = {
    id: number;
    code: string;
    given_names: string;
    paternal_surname: string;
    maternal_surname: string | null;
    full_name: string;
    birth_date: string;
    age: number;
    is_minor: boolean;
    sex: string | null;
    sex_label: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    address_reference: string | null;
    ubigeo: string | null;
    /** Authorized route of the photo (never a public file). */
    photo_url: string | null;
    registered_branch: { id: number; code: string; name: string } | null;
    created_at: string | null;
    /** Set when this record was merged into another one (read only). */
    merged_into: { id: number; code: string; name: string } | null;
    merged_at: string | null;
};

export type PatientIdentifierItem = {
    id: number;
    type: string;
    type_label: string;
    number: string;
    is_primary: boolean;
};

export type PatientContactItem = {
    id: number;
    name: string;
    relationship: string;
    phone: string;
    is_emergency: boolean;
};

export type PatientGuardianItem = {
    id: number;
    name: string;
    relationship: string;
    relationship_label: string;
    document_type: string | null;
    document_number: string | null;
    document_label: string | null;
    phone: string | null;
    email: string | null;
    is_primary: boolean;
};

export type PatientPreferences = {
    preferred_branch_id: number | null;
    contact_channel: string | null;
    accepts_reminders: boolean;
    accepts_marketing: boolean;
    /** Instant (UTC) when the marketing consent was given. */
    marketing_consent_at: string | null;
    notes: string | null;
    /** False while the defaults have never been saved. */
    saved: boolean;
};

export type PatientMergeItem = {
    id: number;
    source: { id: number; code: string; name: string };
    occurred_at: string;
    reason: string;
    performed_by: string | null;
};

/** Session branch where changes are recorded. */
export type PatientOperationBranch = {
    id: number;
    code: string;
    name: string;
    /** Whether the user holds patients.manage in this branch. */
    allowed: boolean;
};

export type PatientBranchOption = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
};

/** A record of the merge comparison (`patients/merge`). */
export type PatientComparison = PatientSummary & {
    full_name: string;
    sex: string | null;
    email: string | null;
    address: string | null;
    address_reference: string | null;
    ubigeo: string | null;
    has_photo: boolean;
    created_at: string | null;
    identifiers: string[];
    contacts_count: number;
    guardians_count: number;
};
