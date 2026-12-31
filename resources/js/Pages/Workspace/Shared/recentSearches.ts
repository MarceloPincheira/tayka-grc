import { ref, watch } from 'vue'

const key = 'tayka.search.recent.v1'

function valid(term: unknown): term is string {
    return typeof term === 'string' && term === term.trim() && term.length >= 2 && term.length <= 100
}

export function useRecentSearches(owner: () => string) {
    const recent = ref<string[]>([])

    function clear() {
        recent.value = []
        try { sessionStorage.removeItem(key) } catch { /* Almacenamiento bloqueado. */ }
    }

    watch(owner, current => {
        try {
            const saved = JSON.parse(sessionStorage.getItem(key) ?? 'null')
            if (current && saved?.owner === current && Array.isArray(saved.terms) && saved.terms.every(valid)) {
                recent.value = saved.terms.slice(0, 5)
                return
            }
        } catch { /* El historial es opcional y puede estar dañado. */ }
        clear()
    }, { immediate: true, flush: 'sync' })

    function remember(query: string) {
        const term = query.trim()
        const current = owner()
        if (!current || !valid(term)) return
        const other = recent.value.filter(value => value.toLowerCase() !== term.toLowerCase())
        recent.value = [term, ...other].slice(0, 5)
        try {
            sessionStorage.setItem(key, JSON.stringify({ owner: current, terms: recent.value }))
        } catch {
            // El layout conserva la lista en memoria durante la navegación.
        }
    }

    return { recent, remember, clear }
}
