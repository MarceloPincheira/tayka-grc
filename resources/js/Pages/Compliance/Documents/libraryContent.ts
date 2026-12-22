import type { JSONContent } from '@tiptap/core'
import type { DocumentVersion } from '../types'

export type TranscribedDraft = { body: JSONContent; revisionId: number }

export const contentLabels = {
    direct: 'Lectura directa',
    transcribed: 'Transcrito',
    file: 'Solo archivo',
    damaged: 'Archivo dañado',
}
export type Availability = keyof typeof contentLabels

type Source = Pick<DocumentVersion, 'damaged_at' | 'previewable' | 'transcribed'>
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
    if (source.transcribed) return 'transcribed'
    if (source.previewable) return 'direct'
    return 'file'
}

export function mayTranscribe(source: Source & Pick<DocumentVersion, 'mime' | 'can_manage'>) {
    return source.can_manage && availability(source) === 'file' && [docx, 'application/pdf'].includes(source.mime)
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
