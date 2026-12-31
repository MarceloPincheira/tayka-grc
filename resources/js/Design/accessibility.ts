import { reactive, ref } from 'vue'
import { refreshGuideColors } from './tokens'

const storageKey = 'tayka-grc.accessibility.v1'
const initial = { contrast: false, text: false, motion: false }
export type AccessibilitySettings = typeof initial
export const accessibility = reactive({ ...initial })
export const storageWarning = ref(false)

function apply(settings: AccessibilitySettings) {
    const root = document.documentElement
    for (const [key, value] of Object.entries({ contrast: 'more', text: 'large', motion: 'reduce' })) {
        if (settings[key as keyof AccessibilitySettings]) root.dataset[key] = value
        else delete root.dataset[key]
    }
    Object.assign(accessibility, settings)
    refreshGuideColors()
}

function read(raw: string | null) {
    try {
        const values = raw ? JSON.parse(raw) : null
        apply({ contrast: values?.contrast === true, text: values?.text === true, motion: values?.motion === true })
    } catch {
        apply(initial)
    }
}

export function installAccessibility() {
    try {
        read(localStorage.getItem(storageKey))
    } catch {
        storageWarning.value = true
    }
    window.addEventListener('storage', event => {
        if (event.key === storageKey || event.key === null) read(event.newValue)
    })
}

export function updateAccessibility(changes?: Partial<AccessibilitySettings>) {
    const next = changes ? { ...accessibility, ...changes } : initial
    apply(next)
    try {
        if (Object.values(next).some(Boolean)) localStorage.setItem(storageKey, JSON.stringify(next))
        else localStorage.removeItem(storageKey)
        storageWarning.value = false
    } catch {
        storageWarning.value = true
    }
}
