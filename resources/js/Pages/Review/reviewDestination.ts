export function reviewDestination(url: URL, versions: { id: number }[]) {
    const query = new URLSearchParams(url.search)
    const requested = query.getAll('version_id')
    if (!requested.length) return

    query.delete('version_id')
    const version = requested.length === 1 ? versions.find(v => String(v.id) === requested[0]) : undefined
    return {
        id: version?.id ?? null,
        closeUrl: '/revision-documental' + (query.size ? '?' + query : '') + url.hash,
    }
}
