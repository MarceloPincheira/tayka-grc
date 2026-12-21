import { afterEach, expect, it, vi } from 'vitest'
import { effectScope, nextTick, ref } from 'vue'
import { useDocumentText } from '../../resources/js/Pages/Compliance/Documents/documentText'

function preview(id: number, mime = 'text/markdown') {
    const body = { id, title: 'Política', number: 2, mime, content: '# Versión ' + id }
    return Response.json(body)
}

afterEach(() => vi.unstubAllGlobals())

it('consulta solo la vista autorizada y descarta el texto al cerrar la ficha', async () => {
    const request = vi.fn().mockResolvedValue(preview(3))
    vi.stubGlobal('fetch', request)
    const scope = effectScope()
    const reader = scope.run(() => useDocumentText(() => 3))!
    await vi.waitFor(() => expect(reader.pending.value).toBe(false))
    expect(request).toHaveBeenCalledWith('/evidencias/versiones/3/vista', expect.objectContaining({
        headers: { Accept: 'application/json' }, cache: 'no-store', redirect: 'error',
    }))
    expect(reader.value.value).toBe('# Versión 3')
    scope.stop()
    expect(reader.value.value).toBe('')
})

it('rechaza versiones distintas y formatos inesperados, y permite reintentar', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValueOnce(preview(9))
        .mockResolvedValueOnce(preview(8, 'text/html')).mockResolvedValueOnce(preview(8, 'text/plain')))
    const scope = effectScope()
    const reader = scope.run(() => useDocumentText(() => 8))!
    for (let i = 0; i < 2; i++) {
        await vi.waitFor(() => expect(reader.failed.value).toBe(true))
        expect(reader.value.value).toBe('')
        reader.retry()
        await nextTick()
    }
    await vi.waitFor(() => expect(reader.value.value).toBe('# Versión 8'))
    expect(reader.failed.value).toBe(false)
    scope.stop()
})

it('cancela la consulta anterior al cambiar de versión, incluso si llega tarde', async () => {
    let finish!: (response: Response) => void
    const request = vi.fn().mockReturnValueOnce(new Promise<Response>(resolve => { finish = resolve }))
        .mockResolvedValueOnce(preview(2))
    vi.stubGlobal('fetch', request)
    const id = ref(1)
    const scope = effectScope()
    const reader = scope.run(() => useDocumentText(() => id.value))!
    id.value = 2
    await vi.waitFor(() => expect(reader.value.value).toBe('# Versión 2'))
    expect(request.mock.calls[0][1].signal.aborted).toBe(true)
    finish(preview(1))
    await new Promise(resolve => setTimeout(resolve, 0))
    expect(reader.value.value).toBe('# Versión 2')
    scope.stop()
})
