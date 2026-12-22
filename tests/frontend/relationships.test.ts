import { expect, it } from 'vitest'
import { impact } from '../../resources/js/Pages/Workspace/Operations/impact'
it('explora dependencias en ambos sentidos sin repetir ciclos ni cruzar límites', () => {
    const edges = [
        ['a', 'b'],
        ['b', 'c'],
        ['c', 'a'],
        ['a', 'x'],
        ['z', 'b'],
    ].map(([source, target]) => ({ source, target, reason: 'soporte' }))
    const result = impact('a', edges, ['a', 'b', 'c', 'z'])
    expect(result.map((r) => r.id)).toEqual(['b', 'c', 'z'])
    expect(result[2].path).toEqual(['a', 'b', 'z'])
})
