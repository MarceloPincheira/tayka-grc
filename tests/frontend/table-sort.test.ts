import { expect, it } from 'vitest'
import { ref } from 'vue'
import { useTableSort } from '../../resources/js/Design/tableSort'

it('ordena textos en español, números y fechas y conserva empates y ausencias al final', () => {
    const data = ref([
        { id: 1, text: 'Ámbito 10', value: 10, date: '2026-01-01' },
        { id: 2, text: 'ámbito 2', value: 2, date: '2025-09-03' },
        { id: 3, text: 'Beta', value: null, date: null },
        { id: 4, text: 'Beta', value: 2, date: '2025-09-02' },
    ])
    const order = useTableSort(() => data.value, {
        name: r => r.text, score: r => r.value, date: r => r.date, details: r => [r.text, r.id],
    })
    const ids = () => order.rows.value.map(r => r.id)
    expect(ids()).toEqual([1, 2, 3, 4])
    expect(order.direction('name')).toBe('none')
    order.toggle('name')
    expect(order.direction('name')).toBe('ascending')
    expect(ids()).toEqual([2, 1, 3, 4])
    order.toggle('name')
    expect(order.direction('name')).toBe('descending')
    expect(ids()).toEqual([3, 4, 1, 2])
    order.toggle('score')
    expect(order.direction('name')).toBe('none')
    expect(ids()).toEqual([2, 4, 1, 3])
    order.toggle('score')
    expect(ids()).toEqual([1, 2, 4, 3])
    order.toggle('date')
    expect(ids()).toEqual([4, 2, 1, 3])
    order.set('details', 'descending')
    expect(ids()).toEqual([4, 3, 1, 2])
    data.value = data.value.slice(1)
    expect(ids()).toEqual([4, 3, 2])
    order.reset()
    expect(ids()).toEqual([2, 3, 4])
})
