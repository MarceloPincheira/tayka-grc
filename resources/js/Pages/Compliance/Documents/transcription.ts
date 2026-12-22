import { getSchema, type JSONContent } from '@tiptap/core'
import { visualDocument } from '../Editor/markdownVisual'
import { compactDocument, richExtensions } from '../Editor/richText'
import type { Template } from '../Templates/template'
import type { VersionRow } from './versionRows'

type Revision = { revision: number; author: string; date: string; automatic: boolean }
type Content = { markdown: string; editor_json: JSONContent | null }

export type TranscriptionResult = {
    current: (Revision & Content & { notice: string; header: string; footer: string }) | null
    history: Revision[]
    can_manage: boolean
    logo_available?: boolean
    sheet: {
        title: string
        number: number
        template: Pick<Template, 'revision_id' | 'name' | 'revision' | 'layout' | 'kind'> | null
        logo_url: string | null
        fields: Record<string, string>
        version_rows: VersionRow[]
    }
}

const schema = getSchema(richExtensions)

export function editableBody({ editor_json, markdown }: Content): JSONContent | null {
    // Solo las revisiones antiguas y el texto de PDF necesitan la conversión de Markdown.
    try {
        const doc = editor_json ? schema.nodeFromJSON(editor_json) : visualDocument(schema, markdown)
        if (!doc || doc.type !== schema.topNodeType) return null
        doc.check()
        return compactDocument(doc.toJSON())
    } catch {
        return null
    }
}

export function correctionPayload(revision: number, body: JSONContent) {
    return { base_revision: revision, editor_json: JSON.stringify(compactDocument(body)) }
}
