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
