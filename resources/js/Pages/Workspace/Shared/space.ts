import { computed } from 'vue'
import type { useTableSort } from '../../../Design/tableSort'

export type Scope = { company?: string | number | null; scope?: string | number | null }
export function scopeHref(href: string, filter: Scope) {
    const [path, query] = href.split('?')
    if (!['/', '/inventario', '/controles', '/operaciones'].includes(path)) return href
    const params = new URLSearchParams(query)
    if (path === '/inventario' && params.get('tab') === 'clients') return href
    if (query && (!['/inventario','/operaciones'].includes(path) || params.size !== 1 || !params.has('tab'))) return href
    if (filter.company) params.set(href === '/controles' ? 'company_id' : 'company', String(filter.company))
    if (filter.scope && ['/', '/controles'].includes(href))
        params.set(href === '/' ? 'scope' : 'scope_id', String(filter.scope))
    return params.size ? path + '?' + params : href
}
export function scopeFrom(url: string): Scope {
    const { pathname, searchParams: p } = new URL(url, 'https://local.test')
    if (!['/', '/inventario', '/controles', '/operaciones'].includes(pathname)) return {}
    if (pathname === '/inventario' && p.get('tab') === 'clients') return {}
    return { company: p.get('company') || p.get('company_id'), scope: p.get('scope') || p.get('scope_id') }
}
export function useSavedSort(
    order: Pick<ReturnType<typeof useTableSort>, 'active' | 'direction' | 'set' | 'reset'>,
    columns: () => Record<string, string>,
) {
    return computed<string>({
        get() {
            const column = order.active.value
            if (!column) return ''
            const direction = order.direction(column) === 'ascending' ? 'asc' : 'desc'
            // Las vistas originales guardaban solo el sentido para el nombre del registro.
            if (column === 'record') return direction
            return Object.hasOwn(columns(), column) ? column + ':' + direction : ''
        },
        set(value) {
            const [column, direction] = value.includes(':') ? value.split(':') : ['record', value]
            if (column !== 'record' && !Object.hasOwn(columns(), column)) return order.reset()
            if (direction !== 'asc' && direction !== 'desc') return order.reset()
            order.set(column, direction === 'asc' ? 'ascending' : 'descending')
        },
    })
}
export type Shortcut = { ref: string; url: string; label: string; name: string; favorite: boolean }
export type Options = { company: number | null; search: string | null; sort: string | null; detail: boolean }
export type View = { id: number; module: string; name: string; options: Options; blocked: boolean }
export type Space = { records: Shortcut[]; views: View[] }

export class SpaceValidationError extends Error {
    constructor(readonly errors: Record<string, string[]>) {
        super('422')
    }
}

export async function personal<T = Space>(path = '', payload?: unknown, method = payload ? 'POST' : 'GET'): Promise<T> {
    const token = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='))
        ?.slice(11)
    const response = await fetch('/espacio' + path, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
        },
        body: payload ? JSON.stringify(payload) : undefined,
    })
    if (response.status === 422) {
        const body = await response.json().catch(() => null)
        if (body?.errors) throw new SpaceValidationError(body.errors)
    }
    if (!response.ok) throw new Error(String(response.status))
    return response.json()
}
