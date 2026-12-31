import { globSync, readFileSync } from 'node:fs'
import { findProp, NodeTypes, parse, type TemplateChildNode } from '@vue/compiler-dom'
import { describe, expect, it } from 'vitest'
import { textContrast } from '../../resources/js/Design/contrast'

describe('Contraste de texto WCAG AA', () => {
    it.each([
        ['#ffffff', '#FFFFFF', 1, false, false],
        ['#000000', '#ffffff', 21, true, true],
        ['#ff0000', '#ffffff', 3.99848, false, true],
        ['#00ff00', '#ffffff', 1.37219, false, false],
        ['#0000FF', '#ffffff', 8.59247, true, true],
        ['#168484', '#ffffff', 4.49890, false, true],
        ['#959595', '#ffffff', 2.99535, false, false],
    ])('compara %s y %s en ambos sentidos sin redondear los umbrales', (text, background, ratio, normal, large) => {
        const contrast = textContrast(text, background)
        expect(contrast.ratio).toBeCloseTo(ratio, 4)
        expect(contrast).toMatchObject({ normal, large })
        expect(textContrast(background, text)).toEqual(contrast)
    })

    it.each(['', '#fff', '#ffffff80', '123456', '#ffGGff'])('rechaza el valor inválido «%s»', value => {
        expect(() => textContrast(value, '#ffffff')).toThrow('#RRGGBB')
    })
})

function palette(css: string): Record<string, string> {
    const colors = Object.fromEntries(
        Array.from(css.matchAll(/--color-([\w-]+):\s*(#[0-9a-f]{6})\s*;/gi), ([, name, hex]) => [name, hex]),
    )
    for (const [, name, token] of css.matchAll(/--color-([\w-]+):\s*var\(--color-([\w-]+)\)\s*;/gi)) {
        colors[name] = colors[token]
    }
    return colors
}

describe('Paleta de Tayka GRC', () => {
    const colors = palette(readFileSync(new URL('../../resources/css/app.css', import.meta.url), 'utf8'))

    it.each(['app', 'design-theme'])('distingue los límites de control del fondo en %s', file => {
        const theme = palette(readFileSync(new URL('../../resources/css/' + file + '.css', import.meta.url), 'utf8'))
        expect(theme.control).toBeDefined()
        for (const bg of ['white', 'soft', 'selected']) {
            expect(textContrast(theme.control, theme[bg]).ratio).toBeGreaterThanOrEqual(3)
        }
    })

    it.each([
        ['ink', 'white'],
        ['ink', 'soft'],
        ['ink', 'mint'],
        ['ink', 'sun'],
        ['ink', 'coral'],
        ['muted', 'white'],
        ['muted', 'soft'],
        ['brand', 'white'],
        ['brand', 'soft'],
        ['white', 'brand-hover'],
        ['white', 'brand-active'],
        ['success', 'success-soft'],
        ['warning', 'warning-soft'],
        ['danger', 'danger-soft'],
        ['info', 'info-soft'],
    ])('permite leer texto normal de %s sobre %s', (text, background) => {
        expect(textContrast(colors[text], colors[background]).normal).toBe(true)
    })
})

describe('Paleta oscura de Tayka GRC', () => {
    const colors = palette(readFileSync(new URL('../../resources/css/design-theme.css', import.meta.url), 'utf8'))

    it('permite leer texto, acciones y estados sobre sus superficies', () => {
        const pairs = [
            ...['ink', 'muted', 'brand', 'danger', 'warning'].flatMap(fg => [[fg, 'white'], [fg, 'soft']]),
            ...['brand', 'brand-hover', 'brand-active', 'danger'].map(bg => ['on-brand', bg]),
            ...['success', 'warning', 'info', 'danger'].map(fg => [fg, fg + '-soft']),
            ['ink', 'inverse'], ['on-inverse', 'inverse'], ['brand-hover', 'selected'],
            ['orange-950', 'orange-200'], ['rose-950', 'rose-200'],
        ]
        for (const [fg, bg] of pairs) {
            expect(textContrast(colors[fg], colors[bg]).ratio, fg + ' sobre ' + bg).toBeGreaterThanOrEqual(4.5)
        }
        expect(textContrast(colors['slate-300'], colors.white).ratio, 'borde del campo').toBeGreaterThanOrEqual(3)
    })

    it('mantiene legibles los avisos condicionales y las acciones principales de los módulos', () => {
        // Incluye las ramas v-if que no se muestran al abrir cada pantalla en el navegador.
        function inspect(file: string, nodes: TemplateChildNode[], notice = false, surface = 'white') {
            for (const node of nodes) {
                if (node.type !== NodeTypes.ELEMENT) continue
                const role = findProp(node, 'role')
                const message = notice || (role?.type === NodeTypes.ATTRIBUTE && ['status', 'alert'].includes(role.value?.content ?? ''))
                const attr = findProp(node, 'class')
                const classes = attr?.type === NodeTypes.ATTRIBUTE ? attr.value?.content.split(/\s+/) ?? [] : []
                if (message) {
                    for (const name of classes.filter(c => /^bg-[a-z]+-\d+$/.test(c))) {
                        expect.soft(colors[name.slice(3)], file + ':' + node.loc.start.line + ' · ' + name).toBeDefined()
                    }
                }
                const bg = classes.find(c => c.startsWith('bg-') && colors[c.slice(3)])?.slice(3) ?? surface
                if (message || bg === 'brand') {
                    for (const name of classes.filter(c => c.startsWith('text-'))) {
                        const fg = name.slice(5)
                        if (!colors[fg] && !/^[a-z]+-\d+$/.test(fg)) continue
                        const label = file + ':' + node.loc.start.line + ' · ' + name + ' sobre ' + bg
                        expect.soft(colors[fg], label).toBeDefined()
                        if (colors[fg]) expect.soft(textContrast(colors[fg], colors[bg]).normal, label).toBe(true)
                    }
                }
                inspect(file, node.children, message, bg)
            }
        }
        const modules = globSync('resources/js/Pages/*/**/*.vue')
        expect(modules).not.toHaveLength(0)
        for (const file of ['resources/js/Layout.vue', ...modules]) {
            inspect(file, parse(readFileSync(file, 'utf8'), { parseMode: 'sfc' }).children)
        }
    })
})
