import { afterEach, expect, it, vi } from 'vitest'
import { effectScope, ref } from 'vue'
import { useDocumentHashes, rowsWithHashes } from '../../resources/js/Pages/Compliance/Documents/documentHashes'
import { referenceVersionRows, draftVersionRows } from '../../resources/js/Pages/Compliance/Documents/versionRows'

const original = 'a'.repeat(64)
const historical = 'b'.repeat(64)
const record = {
    id: 2, number: 2, mime: 'text/markdown', sha256: original,
    issues: [{ id: 7, format: 'pdf', issued_at: '2026-01-02T00:00:00Z', sha256: 'd'.repeat(64) }],
    history: [{ number: 1, sha256: historical }],
}

afterEach(() => vi.unstubAllGlobals())

it('asocia cada huella a su versión y nunca la hereda al comenzar un borrador', () => {
    const row = { ...referenceVersionRows[0], published: true }
    const rows = [{ ...row, number: 2 }, row]
    expect(rowsWithHashes(rows, record).map(r => r.sha256)).toEqual([original, historical])
    expect(rowsWithHashes(rows, { ...record, history: [] })[1].sha256).toBeUndefined()
    const draft = draftVersionRows(3, 'Editor', 'internal', rowsWithHashes(rows, record))
    expect(draft.map(r => r.sha256)).toEqual([undefined, original, historical])
    expect(row).not.toHaveProperty('sha256')
})

it('separa la consulta de huellas de la biblioteca y borra datos al perder acceso', async () => {
    const fetcher = vi.fn().mockResolvedValueOnce(Response.json(record)).mockResolvedValueOnce(new Response(null, {status:403}))
    vi.stubGlobal('fetch', fetcher)
    const scope = effectScope()
    const hashes = scope.run(() => useDocumentHashes(() => 2))!
    await vi.waitFor(() => expect(hashes.data.value).toEqual(record))
    expect(fetcher).toHaveBeenCalledWith('/evidencias/versiones/2/huellas', expect.objectContaining({cache:'no-store', redirect:'error'}))
    hashes.reload()
    await vi.waitFor(() => expect(hashes.failed.value).toBe(true))
    expect(hashes.data.value).toBeUndefined()
    scope.stop()
})

it('omite respuestas tardías y rechaza referencias incompletas o de otra versión', async () => {
    let finish!: (response: Response) => void
    vi.stubGlobal('fetch', vi.fn().mockReturnValueOnce(new Promise(resolve => { finish = resolve }))
        .mockResolvedValueOnce(Response.json(record))
        .mockResolvedValueOnce(Response.json({ ...record, sha256: 'abc' }))
        .mockResolvedValueOnce(Response.json({ ...record, id: 1 })))
    const version = ref(1)
    const scope = effectScope()
    const hashes = scope.run(() => useDocumentHashes(() => version.value))!
    version.value = 2
    await vi.waitFor(() => expect(hashes.data.value?.id).toBe(2))
    finish(Response.json({ ...record, id: 1 }))
    await new Promise(resolve => setTimeout(resolve, 0))
    expect(hashes.data.value?.id).toBe(2)
    for (let i=0; i<2; i++) {
        hashes.reload()
        await vi.waitFor(() => expect(hashes.pending.value).toBe(false))
        expect(hashes.failed.value).toBe(true)
        expect(hashes.data.value).toBeUndefined()
    }
    scope.stop()
})
