import { operationTabs } from './Pages/Workspace/Operations/navigation'
import { searchText } from './Pages/Workspace/types'
import { organizationTab, organizationTitles } from './Pages/Identity/Organization/organization'
import {
    Archive, Bell, BookOpenCheck, Building2, CalendarDays, ChartNoAxesCombined, ClipboardCheck,
    ContactRound, FileCheck2, FileSignature, FileSpreadsheet, History, KeyRound,
    Landmark, LayoutDashboard, Library, ListChecks, MessageSquareText, Network,
    Plug, ScrollText, ShieldAlert, ShieldCheck, Target, UserRoundCheck, UsersRound,
    Workflow, type LucideIcon,
} from 'lucide-vue-next'

export type NavigationAccess = { nav: string[]; roles: string[]; inventoryTypes: string[]; sgsiGroup?: string | null }
type Item = { label: string; href: string; icon: LucideIcon }
type Group = { label: string; icon?: LucideIcon; items: Item[] }

const partners: Record<string, [string, LucideIcon, string]> = {
    suppliers: ['Proveedores', Building2, 'contracts'],
    clients: ['Clientes', ContactRound, 'integrations'],
    contracts: ['Contratos', FileSignature, 'contracts'],
    integrations: ['Integraciones', Plug, 'integrations'],
}

export function inventorySections(tab: string, types: string[]) {
    if (Object.hasOwn(partners, tab)) {
        return Object.keys(partners).filter(key => types.includes(partners[key][2]))
    }
    return [...['assets','services','processes'].filter(key => types.includes(key)), 'dependencias']
}

export function navigation(access: NavigationAccess): Group[] {
    const allowed = (path: string) => access.nav.includes(path)
    const admin = allowed('/organizacion')
    const functional = admin && access.roles.includes('oficial')
    const item = (label: string, href: string, icon: LucideIcon, visible = allowed(href)) =>
        visible ? [{ label, href, icon }] : []

    return [
        {label:'', items:[
            ...item('Resumen','/',LayoutDashboard),
            ...item('Mi trabajo','/mi-trabajo',CalendarDays),
            ...item('Bandeja','/bandeja',Bell),
            ...item('Acciones','/acciones',ClipboardCheck),
            ...item('Comunicaciones','/comunicaciones',MessageSquareText),
            ...item('Mis accesos','/accesos',KeyRound,!admin && allowed('/accesos')),
        ]},
        {label:'Cumplimiento', icon:ShieldCheck, items:[
            ...item('Controles','/controles',BookOpenCheck),
            ...item('Evidencias','/evidencias',FileCheck2),
            ...item('Biblioteca','/evidencias?view=lecturas',Library,allowed('/evidencias')),
            ...item('Revisión documental','/revision-documental',FileSignature,allowed('/revision-documental') && !allowed('/evidencias')),
            ...item('Auditorías','/auditorias',ScrollText),
        ]},
        {label:'Activos y riesgos', icon:ChartNoAxesCombined, items:[
            ...item('Inventario','/inventario',Archive),
            ...item('Riesgos','/riesgos',ChartNoAxesCombined),
            ...item('Relaciones y eficacia','/operaciones',Workflow),
            ...item('Continuidad','/continuidad',ShieldCheck),
            ...item('Incidentes','/incidentes',ShieldAlert),
        ]},
        {label:'Terceros', icon:ContactRound, items:[
            ...inventorySections('suppliers',access.inventoryTypes).flatMap(key =>
                item(partners[key][0],'/inventario?tab='+key,partners[key][1],allowed('/inventario'))),
            ...item('Debida diligencia','/terceros',ListChecks),
        ]},
        {label:'Organización', icon:Network, items:[
            ...item(organizationTitles.personas,'/organizacion?tab=personas',UsersRound,admin),
            ...item(organizationTitles.empresas,'/organizacion?tab=empresas',Building2,admin),
            ...item(organizationTitles.catalogos,'/organizacion?tab=catalogos',Network,functional),
            ...item(organizationTitles.asignaciones,'/organizacion?tab=asignaciones',UserRoundCheck,functional),
            ...item(organizationTitles.raci,'/organizacion?tab=raci',Workflow,functional),
            ...item('Capacitación','/capacitacion',BookOpenCheck),
            ...item('Accesos','/accesos',KeyRound,admin && allowed('/accesos')),
        ]},
        {label:'Gobierno', icon:Landmark, items:[
            ...item('Revisión de dirección','/revision-direccion',ScrollText),
            ...item('Cambios','/cambios',Workflow),
            ...item('Privacidad','/privacidad',KeyRound),
            ...item('Comité','/comite',Landmark),
            ...item('Indicadores','/?view=indicadores',Target),
            ...item('Bitácora','/bitacora',History),
        ]},
        {label:'', items:[
            ...item('Excel','/intercambio',FileSpreadsheet),
            ...item('Incorporar SGSI','/incorporacion',Archive),
            ...item('Asistencia local','/asistencia-local',Plug),
        ]},
    ].filter(group => group.items.length > 0)
}

export function selectedDestination(url: string, nav?: string[]) {
    const {pathname, searchParams: params} = new URL(url,'https://tayka.local')
    const view = params.get('view')
    const tab = params.get('tab') ?? ''
    if (pathname === '/' && view === 'indicadores') return '/?view=indicadores'
    if (pathname === '/revision-documental' && (!nav || nav.includes('/evidencias'))) return '/evidencias?view=lecturas'
    if (pathname === '/evidencias' && !params.has('request_id') && !params.has('decision_id')
        && (view === 'lecturas' || view === 'documentos' || view === 'plantillas')) return '/evidencias?view=lecturas'
    if (pathname === '/inventario') {
        const type = params.get('impact')?.split(':')[0] ?? tab
        if (Object.hasOwn(partners,type)) return '/inventario?tab=' + type
    }
    if (pathname === '/organizacion') {
        const section = organizationTab(params, true)
        return '/organizacion?tab=' + (section === 'reasignacion' ? 'raci' : section)
    }
    if (pathname.startsWith('/controles/')) return '/controles'
    return pathname
}

const aliases: Record<string, string> = {
    '/organizacion?tab=reasignacion':'Vacantes pendientes sin titular',
    '/perfil?tab=seguridad':'Contraseña verificación en dos pasos 2FA',
    '/perfil?tab=conexiones':'MCP ChatGPT Claude asistentes',
    '/asistencia-local':'ChatGPT Desktop Codex CLI Claude Code MCP instalar conector',
    '/bandeja':'Avisos notificaciones',
    '/organizacion?tab=raci':'Matriz RACI',
    '/organizacion?tab=catalogos':'Funciones',
    '/controles':'Madurez GAP aplicabilidad',
    '/mi-trabajo':'Agenda calendario tareas',
    '/organizacion?tab=personas':'Nómina usuarios colaboradores',
    '/capacitacion':'Capacitaciones cursos formación certificados',
    '/perfil':'Datos personales foto',
    '/evidencias?view=lecturas':'Mis lecturas',
    '/evidencias?view=documentos':'Políticas procedimientos anexos',
    '/inventario?tab=assets':'Bienes activos',
}

export function findDestinations(access: NavigationAccess, term: string) {
    const query = searchText(term.trim())
    if (query.length < 2) return []
    const items = navigation(access).flatMap(group => group.items.map(item => ({ ...item, area:group.label })))
    if (items.some(item => item.href === '/organizacion?tab=raci')) {
        items.push({ label:'Reasignar responsabilidades', area:'Organización', href:'/organizacion?tab=reasignacion', icon:UserRoundCheck })
    }
    if (access.nav.includes('/operaciones')) {
        for (const [tab, label] of Object.entries(operationTabs)) {
            items.push({ label, area:'Relaciones y eficacia', href:'/operaciones?tab='+tab, icon:Workflow })
        }
    }
    if (access.nav.includes('/inventario')) {
        const labels: Record<string, string> = { assets:'Activos', services:'Servicios', processes:'Procesos', dependencias:'Dependencias' }
        for (const tab of inventorySections('assets', access.inventoryTypes)) {
            items.push({ label:labels[tab], area:'Inventario', href:'/inventario?tab='+tab, icon:Archive })
        }
    }
    if (access.nav.includes('/evidencias')) {
        if (access.nav.includes('/revision-documental')) {
            items.push({ label:'Revisión documental', area:'Biblioteca', href:'/revision-documental', icon:FileSignature })
        }
        if (access.nav.includes('/evidencias?view=documentos') || access.nav.includes('/evidencias?view=plantillas')) {
            items.push({ label:'Documentos', area:'Biblioteca', href:'/evidencias?view=documentos', icon:Library })
        } else {
            const library = items.find(item => item.href === '/evidencias?view=lecturas')
            if (library) library.label = 'Biblioteca de documentos y lecturas'
        }
        if (access.nav.includes('/evidencias?view=plantillas')) {
            items.push({ label:'Plantillas', area:'Biblioteca', href:'/evidencias?view=plantillas', icon:FileSignature })
        }
    }
    items.push({ label:'Mi perfil', area:'', href:'/perfil', icon:ContactRound })
    items.push({ label:'Seguridad de la cuenta', area:'Mi perfil', href:'/perfil?tab=seguridad', icon:KeyRound })
    items.push({ label:'Conexiones de IA', area:'Mi perfil', href:'/perfil?tab=conexiones', icon:Plug })
    return items.filter(item => {
        const words = searchText(item.label+' '+(aliases[item.href] ?? '')).split(/\s+/)
        return query.split(/\s+/).every(token => words.some(word => word.startsWith(token)))
    })
}

const recordTargets = new Map([
    ['Acción','/acciones?id='], ['Riesgo','/riesgos?id='], ['Evidencia','/evidencias?request_id='],
    ['Activo','/inventario?impact=assets:'], ['Custodia','/inventario?impact=assets:'],
    ['Servicio','/inventario?impact=services:'], ['Proceso','/inventario?impact=processes:'],
    ['Contrato','/inventario?impact=contracts:'],
])

export function pendingRecordUrl(kind: string, id: number) {
    const prefix = recordTargets.get(kind)
    return prefix ? prefix + id : undefined
}

export function partyField(tab: string) {
    if (tab === 'contracts') return 'supplier_id'
    if (tab === 'integrations') return 'client_id'
}

type SearchKey = Pick<KeyboardEvent, 'key' | 'ctrlKey' | 'metaKey' | 'altKey' | 'shiftKey' | 'defaultPrevented' | 'isComposing'>

export function isSearchShortcut(event: SearchKey, editing: boolean, modal: boolean) {
    return !editing && !modal && !event.defaultPrevented && !event.isComposing
        && event.ctrlKey !== event.metaKey && !event.altKey && !event.shiftKey
        && event.key.toLowerCase() === 'k'
}
