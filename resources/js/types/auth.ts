/**
 * Authenticated user as shared by HandleInertiaRequests. Only the fields
 * required by the interface are sent to the browser.
 */
export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
};

/**
 * UI hints computed by the backend policies. They only decide what the
 * interface shows; the backend always enforces authorization.
 */
export type Abilities = {
    manageClinic: boolean;
    manageBranches: boolean;
    manageUsers: boolean;
    /** Can see the roles module (permission roles.view). */
    manageRoles: boolean;
    /** Can see the audit log (permission audit.view). */
    viewAudit: boolean;
    /** Can see the staff directory (permission staff.view or staff.manage). */
    viewStaff: boolean;
    /** Can see rooms and equipment (permission resources.view or resources.manage). */
    viewResources: boolean;
    /** Can see the patient registry (permission patients.view or patients.manage). */
    viewPatients: boolean;
};

/** Staff account as listed in the users module. */
export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    email_verified: boolean;
    pending_invitation: boolean;
    two_factor_enabled: boolean;
    all_branches: boolean;
    last_login_at: string | null;
};

export type ManagedUserListItem = ManagedUser & {
    branches_count: number;
};

export type ManagedUserDetail = ManagedUser & {
    branch_ids: number[];
    created_at: string | null;
    is_self: boolean;
};

export type Auth = {
    user: User;
    can: Abilities;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
