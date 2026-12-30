import { computed, ref } from 'vue'

export type SortDirection = 'ascending' | 'descending'
export type TableOrder = {
    direction: (key: string) => SortDirection | 'none'
    toggle: (key: string) => void
}
type Value = string | number | boolean | null | undefined
type Key = Value | readonly Value[]
type Columns<T> = Record<string, (row: T) => Key> | ((row: T, column: string) => Key)

const collator = new Intl.Collator('es', { numeric: true, sensitivity: 'base' })
function compare(a: readonly Value[], b: readonly Value[], sign: number) {
    for (let i = 0; i < Math.max(a.length, b.length); i++) {
        const left = a[i], right = b[i]
        const empty = left == null || left === ''
        if (empty !== (right == null || right === '')) return empty ? 1 : -1
        if (empty || left === right) continue
        const result = typeof left === 'number' && typeof right === 'number'
            ? left - right : collator.compare(String(left), String(right))
        if (result) return result * sign
    }
    return 0
}

/** Las claves se calculan una vez por registro sobre las filas ya autorizadas y filtradas. */
export function useTableSort<T>(source: () => readonly T[], columns: Columns<T>) {
    const active = ref('')
    const sense = ref<SortDirection>('ascending')
    const direction = (column: string) => active.value === column ? sense.value : 'none' as const
    function set(column: string, value: SortDirection) {
        active.value = column
        sense.value = value
    }
    function toggle(column: string) {
        set(column, direction(column) === 'ascending' ? 'descending' : 'ascending')
    }
    const rows = computed(() => {
        const column = active.value
        const items = source()
        if (!column || (typeof columns !== 'function' && !Object.hasOwn(columns, column))) return [...items]
        const keyOf = typeof columns === 'function' ? columns : columns[column]
        const sign = sense.value === 'ascending' ? 1 : -1
        return items.map(row => {
            const key = keyOf(row, column)
            return { row, values: Array.isArray(key) ? key : [key] }
        }).sort((a, b) => compare(a.values, b.values, sign)).map(item => item.row)
    })
    return { rows, active, direction, toggle, set, reset: () => set('', 'ascending') }
}
