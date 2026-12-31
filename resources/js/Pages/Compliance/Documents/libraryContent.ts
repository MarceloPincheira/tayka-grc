import type { JSONContent } from '@tiptap/core'
import type { DocumentVersion, Name } from '../types'

export type TranscribedDraft = { body: JSONContent; revisionId: number }

export function documentIdentity(version: Pick<DocumentVersion, 'company_id' | 'sgsi_group_name'>, companies: Name[]) {
    return version.sgsi_group_name ?? companies.find(company => company.id === version.company_id)?.name
}

export const contentLabels = {
    direct: 'Lectura directa',
    transcribed: 'Transcrito',
    file: 'Solo archivo',
    damaged: 'Archivo dañado',
    restricted: 'Solo ficha',
}
export type Availability = keyof typeof contentLabels

type Source = Pick<DocumentVersion, 'damaged_at' | 'previewable' | 'transcribed'>
    & Partial<Pick<DocumentVersion, 'can_file' | 'can_download' | 'can_transcribe'>>
const docx = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
const formats: Record<string, string> = {
    [docx]: 'Word',
    'application/pdf': 'PDF',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'Excel',
    'text/markdown': 'Markdown',
    'text/plain': 'Texto',
    'text/csv': 'CSV',
    'image/jpeg': 'JPG',
    'image/png': 'PNG',
}

export function formatName(mime: string) {
    return formats[mime] ?? 'Archivo'
}

export function availability(source: Source): Availability {
    if (source.damaged_at) return 'damaged'
    if (source.can_file === false) return source.can_download ? 'file' : 'restricted'
    if (source.transcribed) return 'transcribed'
    if (source.previewable) return 'direct'
    return 'file'
}

export function mayTranscribe(source: Source & Pick<DocumentVersion, 'mime' | 'can_manage'>) {
    return (source.can_transcribe ?? source.can_manage) && availability(source) === 'file' && [docx, 'application/pdf'].includes(source.mime)
}

type VersionMetadata = Pick<DocumentVersion, 'number' | 'mime' | 'valid_from' | 'valid_until' | 'organization_wide'>

export function versionChanges(version: VersionMetadata, previous?: VersionMetadata) {
    if (!previous || version.number !== previous.number + 1) return []
    const changes: string[] = []
    if (version.mime !== previous.mime) {
        changes.push(formatName(previous.mime) + ' → ' + formatName(version.mime))
    }
    if (version.valid_from !== previous.valid_from || version.valid_until !== previous.valid_until) {
        changes.push('Cambio de vigencia')
    }
    if (version.organization_wide !== previous.organization_wide) {
        changes.push(version.organization_wide ? 'Acceso para toda la organización' : 'Acceso para cuentas autorizadas')
    }
    return changes
}

export function versionDate(date: string | null) {
    return date ? date.slice(0, 10).split('-').reverse().join('/') : 'Sin fecha'
}

export function documentPeriod(from: string, until: string | null) {
    if (!from) return 'Por definir'
    const end = until ? ' al ' + versionDate(until) : ' · Sin vencimiento'
    return versionDate(from) + end
}

const identifiers = { documentos: 'version_id', lecturas: 'reading_id' } as const
type LibraryView = keyof typeof identifiers

// La ausencia de una selección es distinta de un enlace que ya no se puede abrir.
export function libraryDestination(query: URLSearchParams, view: LibraryView, visible: { id: number }[]) {
    const values = query.getAll(identifiers[view])
    if (!values.length) return undefined
    if (values.length !== 1) return null
    return visible.find(item => String(item.id) === values[0])?.id ?? null
}

export function libraryUrl(view: LibraryView, id?: number, current?: URLSearchParams) {
    const query = new URLSearchParams(current)
    query.set('view', view)
    query.delete('version_id')
    query.delete('reading_id')
    query.delete('panel')
    if (id !== undefined) query.set(identifiers[view], String(id))
    return '/evidencias?' + query
}

export function mayOpenApprovals(version: Pick<DocumentVersion, 'status' | 'can_manage' | 'can_approve' | 'damaged_at'>
    & Partial<Pick<DocumentVersion, 'can_review' | 'can_schedule'>>) {
    return !version.damaged_at && (version.can_manage || version.can_schedule || (version.status === 'review' && (version.can_approve || !!version.can_review)))
}
