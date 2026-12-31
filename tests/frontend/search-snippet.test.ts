import { describe, expect, it } from 'vitest'
import { h } from 'vue'
import { renderToString } from 'vue/server-renderer'
import { SearchSnippet } from '../../resources/js/Pages/Workspace/Shared/SearchSnippet'

describe('Fragmento de una búsqueda documental', () => {
    it('cita solo el control permitido, período, página y origen del pasaje', async () => {
        const citation = { page: 2, control: 'A.8.13', period: '2026-04-01 – 2026-04-30', method: 'ocr' }
        const html = await renderToString(h(SearchSnippet, { ...citation, snippet: [{ text: 'Lectura de prueba', match: false }] }))
        expect(html).toContain('Página 2').toContain('A.8.13').toContain('2026-04-01').toContain('OCR')
        const anonymous = await renderToString(h(SearchSnippet, { ...citation, control: null }))
        expect(anonymous).not.toContain('A.8.13')
        expect(anonymous).toContain('Página 2')
    })

    it('identifica las hojas de cálculo y las unidades no paginadas', async () => {
        for (const unit of ['Hoja', 'Unidad'] as const) {
            const html = await renderToString(h(SearchSnippet, { page: 3, unit, method: 'text' }))
            expect(html).toContain(unit + ' 3')
            expect(html).not.toContain('Página')
        }
    })

    it('resalta únicamente las coincidencias conservando puntuación y espacios', async () => {
        const html = await renderToString(h(SearchSnippet, { snippet: [
            { text: '… ', match: false }, { text: 'Recuperación', match: true },
            { text: ' de la sede (', match: false }, { text: 'DRP', match: true }, { text: ').', match: false },
        ] }))
        expect(html).toMatch(/… <mark[^>]*>Recuperación<\/mark> de la sede \(<mark[^>]*>DRP<\/mark>\)\./)
        expect(html).not.toContain('Por significado')
    })

    it('identifica una paráfrasis con un solo distintivo y conserva el pasaje como texto literal', async () => {
        const html = await renderToString(h(SearchSnippet, { semantic: true, snippet: [
            { text: 'Restablecer <servicios> tras la interrupción.', match: false },
        ] }))
        expect(html.match(/Por significado/g)).toHaveLength(1)
        expect(html).toContain('Restablecer &lt;servicios&gt; tras la interrupción.')
        expect(html).not.toContain('<mark')
    })

    it('distingue una coincidencia por significado incluso sin fragmento', async () => {
        expect(await renderToString(h(SearchSnippet, { semantic: true }))).toContain('Por significado')
        expect(await renderToString(h(SearchSnippet, { semantic: false }))).not.toContain('Por significado')
    })

    it('trata incluso una coincidencia con etiquetas como texto literal', async () => {
        const html = await renderToString(h(SearchSnippet, { snippet: [
            { text: '<img src=x> & ', match: false }, { text: '<b>prueba</b>', match: true },
        ] }))
        expect(html).toContain('&lt;img src=x&gt; &amp; ')
        expect(html).toContain('&lt;b&gt;prueba&lt;/b&gt;')
        expect(html).not.toMatch(/<img|<b>/)
    })

    it('omite el contenedor en otros registros y en documentos sin fragmento', async () => {
        for (const snippet of [undefined, []]) {
            expect(await renderToString(h(SearchSnippet, { snippet }))).not.toMatch(/<span|<mark/)
        }
    })
})
