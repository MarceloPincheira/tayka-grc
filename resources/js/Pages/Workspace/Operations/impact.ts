export type Edge = { source: string; target: string; reason: string }
export function impact(root: string, edges: Edge[], keys: string[]) {
    const allowed = new Set(keys)
    if (!allowed.has(root)) return []
    const adjacency = new Map<string, { id: string; reason: string }[]>()
    function connect(a: string, b: string, reason: string) {
        if (!allowed.has(a) || !allowed.has(b)) return
        if (!adjacency.has(a)) adjacency.set(a, [])
        adjacency.get(a)!.push({ id: b, reason })
    }
    for (const edge of edges) {
        connect(edge.source, edge.target, edge.reason)
        connect(edge.target, edge.source, edge.reason)
    }
    const seen = new Set([root])
    const queue = [{ id: root, path: [root], reason: '' }]
    for (const node of queue) {
        for (const next of adjacency.get(node.id) ?? []) {
            if (seen.has(next.id)) continue
            seen.add(next.id)
            queue.push({ ...next, path: [...node.path, next.id] })
        }
    }
    return queue.slice(1)
}
