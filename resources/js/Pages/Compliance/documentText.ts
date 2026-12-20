import { onScopeDispose, ref, watch } from 'vue'

// Solo se conserva el contenido mientras la versión siga abierta.
export function useDocumentText(versionId: () => number | undefined) {
    const value = ref('')
    const pending = ref(false)
    const failed = ref(false)
    const attempt = ref(0)
    watch([versionId, attempt], async ([id], _, cleanup) => {
        const controller = new AbortController()
        cleanup(() => controller.abort())
        pending.value = !!id
        value.value = ''
        failed.value = false
        if (!id) return
        try {
            const response = await fetch('/evidencias/versiones/' + id, {
                headers: { Accept: 'application/octet-stream' }, cache: 'no-store',
                redirect: 'error', signal: controller.signal,
            })
            if (!response.ok || !response.headers.get('content-disposition')?.includes('.md')) throw Error()
            const source = await response.text()
            if (!controller.signal.aborted) value.value = source
        } catch {
            if (!controller.signal.aborted) failed.value = true
        } finally {
            if (!controller.signal.aborted) pending.value = false
        }
    }, { immediate: true })
    onScopeDispose(() => { value.value = '' })
    return { value, pending, failed, retry: () => attempt.value++ }
}
