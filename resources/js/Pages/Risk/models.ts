export interface Option { id: number; name: string; company_id?: number }
export const modules = {
    risks: { title: 'Matriz de riesgos', url: '/riesgos', singular: 'riesgo', hint: 'Compara la exposición inherente, la última evaluación y tus simulaciones.' },
    actions: { title: 'Plan de tratamiento', url: '/acciones', singular: 'acción', hint: 'Consulta el avance, los orígenes y las fechas internas y comprometidas.' },
    incidents: { title: 'Incidentes', url: '/incidentes', singular: 'incidente', hint: 'Consulta la guardia al ocurrir el incidente y las medidas de respuesta.' },
    audits: { title: 'Auditorías', url: '/auditorias', singular: 'auditoría', hint: 'Revisa hallazgos, no conformidades y acciones correctivas por período.' },
}
export const origins: Record<string, string> = {
    control: 'Control', risk: 'Riesgo', action: 'Acción', incident: 'Incidente', finding: 'Hallazgo', topic: 'Acuerdo',
    answer: 'Respuesta', exception: 'Excepción', privilege: 'Privilegios', substitution: 'Suplencia',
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
export type Module = keyof typeof modules
export interface Options {
    users?: Option[]; assets?: Option[]; controls?: Option[]; services?: Option[]; versions?: Option[]
    positions?: Option[]; staffed?: Record<number, number[]>
    origins?: Record<string, Option[]>
}
export interface Score {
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
export interface LinkedAction extends Option { due_on: string; progress: number; effect?: string; owner?: string }
export interface Source {
    origin_type: string; origin_id: number; name: string; audit_id?: number; questionnaire_id?: number; effect?: string
}
export interface Finding extends Option {
    kind: string; status: string; versions: number[]; actions?: LinkedAction[]; topics?: Resolution[]
}
export interface Entry extends Snapshot, Finding {
    company_id: number; company: string; manage: boolean; actionable: boolean
    asset?: string; threat: string; vulnerability: string; projected?: Score; controls: Option[]; decisions: Decision[]
    history: (Score & { kind: string; justification: string; author: string })[]
    due_on: string; progress: number; origins: Source[]; commitments: {id: number; recipient: string; due_on: string}[]
    service?: string; severity: string; occurred_at: string; measures: string; contacts: Record<string, Option>; risks: Option[]
    findings: Finding[]; starts_on: string; ends_on: string; readers?: Option[]; certification?: boolean
}
export const scoped = (list: Option[] | undefined, company: number | null) =>
    (list ?? []).filter(option => !option.company_id || option.company_id === company)
export const normalizeSearch = (value: string) =>
    value.trim().toLocaleLowerCase('es').normalize('NFD').replace(/\p{M}/gu, '')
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
