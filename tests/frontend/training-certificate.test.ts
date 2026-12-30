import { createHash } from 'node:crypto'
import { afterEach, expect, it, vi } from 'vitest'
import { checkCertificate } from '../../resources/js/Pages/Extension/Training/certificate'

const assignment = '/capacitacion/8/asignaciones/17'
const content = 'a'.repeat(64)
const bytes = '%PDF-1.4\nContenido sintético'
const file = new File([bytes], 'ejemplo.pdf', { type: 'application/pdf' })
const digest = createHash('sha256').update(bytes).digest('hex')

function answer(matches: unknown, content_sha256 = content, status = 200) {
    const request = vi.fn(async (_url: string, _options: RequestInit) => Response.json({ matches, content_sha256 }, { status }))
    vi.stubGlobal('document', { cookie: 'XSRF-TOKEN=example' })
    vi.stubGlobal('fetch', request)
    return request
}

afterEach(() => vi.unstubAllGlobals())

it('permite cotejar el hash impreso sin seleccionar un archivo', async () => {
    const request = answer(null)
    expect(await checkCertificate(assignment)).toEqual({ content, matches: null })
    expect(request.mock.calls[0][1].body).toBe('{}')
})

it.each([true, false])('calcula el SHA-256 local y comunica solo la huella con resultado %s', async matches => {
    const request = answer(matches)
    expect(await checkCertificate(assignment, file)).toEqual({ content, digest, matches })
    expect(request).toHaveBeenCalledWith(assignment + '/certificado/verificar', expect.objectContaining({
        method: 'POST', cache: 'no-store', body: JSON.stringify({ file_sha256: digest }),
    }))
})

it('rechaza respuestas incompletas, formatos inválidos y permisos perdidos', async () => {
    answer('false')
    await expect(checkCertificate(assignment, file)).rejects.toThrow()
    answer(true, 'incompleto')
    await expect(checkCertificate(assignment, file)).rejects.toThrow()
    answer(true, content, 403)
    await expect(checkCertificate(assignment, file)).rejects.toThrow()
    const request = answer(true)
    await expect(checkCertificate(assignment, new File(['respaldo'], 'registro.txt', { type: 'text/plain' }))).rejects.toThrow()
    expect(request).not.toHaveBeenCalled()
})
