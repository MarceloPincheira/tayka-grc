export type Scope = { company?: string | number | null; scope?: string | number | null }
export function scopeHref(href: string, filter: Scope) {
    const [path, query] = href.split('?')
    if (!['/', '/inventario', '/controles', '/operaciones'].includes(path)) return href
    const params = new URLSearchParams(query)
    if (query && (!['/inventario','/operaciones'].includes(path) || params.size !== 1 || !params.has('tab'))) return href
    if (filter.company) params.set(href === '/controles' ? 'company_id' : 'company', String(filter.company))
    if (filter.scope && ['/', '/controles'].includes(href))
        params.set(href === '/' ? 'scope' : 'scope_id', String(filter.scope))
    return params.size ? path + '?' + params : href
}
export function scopeFrom(url: string): Scope {
    const { pathname, searchParams: p } = new URL(url, 'https://local.test')
    if (!['/', '/inventario', '/controles', '/operaciones'].includes(pathname)) return {}
    return { company: p.get('company') || p.get('company_id'), scope: p.get('scope') || p.get('scope_id') }
}
export function orderedRows<T extends { name: string }>(rows: T[], sort: string) {
    return sort
        ? [...rows].sort((a, b) => String(a.name).localeCompare(String(b.name), 'es') * (sort === 'desc' ? -1 : 1))
        : rows
}
export type Shortcut = { ref: string; url: string; label: string; name: string; favorite: boolean }
export type Options = { company: number | null; search: string | null; sort: string | null; detail: boolean }
export type View = { id: number; module: string; name: string; options: Options; blocked: boolean }
export type Space = { records: Shortcut[]; views: View[] }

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
    if (!response.ok) throw new Error(String(response.status))
    return response.json()
}
