import { searchText } from './types'

export type WorkItem = {
    kind: 'action' | 'submit' | 'review' | 'approve' | 'read' | 'extension' | 'training' | 'operational_review'
    title: string
    due_on: string | null
    url: string
}
export type CalendarMode = 'month' | 'week'

export function filterTasks(items: WorkItem[], query: string, kind: WorkItem['kind'] | '') {
    const words = searchText(query).split(/\s+/).filter(Boolean)
    if (!kind && !words.length) return items
    return items.filter(item => {
        if (kind && item.kind !== kind) return false
        const title = searchText(item.title)
        return words.every(word => title.includes(word))
    })
}

// Las fechas del SGSI son días civiles. Usar UTC evita moverlos al cambiar de zona horaria.
export function civilDate(day: string) {
    return new Date(day + 'T00:00:00Z')
}

function dayOf(date: Date) {
    return date.toISOString().slice(0, 10)
}

export function weekOffset(day: string) {
    return (civilDate(day).getUTCDay() + 6) % 7
}

export function shiftPeriod(day: string, mode: CalendarMode, step: number) {
    const date = civilDate(day)
    if (mode === 'month') date.setUTCMonth(date.getUTCMonth() + step, 1)
    else date.setUTCDate(date.getUTCDate() + step * 7)
    return dayOf(date)
}

export function period(day: string, mode: CalendarMode) {
    const date = civilDate(day)
    if (mode === 'month') date.setUTCDate(1)
    else date.setUTCDate(date.getUTCDate() - weekOffset(day))

    const month = date.getUTCMonth()
    const days: string[] = []
    do {
        days.push(dayOf(date))
        date.setUTCDate(date.getUTCDate() + 1)
    } while (mode === 'month' ? date.getUTCMonth() === month : days.length < 7)
    return days
}

export function groupTasks(tasks: WorkItem[]) {
    const groups = new Map<string | null, WorkItem[]>()
    for (const item of tasks) {
        const group = groups.get(item.due_on)
        if (group) group.push(item)
        else groups.set(item.due_on, [item])
    }
    return groups
}
