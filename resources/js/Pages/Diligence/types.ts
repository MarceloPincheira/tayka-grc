import { recordAnchor, type Option } from '../Risk/models'

export interface Questionnaire {
    id: number; company_id: number; previous_id?: number; company: string; scope: string; title: string
    direction: 'recibido' | 'solicitado'; recipient: string; period_from: string; period_until: string; reviewed_at?: string
}
export interface Suggestion {
    id: number; scope: string; answer: string; controls: number[]; versions: number[]
}
export interface Answer {
    id: number; code: string; question: string; answer?: string; metric?: string; value?: string; answered_at?: string
    comparison: string; previous_question?: string; owner?: string; area?: string; area_id?: number | null; due_on?: string; editable: boolean
    versions: number[]; previewable_versions: number[]; controls: number[]; stale: number[]; published: string[]; suggestions: Suggestion[]
    owner_position_id?: number | null; libraryOwners: Record<string, string | null>
    actions: (Option & { progress: number; due_on: string; external_due: string; owner: string })[]
    replacements: { from: number; to: number }[]
}
export interface Profile extends Option {
    fields: string[]; redactions: string[]; exclude_codes: string[]; exclude_versions: number[]
}
export interface Shipment {
    id: number; recipient: string; profile_id: number; authorized: string; sender: string; sender_id: number
    created_at: string; downloaded_at?: string; sent_at?: string; versions: number[]; stale: number[]; available: boolean; repeatable: boolean
}
export interface PageData {
    officer: boolean; actor: number; records: Questionnaire[]; companies: Option[]; selected?: number
    manage: boolean; answers: Answer[]; users: Option[]; assignments: (Option & { area: string; area_id: number })[]
    positions: Option[]; staffed: Record<number, number[]>; libraryPositions: Option[]
    controls: Option[]; versions: Option[]; actions: Option[]; canCreateAction: boolean; clarification?: string
    discrepancies: { id: number; code: string; questionnaire_id: number; metric: string; value: string }[][]
    profiles: Profile[]; packages: Shipment[]
    alerts: { questionnaire_id: number; recipient: string; sent_at: string; version_id: number; package_id: number }[]
}
export const directions = { recibido: 'Recibido de un tercero', solicitado: 'Solicitado a un tercero' }

export function questionnaireTarget(hash: string, answers: Pick<Answer, 'id' | 'editable' | 'answered_at'>[], packages: Pick<Shipment, 'id'>[]) {
    const shipment = recordAnchor(hash, 'entrega', packages)
    if (shipment !== undefined) return { tab: 'entregas', anchor: shipment, editor: undefined }
    const anchor = recordAnchor(hash, 'pregunta', answers)
    const editor = answers.find(answer => answer.editable &&
        (anchor === undefined ? !answer.answered_at : anchor === 'pregunta-' + answer.id))
    return { tab: 'respuestas', anchor, editor: editor?.id }
}
