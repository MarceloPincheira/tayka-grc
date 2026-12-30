import type { JSONContent } from '@tiptap/core'
import type { Template } from '../Templates/template'
import type { PageSections } from '../Templates/pageSections'
import type { Classification, VersionRow } from './versionRows'
import { computed, onScopeDispose, ref, shallowRef, watch } from 'vue'

type DocumentPreview = {
    id: number
    title: string
    sgsi_group_name?: string
    number: number
    mime: 'text/markdown' | 'text/plain'
    content: string
    logo_available?: boolean
    template?: Template
    page_sections?: PageSections
    display_before?: string
    version_rows?: VersionRow[]
    classification?: Classification | null
    editor_json?: JSONContent
    fields?: Record<string,string>
    logo_url?: string | null
}

// El texto pertenece a la vista abierta. No debe guardarse en las props ni en el historial de Inertia.
export function useDocumentText(versionId: () => number | undefined, markdownOnly = false) {
    const preview = shallowRef<DocumentPreview>()
    const previewLayout = computed(() => {
        const file = preview.value
        if (!file?.template) return
        return {
            ...file.template.layout,
            ...file.page_sections,
            before: file.display_before ?? file.template.layout.before,
        }
    })
    const value = computed(() => preview.value?.content ?? '')
    const pending = ref(false)
    const failed = ref(false)
    const unsupported = ref(false)
    const attempt = ref(0)
    watch([versionId, attempt], async ([id], _, cleanup) => {
        const controller = new AbortController()
        cleanup(() => controller.abort())
        pending.value = !!id
        preview.value = undefined
        failed.value = false
        unsupported.value = false
        if (!id) return
        try {
            const response = await fetch('/evidencias/versiones/' + id + '/vista', {
                headers: { Accept: 'application/json' }, cache: 'no-store',
                redirect: 'error', signal: controller.signal,
            })
            if (controller.signal.aborted) return
            unsupported.value = response.status === 415
            if (!response.ok || response.headers.get('content-type')?.split(';')[0] !== 'application/json') throw Error()
            const result: DocumentPreview = await response.json()
            if (result.id !== id || typeof result.title !== 'string' || !Number.isInteger(result.number) || result.number < 1
                || typeof result.content !== 'string' || (result.mime !== 'text/markdown' && (markdownOnly || result.mime !== 'text/plain'))) throw Error()
            if (!controller.signal.aborted) preview.value = result
        } catch {
            if (!controller.signal.aborted) failed.value = true
        } finally {
            if (!controller.signal.aborted) pending.value = false
        }
    }, { immediate: true })
    onScopeDispose(() => { preview.value = undefined })
    return { value, preview, previewLayout, pending, failed, unsupported, retry: () => attempt.value++ }
}
