import type { ScheduleInterval } from './branch';

export type StaffAssignmentOption = {
    id: number;
    name: string;
    isActive: boolean;
};
export type StaffDirectoryEntry = {
    id: number;
    name: string;
    jobTitle: string;
    isActive: boolean;
    isProfessional: boolean;
    copNumber: string | null;
    specialties: string[];
    branches: string[];
};
export type StaffDirectoryFilters = {
    search: string;
    status: 'all' | 'active' | 'inactive';
    kind: 'all' | 'professional' | 'employee';
    branchId: string;
};

export type StaffPagination = {
    data: StaffDirectoryEntry[];
    total: number;
    current_page: number;
    last_page: number;
};
export type StaffIndexProps = {
    staff: StaffPagination;
    filters: StaffDirectoryFilters;
    branches: { id: number; name: string }[];
    canCreate: boolean;
};
export type EmployeeData = {
    id: number;
    name: string;
    document_type: string;
    document_number: string;
    job_title: string;
    email: string | null;
    phone: string | null;
    hired_on: string | null;
    ended_on: string | null;
    user_id: number | null;
    branch_ids: number[];
    is_active: boolean;
    professional: {
        id: number;
        cop_number: string;
        specialty_ids: number[];
    } | null;
};
export type StaffAbsence = {
    id: number;
    kind: 'vacation' | 'leave' | 'other';
    starts_at: string;
    ends_at: string;
    reason: string | null;
    cancelled_at: string | null;
};
export type StaffDocument = {
    id: number;
    title: string;
    mime_type: string;
    size: number;
    created_at: string;
    archived_at: string | null;
};
export type StaffCommission = {
    id: number;
    branch_id: number;
    percentage: string;
    starts_on: string;
    ends_on: string | null;
};
export type StaffPageProps = {
    employeeData: EmployeeData | null;
    branches: StaffAssignmentOption[];
    specialties: StaffAssignmentOption[];
    accountChoices: { id: number; name: string; email: string }[];
    canLinkAccount: boolean;
    canUpdate: boolean;
    canChangeStatus: boolean;
    canManageAvailability: boolean;
    canViewDocuments: boolean;
    canManageDocuments: boolean;
    canViewCommissions: boolean;
    canManageCommissions: boolean;
    schedule: ScheduleInterval[];
    absences: StaffAbsence[];
    documents: StaffDocument[];
    commissions: StaffCommission[];
};
