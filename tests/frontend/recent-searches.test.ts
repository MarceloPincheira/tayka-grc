import { afterEach, beforeEach, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { useRecentSearches } from '../../resources/js/Pages/Workspace/Shared/recentSearches'

const owner = () => '1:sesion'
const entries = new Map<string, string>()
beforeEach(() => {
    entries.clear()
    vi.stubGlobal('sessionStorage', {
        getItem: (key: string) => entries.get(key) ?? null,
        setItem: (key: string, value: string) => entries.set(key, value),
        removeItem: (key: string) => entries.delete(key),
    })
})
afterEach(() => { vi.unstubAllGlobals() })

it('conserva cinco consultas válidas por orden de uso, sin duplicar mayúsculas ni espacios exteriores', () => {
    const history = useRecentSearches(owner)
    for (const term of ['uno', 'área', 'tres', 'cuatro', 'cinco', 'seis', ' ÁREA ', ' ', ' x ', 'a'.repeat(101)]) {
        history.remember(term)
    }
    expect(history.recent.value).toEqual(['ÁREA', 'seis', 'cinco', 'cuatro', 'tres'])
    expect(useRecentSearches(owner).recent.value).toEqual(history.recent.value)
    history.clear()
    expect(history.recent.value).toEqual([])
    expect(useRecentSearches(owner).recent.value).toEqual([])
    expect(entries.size).toBe(0)
})

it('descarta el historial anterior al cambiar la sesión o la cuenta', () => {
    const current = ref(owner())
    const history = useRecentSearches(() => current.value)
    history.remember('Primer término')
    current.value = '1:otra'
    expect(history.recent.value).toEqual([])
    expect(useRecentSearches(owner).recent.value).toEqual([])
    history.remember('Segundo término')
    expect(useRecentSearches(() => '2:otra').recent.value).toEqual([])
    current.value = ''
    history.remember('Consulta sin sesión')
    expect(history.recent.value).toEqual([])
    expect(entries.size).toBe(0)
})

it('ignora datos dañados o ajenos al formato del historial', () => {
    useRecentSearches(owner).remember('Comprobación')
    const [key] = entries.keys()
    for (const value of ['{', JSON.stringify({ owner: owner(), terms: [42, null, {}, 'x'] })]) {
        entries.set(key, value)
        expect(useRecentSearches(owner).recent.value).toEqual([])
    }
})

it('mantiene una lista en memoria y permite borrarla si el navegador bloquea el almacenamiento', () => {
    const denied = () => { throw new Error('Almacenamiento bloqueado') }
    vi.stubGlobal('sessionStorage', { getItem: denied, setItem: denied, removeItem: denied })
    const current = ref(owner())
    const history = useRecentSearches(() => current.value)
    history.remember('Archivo')
    expect(history.recent.value).toEqual(['Archivo'])
    history.clear()
    expect(history.recent.value).toEqual([])
    history.remember('Auditoría')
    current.value = '2:otra'
    expect(history.recent.value).toEqual([])
})
