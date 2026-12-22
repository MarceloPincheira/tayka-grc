import { isSha256 } from '../../Compliance/Documents/documentHashes'

async function pdfDigest(file: File) {
    if (!globalThis.crypto?.subtle) throw new Error('Abre Tayka GRC por HTTPS o en localhost para validar el archivo.')
    if (file.size > 10 * 1024 * 1024 || await file.slice(0, 5).text() !== '%PDF-') {
        throw new Error('Selecciona el certificado en PDF de hasta 10 MB.')
    }
    const bytes = await crypto.subtle.digest('SHA-256', await file.arrayBuffer())
    return Array.from(new Uint8Array(bytes), byte => byte.toString(16).padStart(2, '0')).join('')
}

export async function checkCertificate(assignment: string, file?: File, signal?: AbortSignal) {
    const digest = file ? await pdfDigest(file) : undefined
    const token = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1]
    const response = await fetch(assignment + '/certificado/verificar', {
        method: 'POST', cache: 'no-store', signal,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token ?? '') },
        body: JSON.stringify({ file_sha256: digest }),
    })
    if (response.status === 403) throw new Error('Ya no puedes consultar este certificado.')
    if (!response.ok || response.redirected) throw new Error('No se pudo consultar el registro del certificado.')
    const data = await response.json()
    if (!isSha256(data?.content_sha256) || (file ? typeof data.matches !== 'boolean' : data.matches !== null)) {
        throw new Error('No se pudo comprobar la respuesta del servidor.')
    }
    return { content: data.content_sha256, digest, matches: data.matches as boolean | null }
}
