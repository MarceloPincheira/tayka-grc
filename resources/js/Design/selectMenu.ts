type Option = { index: number, label: string, disabled: boolean }
type Viewport = { left: number, top: number, width: number, height: number }
type Anchor = Pick<DOMRect, 'top' | 'bottom' | 'left' | 'width'>

function normalize(value: string) {
    return value.trim().normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase('es')
}

export function filterOptions<T extends Option>(options: T[], query: string) {
    const term = normalize(query)
    return term ? options.filter(option => normalize(option.label).includes(term)) : options
}

// Los índices pertenecen al select original, incluso con grupos u opciones filtradas.
export function moveOption(options: Option[], current: number, direction: 1 | -1) {
    const enabled = options.filter(option => !option.disabled)
    if (!enabled.length) return -1
    const index = enabled.findIndex(option => option.index === current)
    if (index < 0) return (direction === 1 ? enabled[0] : enabled[enabled.length - 1]).index
    return enabled[Math.max(0, Math.min(enabled.length - 1, index + direction))].index
}

export function menuPosition(box: Anchor, viewport: Viewport) {
    const margin = 8
    const gap = 4
    const width = Math.min(Math.max(240, box.width), viewport.width - 2 * margin)
    const left = Math.max(viewport.left + margin, Math.min(box.left, viewport.left + viewport.width - width - margin))
    const start = viewport.top + margin
    const end = viewport.top + viewport.height - margin
    const above = box.top - start > end - box.bottom
    const top = above ? Math.min(end, box.top - gap) : Math.max(start, box.bottom + gap)
    return { width, left, above, top, maxHeight: Math.min(320, above ? top - start : end - top) }
}
