const format = new Intl.NumberFormat('es', { maximumFractionDigits: 2 }).format

export function progressPercent(percent: number) {
    const rounded = Math.round(Math.max(0, percent) * 100) / 100
    const value = percent >= 100 ? 100 : Math.min(rounded, 99.99)
    return { value, label: format(value) + ' %' }
}
