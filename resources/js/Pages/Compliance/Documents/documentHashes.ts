import { onScopeDispose, ref, shallowRef, watch } from 'vue'
import type { VersionRow } from './versionRows'

type Source = { number: number; sha256: string }
export type IssuedFile = { id: number; format: 'docx' | 'pdf'; issued_at: string; sha256: string }
export type DocumentHashes = Source & {
    id: number
    mime: string
    history: Source[]
    issues: IssuedFile[]
}

export function isSha256(value: unknown): value is string {
    return typeof value === 'string' && /^[a-f0-9]{64}$/.test(value)
}

export function rowsWithHashes(rows: VersionRow[], data?: DocumentHashes): VersionRow[] {
    if (!data) return rows
    const allowed = new Map(data.history.map(source => [source.number, source.sha256]))
    allowed.set(data.number, data.sha256)
    return rows.map(row => ({ ...row, sha256: allowed.get(row.number) }))
}

function validResponse(value: DocumentHashes, id: number) {
    return value?.id === id && Number.isInteger(value.number) && value.number > 0
        && typeof value.mime === 'string' && isSha256(value.sha256)
        && Array.isArray(value.history) && value.history.every(row =>
            Number.isInteger(row.number) && row.number < value.number && isSha256(row.sha256))
        && Array.isArray(value.issues) && value.issues.every(issue =>
            Number.isInteger(issue.id) && ['docx', 'pdf'].includes(issue.format)
            && Number.isFinite(Date.parse(issue.issued_at)) && isSha256(issue.sha256))
}

// El detalle vive solo mientras esté abierta la versión autorizada.
export function useDocumentHashes(versionId: () => number | undefined) {
    const data = shallowRef<DocumentHashes>()
    const failed = ref(false)
    const pending = ref(false)
    const attempt = ref(0)
    watch([versionId, attempt], async ([id], _, cleanup) => {
        const controller = new AbortController()
        const signal = controller.signal
        cleanup(() => controller.abort())
        pending.value = !!id
        failed.value = false
        data.value = undefined
        if (!id) return
        try {
            const response = await fetch('/evidencias/versiones/' + id + '/huellas', {
                signal, headers: { Accept: 'application/json' }, cache: 'no-store', redirect: 'error',
            })
            if (!response.ok || signal.aborted) throw Error()
            const result: DocumentHashes = await response.json()
            if (!validResponse(result, id)) throw Error()
            if (!signal.aborted) data.value = result
        } catch {
            if (!signal.aborted) failed.value = true
        } finally {
            if (!signal.aborted) pending.value = false
        }
    }, { immediate: true, flush: 'sync' })
    onScopeDispose(() => { data.value = undefined })
    return { data, pending, failed, reload: () => { attempt.value++ } }
}
