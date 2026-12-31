import { afterEach, expect, it, vi } from 'vitest'
import { useSavedEvidenceQueries } from '../../resources/js/Pages/Workspace/Shared/savedEvidenceQueries'

afterEach(() => vi.unstubAllGlobals())

const path = '/espacio/consultas-evidencias'
const query = { id: 40, q: 'Medidas externas', company: 2, created: '2026-10-16 10:15' }
const comparison = {
    added: [{ name: 'Adjunto de prueba', url: '/evidencias?request_id=3' }],
    unchanged: [], changed: [], removed: [],
}
const respond = (body: unknown) => new Response(JSON.stringify(body))
function mockFetch() {
    const fetch = vi.fn()
    vi.stubGlobal('fetch', fetch)
    vi.stubGlobal('document', { cookie: 'XSRF-TOKEN=acs%3D' })
    return fetch
}

it('envía solo consulta y empresa, revalida por id y elimina sin conservar coincidencias anteriores', async () => {
    const fetch = mockFetch()
        .mockResolvedValueOnce(respond({ searches: [] }))
        .mockResolvedValueOnce(respond(query))
        .mockResolvedValueOnce(respond(comparison))
        .mockResolvedValueOnce(respond({}))
    const state = useSavedEvidenceQueries()
    await state.load()
    await state.save(query.q, query.company)
    expect(fetch).toHaveBeenNthCalledWith(2, path, expect.objectContaining({
        method: 'POST', headers: expect.objectContaining({ 'X-XSRF-TOKEN': 'acs=' }),
        body: JSON.stringify({ q: query.q, company: query.company }),
    }))
    expect(state.searches.value).toEqual([query])
    await state.compare(query.id)
    expect(fetch).toHaveBeenNthCalledWith(3, path + '/40/revalidar', expect.objectContaining({ method: 'POST' }))
    expect(state.result.value).toEqual({ id: query.id, changes: comparison })
    await state.remove(query.id)
    expect(fetch).toHaveBeenNthCalledWith(4, path + '/40', expect.objectContaining({ method: 'DELETE' }))
    expect(state.searches.value).toEqual([])
    expect(state.result.value).toBeUndefined()
})

it('retira datos al cerrar y descarta respuestas tardías incluso si se abre de nuevo', async () => {
    const deferred = Promise.withResolvers<Response>()
    mockFetch().mockReturnValueOnce(deferred.promise).mockResolvedValueOnce(respond({ searches: [] }))
    const state = useSavedEvidenceQueries()
    const first = state.load()
    state.reset()
    await state.load()
    deferred.resolve(respond({ searches: [query] }))
    await first
    expect(state.searches.value).toEqual([])
    expect(state.busy.value).toBe(false)
})

it('oculta la comparación anterior al fallar la revalidación', async () => {
    mockFetch().mockResolvedValueOnce(respond(comparison)).mockResolvedValueOnce(new Response('', { status: 404 }))
    const state = useSavedEvidenceQueries()
    await state.compare(query.id)
    await state.compare(query.id)
    expect(state.result.value).toBeUndefined()
    expect(state.error.value).toBeTruthy()
})

it('identifica la comparación incompleta sin anunciar bajas de coincidencias', async () => {
    mockFetch().mockResolvedValueOnce(new Response('', { status: 503 }))
    const state = useSavedEvidenceQueries()
    await state.compare(query.id)
    expect(state.result.value).toBeUndefined()
    expect(state.error.value).toContain('búsqueda por significado')
})
