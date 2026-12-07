/**
 * Data contract of module 06 (rooms, chairs and equipment).
 */

export type ResourceBranchOption = { id: number; code: string; name: string };

export type KindOption = { value: string; label: string };

export type ResourceFilters = {
    branch_id: number;
    status: 'all' | 'active' | 'inactive';
};

/** Row of `rooms/index`. */
export type RoomListItem = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    is_active: boolean;
    chairs_count: number;
    /** Active chairs. */
    capacity: number;
    /** Not cancelled blocks of the room that have not ended yet. */
    current_blocks_count: number;
};

/** `room` prop of `rooms/form` (null when creating). */
export type RoomDetail = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    is_active: boolean;
    branch: ResourceBranchOption;
    capacity: number;
};

export type ChairItem = {
    id: number;
    code: string;
    name: string;
    notes: string | null;
    is_active: boolean;
    /** Civil date (YYYY-MM-DD) of the next maintenance, if recorded. */
    next_due_on: string | null;
};

export type ResourceBlockItem = {
    id: number;
    target: { type: 'room' | 'chair' | 'equipment'; label: string };
    kind: string;
    kind_label: string;
    /** UTC instants (ISO 8601). */
    starts_at: string;
    ends_at: string;
    reason: string | null;
    cancelled_at: string | null;
    /** Not cancelled and not ended yet. */
    is_current: boolean;
};

export type MaintenanceItem = {
    id: number;
    /** Name of the chair or equipment. */
    target: string;
    kind: string;
    kind_label: string;
    /** Civil dates (YYYY-MM-DD). */
    performed_on: string;
    next_due_on: string | null;
    description: string;
    provider: string | null;
    /** Decimal string (PEN), e.g. "150.00". */
    cost: string | null;
    author: string | null;
};

/** Row of `equipment/index`. */
export type EquipmentListItem = {
    id: number;
    code: string;
    name: string;
    kind: string;
    kind_label: string;
    serial_number: string | null;
    is_reservable: boolean;
    is_active: boolean;
    /** Name of the room where it is fixed (null when portable). */
    room: string | null;
    next_due_on: string | null;
};

/** `equipment` prop of `equipment/form` (null when creating). */
export type EquipmentDetail = {
    id: number;
    code: string;
    name: string;
    kind: string;
    kind_label: string;
    serial_number: string | null;
    is_reservable: boolean;
    is_active: boolean;
    notes: string | null;
    dental_room_id: number | null;
    branch: ResourceBranchOption;
    room: string | null;
};

/** Active room for the equipment form (filtered by branch on the page). */
export type RoomOption = {
    id: number;
    branch_id: number;
    code: string;
    name: string;
};
