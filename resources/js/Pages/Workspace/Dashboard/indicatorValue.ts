import type { Indicator } from '../types'

export function indicatorValue(item: Pick<Indicator, 'metric' | 'unit'>, value: string | number) {
    const number = Number(value)
    const unit = number === 1 && item.metric ? item.unit.replace(/s$/, '') : item.unit
    return number.toLocaleString('es-CL', { maximumFractionDigits: 4 }) + ' ' + unit
}
