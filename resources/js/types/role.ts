/**
 * Data contract of the roles module (module 04). The backend computes every
 * permission flag; the interface only decides what to show.
 */

/** A permission of the catalog (App\Enums\Permission). */
export type PermissionCatalogItem = {
    /** Stored value, e.g. "branches.update". */
    value: string;
    label: string;
    description: string;
    /** Module name used to group the checkboxes, e.g. "Sucursales". */
    module: string;
    /** True when a role assigned for one branch grants it in that branch. */
    branchScopable: boolean;
    /** True when the viewer holds it globally and may grant it. */
    grantable: boolean;
};

/** Row of `roles/index`. */
export type RoleListItem = {
    id: number;
    /** Key of a predefined role (e.g. "owner"); null for custom roles. */
    key: string | null;
    name: string;
    description: string | null;
    is_system: boolean;
    /** The owner role can be neither edited nor deleted. */
    is_owner: boolean;
    permissions_count: number;
    /** Distinct users holding the role (any scope). */
    users_count: number;
};

/** `role` prop of `roles/form` (null when creating). */
export type RoleDetail = {
    id: number;
    key: string | null;
    name: string;
    description: string | null;
    is_system: boolean;
    is_owner: boolean;
    /** Permission values granted by the role. */
    permissions: string[];
    created_at: string | null;
    updated_at: string | null;
};

/** Who holds a role (`holders` prop of `roles/form`). */
export type RoleHolder = {
    assignment_id: number;
    user: { id: number; name: string; email: string; is_active: boolean };
    /** Null for a global assignment. */
    branch: {
        id: number;
        code: string;
        name: string;
        is_active: boolean;
    } | null;
};

/** A role held by an account (`roleAssignments` prop of `users/form`). */
export type UserRoleAssignment = {
    id: number;
    role: { id: number; key: string | null; name: string };
    /** Null for a global assignment (valid in every branch). */
    branch: {
        id: number;
        code: string;
        name: string;
        is_active: boolean;
    } | null;
    /**
     * False while the assignment cannot apply: the account is inactive or
     * unverified, or the branch is inactive or no longer accessible to it.
     * Show it as "Sin efecto".
     */
    effective: boolean;
    assigned_at: string | null;
    canRevoke: boolean;
};

/** A role the viewer may assign (`assignableRoles` prop of `users/form`). */
export type AssignableRole = {
    id: number;
    key: string | null;
    name: string;
    permissions_count: number;
    /**
     * Whether a branch assignment of this role grants anything today. When
     * false, a branch assignment is allowed but has no effect yet.
     */
    hasBranchScopablePermissions: boolean;
};

/** Branch where the account may receive a role (active and accessible). */
export type AssignmentBranch = {
    id: number;
    code: string;
    name: string;
};
