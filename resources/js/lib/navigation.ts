import {
    Activity,
    ArrowLeftRight,
    Bell,
    Building2,
    CalendarDays,
    ChartColumn,
    ClipboardList,
    Calculator,
    ConciergeBell,
    Contact,
    CreditCard,
    DoorOpen,
    FileHeart,
    FileText,
    Gauge,
    IdCard,
    LayoutDashboard,
    MapPinned,
    Package,
    Receipt,
    ScrollText,
    Settings,
    ShieldCheck,
    ShoppingCart,
    Smile,
    Stethoscope,
    UserRound,
    Users,
    Wallet,
    Warehouse,
    Wrench,
} from 'lucide-react';
import { dashboard } from '@/routes';
import { index as auditIndex } from '@/routes/audit';
import { index as branchesIndex } from '@/routes/branches';
import { edit as editClinic } from '@/routes/clinic';
import { index as equipmentIndex } from '@/routes/equipment';
import { index as patientsIndex } from '@/routes/patients';
import { index as rolesIndex } from '@/routes/roles';
import { index as roomsIndex } from '@/routes/rooms';
import { index as staffIndex } from '@/routes/staff';
import { index as usersIndex } from '@/routes/users';
import type { NavGroup } from '@/types';

/**
 * Administrative navigation. Only modules that already exist define `href`;
 * the rest are shown as "Próximamente" and are not links.
 *
 * When a module is implemented, add its Wayfinder route here (TypeScript will
 * fail the build if the route does not exist).
 */
export const adminNavigation: NavGroup[] = [
    {
        label: 'General',
        items: [
            { title: 'Dashboard', icon: LayoutDashboard, href: dashboard() },
        ],
    },
    {
        label: 'Administración',
        items: [
            { title: 'Clínica', icon: Building2, href: editClinic() },
            { title: 'Sucursales', icon: MapPinned, href: branchesIndex() },
            {
                title: 'Usuarios',
                icon: Users,
                href: usersIndex(),
                can: 'manageUsers',
            },
            {
                title: 'Roles y permisos',
                icon: ShieldCheck,
                href: rolesIndex(),
                can: 'manageRoles',
            },
        ],
    },
    {
        label: 'Operaciones',
        items: [
            {
                title: 'Personal',
                icon: IdCard,
                href: staffIndex(),
                can: 'viewStaff',
            },
            {
                title: 'Profesionales',
                icon: Stethoscope,
                href: staffIndex({ query: { kind: 'professional' } }),
                can: 'viewStaff',
            },
            {
                title: 'Consultorios',
                icon: DoorOpen,
                href: roomsIndex(),
                can: 'viewResources',
            },
            {
                title: 'Equipos',
                icon: Wrench,
                href: equipmentIndex(),
                can: 'viewResources',
            },
            {
                title: 'Pacientes',
                icon: UserRound,
                href: patientsIndex(),
                can: 'viewPatients',
            },
            { title: 'Agenda', icon: CalendarDays },
            { title: 'Recepción', icon: ConciergeBell },
        ],
    },
    {
        label: 'Clínica',
        items: [
            { title: 'Historias clínicas', icon: FileHeart },
            { title: 'Odontograma', icon: Smile },
            { title: 'Periodontograma', icon: Activity },
            { title: 'Tratamientos', icon: ClipboardList },
            { title: 'Documentos clínicos', icon: FileText },
        ],
    },
    {
        label: 'Finanzas',
        items: [
            { title: 'Presupuestos', icon: Calculator },
            { title: 'Caja', icon: Wallet },
            { title: 'Pagos', icon: CreditCard },
            { title: 'Facturación', icon: Receipt },
        ],
    },
    {
        label: 'Inventario',
        items: [
            { title: 'Productos', icon: Package },
            { title: 'Almacenes', icon: Warehouse },
            { title: 'Compras', icon: ShoppingCart },
            { title: 'Transferencias', icon: ArrowLeftRight },
        ],
    },
    {
        label: 'Comunicaciones',
        items: [
            { title: 'Notificaciones', icon: Bell },
            { title: 'CRM', icon: Contact },
        ],
    },
    {
        label: 'Reportes',
        items: [
            { title: 'Indicadores', icon: Gauge },
            { title: 'Reportes', icon: ChartColumn },
        ],
    },
    {
        label: 'Sistema',
        items: [
            { title: 'Configuración', icon: Settings },
            {
                title: 'Auditoría',
                icon: ScrollText,
                href: auditIndex(),
                can: 'viewAudit',
            },
        ],
    },
];
