import '../css/app.css'
import { createApp, h, type DefineComponent } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import PrimeVue from 'primevue/config'
import Aura from '@primeuix/themes/aura'
import Layout from './Layout.vue'
import TSelectMenu from './Design/TSelectMenu.vue'
import { installAccessibility } from './Design/accessibility'
import { enableDialogBackdrop } from './dialogBackdrop'
import { installAppearance } from './useAppearance'

const pages = import.meta.glob<{ default: DefineComponent & { layout?: unknown } }>(['./Pages/*.vue', './Pages/*/*.vue', './Pages/Compliance/Evidence/ReadFile.vue'])
const standalone = ['DesignSystem', 'Identity/Login', 'Identity/Challenge', 'Identity/Mfa']

installAccessibility()
createInertiaApp({
    title: title => title ? title + ' · Tayka GRC' : 'Tayka GRC',
    resolve: async name => {
        const loader = pages['./Pages/' + name + '.vue']
        if (!loader) throw new Error('Falta una vista en la compilación de Tayka GRC.')
        const page = await loader()
        if (!standalone.includes(name)) page.default.layout ??= Layout
        return page.default
    },
    setup({ el, App, props, plugin }) {
        enableDialogBackdrop()
        const app = createApp({ render: () => [h(App, props), h(TSelectMenu)] }).use(plugin).use(PrimeVue, {
            theme: {
                preset: Aura,
                options: { darkModeSelector: 'html[data-theme="dark"]', cssLayer: { name: 'primevue', order: 'theme, base, primevue, components, utilities' } },
            },
        })
        installAppearance(app, props.initialPage)
        app.mount(el!)
    },
    progress: { color: 'var(--color-brand)' },
}).catch(() => {
    const host = document.getElementById('app')
    if (!host) return
    const message = document.createElement('p')
    message.setAttribute('role', 'alert')
    message.textContent = 'No se pudo cargar la interfaz de Tayka GRC.'
    const retry = document.createElement('button')
    retry.className = 'mt-4 rounded-lg bg-brand px-4 py-2 text-on-brand'
    retry.textContent = 'Volver a cargar'
    retry.onclick = () => location.reload()
    host.className = 'mx-auto max-w-xl p-8'
    host.replaceChildren(message, retry)
})
