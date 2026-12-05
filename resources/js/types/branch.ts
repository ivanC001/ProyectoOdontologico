/**
 * Weekly opening interval (local civil time, HH:MM). ISO weekday:
 * 1 = lunes … 7 = domingo.
 */
export type ScheduleInterval = {
    weekday: number;
    opens_at: string;
    closes_at: string;
};

export type BranchListItem = {
    id: number;
    code: string;
    name: string;
    is_main: boolean;
    is_active: boolean;
    address: string;
    ubigeo: string;
    phone: string | null;
    uses_clinic_schedule: boolean;
};

export type BranchDetail = BranchListItem & {
    email: string | null;
};

export type BranchOption = {
    id: number;
    code: string;
    name: string;
};

/** Branch selector data shared with every authenticated page. */
export type BranchContext = {
    current: BranchOption | null;
    available: (BranchOption & { is_main: boolean })[];
};
