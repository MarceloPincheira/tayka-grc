import { onBeforeUnmount, onMounted, shallowRef } from 'vue'
import { router } from '@inertiajs/vue3'

type Menu = { field: HTMLSelectElement, query: string, host: HTMLElement }

function isDropdown(target: EventTarget | null): target is HTMLSelectElement {
    return target instanceof HTMLSelectElement && !target.multiple && target.size <= 1 && !target.matches(':disabled')
}

// Una sola instancia para toda la aplicación, incluidos los campos que Inertia monta después.
export function useSelectMenu() {
    const menu = shallowRef<Menu>()
    const events = new AbortController()
    const panel = shallowRef<HTMLElement>()

    function close(restore = false) {
        const field = menu.value?.field
        menu.value = undefined
        if (restore) field?.focus({ preventScroll: true })
    }

    function open(field: HTMLSelectElement, query = '') {
        field.focus({ preventScroll: true })
        menu.value = { field, query, host: field.closest('dialog[open]') ?? document.body }
    }

    function outside(event: Event) {
        if (menu.value && event.target instanceof Node && event.target !== menu.value.field
            && !panel.value?.contains(event.target)) close()
    }

    function press(event: MouseEvent) {
        if (event.button === 0 && isDropdown(event.target)) event.preventDefault()
    }

    function click(event: MouseEvent) {
        if (event.button !== 0 || !isDropdown(event.target)) return
        event.preventDefault()
        if (menu.value?.field === event.target) close(true)
        else open(event.target)
    }

    function keydown(event: KeyboardEvent) {
        if (!isDropdown(event.target) || event.ctrlKey || event.metaKey || event.isComposing) return
        if (event.altKey && !['ArrowDown', 'ArrowUp'].includes(event.key)) return
        const printable = event.key.length === 1 && event.key !== ' ' && !event.altKey
        if (!printable && !['Enter', ' ', 'ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight', 'Home', 'End', 'PageUp', 'PageDown', 'F4'].includes(event.key)) return
        event.preventDefault()
        event.stopPropagation()
        open(event.target, printable ? event.key : '')
    }

    onMounted(() => {
        const options = { capture: true, signal: events.signal }
        document.addEventListener('pointerdown', outside, options)
        document.addEventListener('focusin', outside, options)
        // El navegador puede abrir su menú antes del clic, al pulsar el ratón o la pantalla.
        document.addEventListener('pointerdown', press, options)
        document.addEventListener('mousedown', press, options)
        document.addEventListener('click', click, options)
        document.addEventListener('keydown', keydown, options)
        const unsubscribe = router.on('navigate', () => close())
        events.signal.addEventListener('abort', unsubscribe)
    })
    onBeforeUnmount(() => events.abort())

    return { menu, panel, close }
}
