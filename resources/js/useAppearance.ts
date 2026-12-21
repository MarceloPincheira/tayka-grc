import { router } from '@inertiajs/vue3'
import { inject, watch, type App, type InjectionKey } from 'vue'
import { createAppearance, SessionChanged, type Preference, type ThemeAccount } from './appearance'

const key: InjectionKey<ReturnType<typeof createAppearance>> = Symbol('appearance')
type Page = { component: string, props: Record<string, unknown> }

async function persist(theme: Preference, signal: AbortSignal, context: string): Promise<Preference> {
    const token = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length)
    const response = await fetch('/perfil/tema', {
        method: 'PATCH',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Theme-Context': context,
            'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
        },
        signal,
        body: JSON.stringify({ theme }),
    })
    if ([401, 409, 419].includes(response.status) || response.redirected) throw new SessionChanged()
    if (!response.ok) throw new Error()
    return (await response.json()).theme
}

export function installAppearance(app: App, page: Page) {
    const appearance = createAppearance(window.matchMedia('(prefers-color-scheme: dark)'), persist)
    app.provide(key, appearance)
    let guide = false
    function apply() {
        if (guide) delete document.documentElement.dataset.theme
        else document.documentElement.dataset.theme = appearance.mode.value
    }
    function enter(next: Page, history = false) {
        const account = next.props.auth as ThemeAccount | undefined
        if (history && account?.themeContext !== appearance.context.value) {
            window.location.reload()
            return
        }
        guide = next.component === 'DesignSystem'
        appearance.enter(account ?? null)
        apply()
    }
    enter(page)
    const unwatch = watch(appearance.mode, apply, { flush: 'sync' })
    const unsubscribe = router.on('navigate', event => enter(event.detail.page, event.detail.type === 'history'))
    // El primer ingreso después del segundo factor reemplaza la entrada de historial.
    const unsubscribeSuccess = router.on('success', event => enter(event.detail.page))
    app.onUnmount(() => {
        unsubscribe()
        unsubscribeSuccess()
        unwatch()
        appearance.dispose()
    })
}

export function useAppearance() {
    const appearance = inject(key)
    if (!appearance) throw new Error('Falta la configuración de apariencia de Tayka GRC.')
    return appearance
}
