/**
 * Data contract of the audit log viewer (module 04, `audit/index`).
 */

export type AuditLogEntry = {
    id: number;
    /** UTC instant (ISO 8601); show it with useRegionalFormat().dateTime. */
    occurred_at: string;
    /** Event value, e.g. "role.assigned". */
    event: string;
    /** Spanish label of the event. */
    event_label: string;
    /** Null for console operations. */
    actor: { id: number; name: string; email: string } | null;
    /** Branch affected by the event, if any. */
    branch: { id: number; code: string; name: string } | null;
    /** Audited record; label is null when it no longer exists. */
    subject: { type: string; id: number | null; label: string | null } | null;
    /** Whitelisted attributes before and after the change (never secrets). */
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip: string | null;
    user_agent: string | null;
    request_id: string | null;
};

/** Laravel cursor paginator as serialized by Inertia. */
export type CursorPaginated<T> = {
    data: T[];
    path: string;
    per_page: number;
    next_cursor: string | null;
    next_page_url: string | null;
    prev_cursor: string | null;
    prev_page_url: string | null;
};

/** Current filters (civil dates in America/Lima, `YYYY-MM-DD`). */
export type AuditFilters = {
    from: string | null;
    to: string | null;
    actor_id: number | null;
    event: string | null;
};

export type AuditEventOption = { value: string; label: string };

export type AuditActorOption = { id: number; name: string; email: string };
