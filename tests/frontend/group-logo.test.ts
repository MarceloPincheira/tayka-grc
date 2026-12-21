import { describe, expect, it } from 'vitest'
import { logoDraft, logoFileError, logoPreviewSize } from '../../resources/js/Pages/Identity/Organization/groupLogo'

describe('Logo compartido en las descargas', () => {
    it('inicia sin archivo, conserva la revisión y descarta los cambios al volver a abrir el editor', () => {
        const saved = { url: '/logo', width: 100, alignment: 'center', revision: 4 } as const
        const draft = logoDraft(saved)
        draft.width = 220
        draft.alignment = 'right'
        expect(logoDraft(saved)).toEqual({ logo: null, width: 100, alignment: 'center', revision: 4 })
        expect(logoDraft({ url: null, width: 160, alignment: 'left', revision: 5 }))
            .toEqual({ logo: null, width: 160, alignment: 'left', revision: 5 })
    })

    it('admite PNG y JPEG de hasta 2 MiB y explica por qué rechaza otros archivos', () => {
        const file = { name: 'logo.PNG', type: 'image/png', size: 2 * 1024 * 1024 }
        expect(logoFileError(file)).toBeUndefined()
        for (const name of ['ejemplo.jpg', 'ejemplo.JPEG']) {
            expect(logoFileError({ ...file, name, type: 'image/jpeg' })).toBeUndefined()
        }
        expect(logoFileError({ ...file, type: 'image/svg+xml' })).toMatch(/PNG|JPEG/)
        expect(logoFileError({ ...file, name: 'logo.png.svg' })).toMatch(/PNG|JPEG/)
        expect(logoFileError({ ...file, size: file.size + 1 })).toMatch(/2 MiB/)
        expect(logoFileError({ ...file, size: 0 })).toBeTruthy()
    })

    it('ajusta el ancho y el alto de la vista previa a la proporción de la imagen', () => {
        expect(logoPreviewSize(160, 800, 400)).toEqual({ width: 160, height: 80 })
        expect(logoPreviewSize(200, 400, 800)).toEqual({ width: 160, height: 320 })
        expect(logoPreviewSize(40, 4096, 4096)).toEqual({ width: 40, height: 40 })
        expect(logoPreviewSize(320, 4096, 1024)).toEqual({ width: 320, height: 80 })
    })

    it('evita previsualizar dimensiones inválidas o un ancho de referencia fuera de rango', () => {
        for (const width of [39, 321, 80.5, Number.NaN]) {
            expect(logoPreviewSize(width, 800, 400)).toBeNull()
        }
        for (const dimension of [0, 4097]) {
            expect(logoPreviewSize(160, 800, dimension)).toBeNull()
            expect(logoPreviewSize(160, dimension, 400)).toBeNull()
        }
    })
})
