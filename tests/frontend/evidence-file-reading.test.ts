import { describe, expect, it } from 'vitest'
import { readingView, type EvidenceFile } from '../../resources/js/Pages/Compliance/Evidence/fileReading'

const file: EvidenceFile = {
    id: 7, name: 'Adjunto de prueba', control: 'A.8.13', period: 'Enero', status: 'En revisión',
    requestId: 9, revision: 2, page: 2, pages: 2, pageNumbers: [1, 2], method: 'ocr',
    text: 'Texto de prueba', reviewed: false, canManage: true, processing: 'ready', mime: 'application/pdf',
}
const base = '/evidencias/versiones/7/lectura-archivo'

describe('Lectura de archivos de evidencia', () => {
    it('abre el PDF en la página original y conserva la referencia de la solicitud', () => {
        expect(readingView(file)).toMatchObject({
            counter: 'Página 2 de 2', original: base + '/original#page=2', image: false, pdf: true,
            previous: base + '?pagina=1', next: null, request: '/evidencias?request_id=9',
            review: base + '/revisar', reprocess: base + '/reprocesar',
        })
    })

    it('salta hojas vacías sin cambiar su número ni mostrar otros archivos en línea', () => {
        const sheet = { ...file, mime: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            page: 1, pageNumbers: [1, 3], method: 'text' }
        expect(readingView(sheet)).toMatchObject({
            original: '/evidencias/versiones/7', previous: null, next: base + '?pagina=3', image: false, pdf: false,
        })
        expect(readingView({ ...sheet, page: 3 }).counter).toContain('Hoja 3')
        for (const mime of ['image/jpeg', 'image/png']) {
            expect(readingView({ ...file, mime })).toMatchObject({ image: true, original: base + '/original' })
        }
        expect(readingView({ ...file, mime: 'image/svg+xml' }).image).toBe(false)
    })

    it('oculta acciones de gestión a lectores y evita duplicar una revisión o un proceso', () => {
        expect(readingView({ ...file, canManage: false })).toMatchObject({ review: null, reprocess: null })
        expect(readingView({ ...file, processing: 'pending' })).toMatchObject({ review: null, reprocess: null })
        expect(readingView({ ...file, reviewed: true })).toMatchObject({ review: null, reprocess: base + '/reprocesar' })
    })

    it('ofrece reproceso cuando falla y nunca permite revisar sin texto', () => {
        for (const processing of ['none', 'failed'] as const) {
            expect(readingView({ ...file, processing, revision: 0, text: '', pages: 0, pageNumbers: [] }))
                .toMatchObject({ review: null, reprocess: base + '/reprocesar', previous: null, next: null, counter: '' })
        }
    })
})
