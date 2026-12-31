import { ref } from 'vue'
import { personal } from './space'

type SavedQuery = { id: number; q: string; company: number | null; created: string }
type Comparison = Record<'added' | 'changed' | 'removed' | 'unchanged', { name: string; url: string }[]>
const path = '/consultas-evidencias'

export function useSavedEvidenceQueries() {
    const searches = ref<SavedQuery[]>([])
    const result = ref<{ id: number; changes: Comparison }>()
    const busy = ref(false)
    const error = ref('')
    const message = ref('')
    let generation = 0

    function reset() {
        generation++
        searches.value = []
        result.value = undefined
        busy.value = false
        error.value = message.value = ''
    }

    async function run<T>(request: () => Promise<T>, done: (data: T) => void) {
        if (busy.value) return
        const id = ++generation
        result.value = undefined
        error.value = message.value = ''
        busy.value = true
        try {
            const data = await request()
            if (generation === id) done(data)
        } catch (cause) {
            if (generation === id) {
                searches.value = []
                error.value = cause instanceof Error && cause.message === '503'
                    ? 'La búsqueda por significado está temporalmente fuera de servicio. Inténtalo más tarde.'
                    : 'No se pudo completar la operación. Actualiza la lista de consultas.'
            }
        } finally {
            if (generation === id) busy.value = false
        }
    }

    const load = () => run(() => personal<{ searches: SavedQuery[] }>(path), data => {
        searches.value = data.searches
    })

    const save = (q: string, company: number | null) => run(() => personal<SavedQuery>(path, { q, company }), data => {
        searches.value.unshift(data)
        message.value = 'Consulta privada guardada.'
    })

    const compare = (id: number) => run(() => personal<Comparison>(path + '/' + id + '/revalidar', {}, 'POST'), changes => {
        result.value = { id, changes }
        message.value = 'Comparación actualizada.'
    })

    const remove = (id: number) => run(() => personal(path + '/' + id, undefined, 'DELETE'), () => {
        searches.value = searches.value.filter(item => item.id !== id)
        message.value = 'Consulta eliminada.'
    })

    return { searches, result, busy, error, message, load, save, compare, remove, reset }
}
