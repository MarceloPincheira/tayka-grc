import { computed, ref } from 'vue'

export type Preference = 'system' | 'light' | 'dark'
export type ThemeAccount = { themeContext: string, theme: Preference }
export class SessionChanged extends Error {}
type Screen = Pick<MediaQueryList, 'matches'> & EventTarget
type Save = (preference: Preference, signal: AbortSignal, context: string) => Promise<Preference>

export function resolveTheme(preference: unknown, dark: boolean) {
    if (preference === 'light' || preference === 'dark') return preference
    return dark ? 'dark' : 'light'
}

export function createAppearance(screen: Screen, save: Save) {
    const preference = ref<Preference>('system')
    const systemDark = ref(screen.matches)
    const mode = computed(() => resolveTheme(preference.value, systemDark.value))
    const saving = ref(false)
    const error = ref('')
    const source = ref<'menu' | 'profile'>('menu')
    const context = ref<string>()
    let request: AbortController | undefined

    const update = () => { systemDark.value = screen.matches }
    screen.addEventListener('change', update)

    function enter(account: ThemeAccount | null) {
        // El historial de Inertia puede contener una preferencia anterior de la misma cuenta.
        if (context.value === account?.themeContext) return
        request?.abort()
        context.value = account?.themeContext
        preference.value = account?.theme ?? 'system'
        saving.value = false
        error.value = ''
    }

    async function choose(next: Preference, from: 'menu' | 'profile' = 'menu') {
        if (!context.value || saving.value) return false
        source.value = from
        error.value = ''
        if (next === preference.value) return true
        request = new AbortController()
        const { signal } = request
        saving.value = true
        try {
            const confirmed = await save(next, signal, context.value)
            if (signal.aborted) return false
            if (confirmed !== next) throw new Error()
            preference.value = confirmed
            return true
        } catch (failure) {
            if (!signal.aborted) error.value = failure instanceof SessionChanged
                ? 'La sesión cambió. Recarga la página para ver la cuenta actual.'
                : 'No se pudo guardar la apariencia. Vuelve a intentarlo.'
            return false
        } finally {
            if (!signal.aborted) saving.value = false
        }
    }

    function dispose() {
        request?.abort()
        screen.removeEventListener('change', update)
    }
    return { preference, mode, saving, error, source, context, enter, choose, dispose }
}
