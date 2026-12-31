import type { GuidedMethod, RiskFactors } from '../../Design/guidedRisk'

export const methods = { simple: 'Matriz simple', asset: 'Por activo', process: 'Por proceso' }
export interface Option { id: number; name: string; company_id?: number }
export const modules = {
    risks: {
        title: 'Matriz de riesgos', url: '/riesgos', singular: 'riesgo', column: 'Escenario', filter: 'Estado de evaluación',
        task: 'Evaluar', anchor: 'evaluacion',
        empty: 'Vincula el escenario a un activo o proceso del inventario y asigna un cargo propietario.',
        hint: 'Compara la exposición inherente, la última evaluación y tus simulaciones.',
    },
    actions: {
        title: 'Plan de tratamiento', url: '/acciones', singular: 'acción', column: 'Acción', filter: 'Estado',
        task: 'Actualizar', anchor: 'avance',
        empty: 'Define el responsable y el plazo interno. Puedes añadir el origen más adelante.',
        hint: 'Consulta el avance, los orígenes y las fechas internas y comprometidas.',
    },
    incidents: {
        title: 'Incidentes', url: '/incidentes', singular: 'incidente', column: 'Incidente', filter: 'Estado',
        task: 'Registrar seguimiento', anchor: 'seguimiento',
        empty: 'Elige un servicio del inventario e indica qué ocurrió y cómo se respondió.',
        hint: 'Consulta los riesgos afectados, las evidencias y las medidas de respuesta.',
    },
    audits: {
        title: 'Auditorías', url: '/auditorias', singular: 'auditoría', column: 'Auditoría', filter: 'Período',
        task: 'Añadir hallazgo', anchor: 'nuevo-hallazgo',
        empty: 'Define el período de la auditoría. Después podrás añadir hallazgos y no conformidades.',
        hint: 'Revisa hallazgos, no conformidades y acciones correctivas por período.',
    },
}
export const origins: Record<string, string> = {
    control: 'Control', risk: 'Riesgo', action: 'Acción', incident: 'Incidente', finding: 'Hallazgo', topic: 'Acuerdo',
    answer: 'Respuesta', exception: 'Excepción', privilege: 'Privilegios', access_review: 'Revisión de acceso', substitution: 'Suplencia',
}
export const descriptions: Record<string, string> = {
    alta: 'Alta', baja: 'Baja', media: 'Media', critica: 'Crítica',
    abierto: 'Abierto', en_proceso: 'En proceso', cerrado: 'Cerrado', aceptacion: 'Aceptación', excepcion: 'Excepción',
    inherente: 'Inherente', residual: 'Residual actual', simulacion: 'Proyección privada',
    postergado: 'Postergado', aprobado: 'Aprobado', rechazado: 'Rechazado', agenda: 'En agenda', votacion: 'En votación',
    pendiente_criterio: 'Criterio de voto pendiente', si: 'A favor', no: 'En contra', abstencion: 'Abstención',
    no_activada: 'Suplencia no activada',
    pendiente: 'Pendiente', vigente: 'Vigente', vencida: 'Vencida', rechazada: 'Rechazada',
    risks: 'Riesgos', incidents: 'Incidentes', audits: 'Auditorías', actions: 'Acciones', evidence: 'Evidencias',
    risk_decisions: 'Decisiones', risk_assessments: 'Evaluaciones', findings: 'Hallazgos',
    evidence_request: 'Solicitud de evidencia', evidence_event: 'Seguimiento de evidencia', document_version: 'Versión',
    evidence_requests: 'Solicitudes de evidencia', document_versions: 'Versiones',
}
export const followUpState = (status: string, kind: string) => {
    if (kind === 'no_conformidad' && status === 'abierto') return 'Abierta'
    if (kind === 'no_conformidad' && status === 'cerrado') return 'Cerrada'
    return descriptions[status]
}
export type Module = keyof typeof modules
export interface Options {
    users?: Option[]; assets?: Option[]; processes?: Option[]; controls?: Option[]; services?: Option[]; versions?: Option[]
    positions?: Option[]; staffed?: Record<number, number[]>
    origins?: Record<string, Option[]>
}
export interface Score {
    factors?: RiskFactors | null; baseline_id?: number | null
    id: number; score: number; likelihood: number; impact: number; scale: number; assessed_on: string
    support: Record<number, number[]>
}
export interface Snapshot {
    id: number; name: string; inherent?: Score; residual?: Score; pending: boolean
    owner?: string; owner_position_id?: number | null
}
export interface Decision {
    id: number; kind: string; status: string; conditions: string; compensation?: string; limits: string
    review_on?: string; expires_on?: string; topic_id?: number; user_id: number
}
export interface Resolution {
    id: number; title: string; status: string; resolved_at?: string; snapshot?: Snapshot; actions?: LinkedAction[]
}
interface CorrectiveRun {
    id: number; name: string; performed_on: string; control: string; service: string
    period_from: string; period_until: string; steps: string[]; version_id: number | null
}
export interface LinkedAction extends Option {
    due_on: string; progress: number; effect?: string; owner?: string; runs?: CorrectiveRun[]
}
export interface Source {
    origin_type: string; origin_id: number; name: string; audit_id?: number; questionnaire_id?: number; effect?: string
}
export interface Finding extends Option {
    kind: string; status: string; versions: number[]; actions?: LinkedAction[]; topics?: Resolution[]
    source?: string | null; released?: boolean | null
}
export interface Entry extends Snapshot, Finding {
    company_id: number; company: string; manage: boolean; can: Record<string, boolean>; actionable: boolean
    verification_partial: boolean
    pending_controls: { id: number; code: string; name: string; scope_id: number | null; as_of: string | null }[]
    method?: 'simple' | GuidedMethod; process?: string | null; asset?: string | null; threat: string; vulnerability: string; projected?: Score; controls: Option[]; decisions: Decision[]
    history: (Score & { kind: string; justification: string; author: string })[]
    due_on: string; progress: number; origins: Source[]; commitments: {id: number; recipient: string; due_on: string}[]
    service?: string; severity: string; occurred_at: string; measures: string; risks: Option[]
    findings: Finding[]; closed_at?: string | null; starts_on: string; ends_on: string; readers?: Option[]; certification?: boolean; internal_reader?: boolean
}
export const severityRank = (item: Entry) => String(['baja', 'media', 'alta', 'critica'].indexOf(item.severity))
export const states = {
    risks: ['Sin evaluar', 'Sin residual', 'Verificación pendiente', 'Evaluado'],
    actions: ['Vencida', 'En plazo', 'Completada'],
    incidents: ['Abierto', 'En proceso', 'Cerrado'],
    audits: ['Programada', 'En curso', 'Finalizada'],
}

type DeadlineFields = Pick<Entry, 'progress' | 'due_on'> & Partial<Pick<Entry, 'commitments'>>
export function nextDeadline(action: DeadlineFields) {
    if (action.progress === 100) return
    return (action.commitments ?? []).reduce<{ due_on: string; recipient?: string }>(
        (first, item) => item.due_on < first.due_on ? item : first, { due_on: action.due_on })
}

type TitleFields = Partial<Pick<Entry, 'can'>> & Pick<Entry, 'manage' | 'certification' | 'progress' | 'status' | 'ends_on'>
export function canRenameRecord(resource: Module, entry: TitleFields, today: string) {
    if (!(entry.can?.update ?? entry.manage) || entry.certification) return false
    if (resource === 'actions') return entry.progress < 100
    if (resource === 'incidents') return entry.status !== 'cerrado'
    return resource !== 'audits' || entry.ends_on >= today
}

type TaskFields = Pick<Entry, 'manage' | 'certification' | 'residual' | 'progress' | 'status' | 'findings'>
export function recordTask(resource: Module, entry: TaskFields) {
    if (!entry.manage || entry.certification) return
    const { anchor } = modules[resource]
    switch (resource) {
        case 'risks': return { anchor, label: entry.residual ? 'Reevaluar o simular cambios' : 'Evaluar riesgo o simular cambios' }
        case 'actions': return entry.progress < 100 ? { anchor, label: 'Actualizar avance' } : undefined
        case 'incidents': return entry.status !== 'cerrado' ? { anchor, label: 'Registrar seguimiento' } : undefined
        case 'audits': {
            const pending = entry.findings.find(f => f.status !== 'cerrado')
            return pending ? { anchor: 'hallazgo-' + pending.id, label: 'Revisar hallazgo pendiente' }
                : { anchor, label: 'Registrar hallazgo o no conformidad' }
        }
    }
}

type StateFields = DeadlineFields & Pick<Entry, 'inherent' | 'residual' | 'pending' | 'status' | 'closed_at' | 'starts_on' | 'ends_on'>
export function recordState(resource: Module, entry: StateFields, today: string) {
    switch (resource) {
        case 'risks': return !entry.residual ? entry.inherent ? 'Sin residual' : 'Sin evaluar' : entry.pending ? 'Verificación pendiente' : 'Evaluado'
        case 'actions': {
            const deadline = nextDeadline(entry)
            return !deadline ? 'Completada' : deadline.due_on < today ? 'Vencida' : 'En plazo'
        }
        case 'incidents': return descriptions[entry.status]
        case 'audits': return entry.closed_at || entry.ends_on < today ? 'Finalizada' : entry.starts_on > today ? 'Programada' : 'En curso'
    }
}
export function verificationLinks(entry: Pick<Entry, 'pending' | 'pending_controls' | 'company_id'>) {
    if (!entry.pending) return []
    return entry.pending_controls.map(control => {
        const query = new URLSearchParams({
            tab: 'aplicabilidad', company_id: String(entry.company_id), control_id: String(control.id),
        })
        if (control.scope_id !== null) query.set('scope_id', String(control.scope_id))
        if (control.as_of) query.set('date', control.as_of)
        return { ...control, href: '/controles?' + query }
    })
}
export const scoped = (list: Option[] | undefined, company: number | null) =>
    (list ?? []).filter(option => !option.company_id || option.company_id === company)
export const normalizeSearch = (value: string) =>
    value.trim().toLocaleLowerCase('es').normalize('NFD').replace(/\p{M}/gu, '')

// undefined indica navegación general y null un destino explícito que ya no está disponible.
export function recordAnchor(hash: string, kind: 'hallazgo' | 'pregunta' | 'entrega', rows: { id: number }[]) {
    if (!hash.startsWith('#' + kind + '-')) return undefined
    return rows.some(row => hash === '#' + kind + '-' + row.id) ? hash.slice(1) : null
}

export const date = (value?: string | null) => {
    if (!value) return 'Sin fecha'
    const [year, month, day] = value.slice(0, 10).split('-')
    return day + '/' + month + '/' + year + (value.length > 10 ? ' · ' + value.slice(11, 16) : '')
}
export const title = (options: Option[], id: number) => options.find(o => o.id === id)?.name ?? 'Cuenta #' + id
export const sourceLink = (source: Source) => {
    const links: Record<string, string> = {
        risk: '/riesgos?id=' + source.origin_id,
        finding: '/auditorias?id=' + source.audit_id + '#hallazgo-' + source.origin_id,
        incident: '/incidentes?id=' + source.origin_id,
        topic: '/comite#asunto-' + source.origin_id,
        answer: '/terceros?id=' + source.questionnaire_id + '#pregunta-' + source.origin_id,
    }
    return links[source.origin_type]
}
