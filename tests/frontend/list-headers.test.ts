import { readFileSync } from 'node:fs'
import { findProp, NodeTypes, parse, type TemplateChildNode } from '@vue/compiler-dom'
import { expect, it } from 'vitest'

it.each([
    ['Identity/Access', ['account', 'permission', 'state']],
    ['Identity/Organization/OrganizationCatalogs', ['name', 'description', 'assignments', 'actions']],
    ['Diligence/Index', ['questionnaire', 'recipient', 'scope', 'state']],
    ['Workspace/Inventory', ['record', 'company', 'contact', 'dimension', 'connections', 'actions']],
] as const)('ofrece las cabeceras ordenables de %s también en móvil y a lectores de pantalla', (page, expected) => {
    const columns = new Set<string>()
    function inspect(nodes: TemplateChildNode[]) {
        for (const node of nodes) {
            if (node.type !== NodeTypes.ELEMENT) continue
            const attr = (key: string) => {
                const prop = findProp(node, key)
                return prop?.type === NodeTypes.ATTRIBUTE ? prop.value?.content : undefined
            }
            if (attr('aria-hidden') === 'true' || attr('class')?.split(/\s+/).includes('hidden')) continue
            const column = attr('column')
            if (node.tag === 'TSortHeader' && attr('as') === 'div' && column) columns.add(column)
            inspect(node.children)
        }
    }
    inspect(parse(readFileSync('resources/js/Pages/' + page + '.vue', 'utf8'), { parseMode: 'sfc' }).children)
    expect([...columns]).toEqual(expect.arrayContaining([...expected]))
})

it('reserva al mover el foco el mismo ancho que ocupa la primera columna fija de RACI', () => {
    const source = readFileSync('resources/js/Pages/Identity/Organization/Activities.vue', 'utf8')
    const region = source.match(/<div ref="region"[^>]*>/)?.[0] ?? ''
    const first = source.match(/<TSortHeader [^>]*column="activity"[^>]*>/)?.[0] ?? ''
    expect(region).toContain('scroll-pl-[var(--activity-width)]')
    expect(first).toContain('w-[var(--activity-width)]')
})
