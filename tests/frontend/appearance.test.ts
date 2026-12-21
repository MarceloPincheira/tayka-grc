import { describe, expect, it, vi } from 'vitest'
import { createAppearance, resolveTheme, type Preference } from '../../resources/js/appearance'

function createScreen() {
    const media = new EventTarget()
    return Object.assign(media, {
        matches: false,
        change(matches: boolean) {
            this.matches = matches
            media.dispatchEvent(new Event('change'))
        },
    })
}

describe('Apariencia de la cuenta', () => {
    it.each([
        ['system', false, 'light'], ['system', true, 'dark'],
        ['light', true, 'light'], ['dark', false, 'dark'],
        [undefined, false, 'light'], ['otro', true, 'dark'],
    ] as const)('resuelve %s cuando el sistema oscuro es %s', (choice, system, color) => {
        expect(resolveTheme(choice, system)).toBe(color)
    })

    it('sigue el dispositivo en vivo sin escribir cambios automáticos y recuerda el modo elegido', async () => {
        const media = createScreen()
        const save = vi.fn(async (theme: Preference) => theme)
        const appearance = createAppearance(media, save)
        appearance.enter({ themeContext: 'sesion-42', theme: 'system' })
        media.change(true)
        expect(appearance.mode.value).toBe('dark')
        expect(save).not.toHaveBeenCalled()
        await appearance.choose('light')
        media.change(false)
        media.change(true)
        expect(appearance.mode.value).toBe('light')
        appearance.enter({ themeContext: 'sesion-42', theme: 'system' }) // Propiedades antiguas del historial.
        expect(appearance.preference.value).toBe('light')
        await appearance.choose('light')
        expect(save).toHaveBeenCalledTimes(1)
        await appearance.choose('system')
        expect(appearance.mode.value).toBe('dark')
        expect(save).toHaveBeenCalledTimes(2)
        appearance.dispose()
        media.change(false)
        expect(appearance.mode.value).toBe('dark')
    })

    it('revierte un fallo, permite reintentar y no filtra la elección a otra cuenta', async () => {
        const save = vi.fn(async (theme: Preference) => theme).mockRejectedValueOnce(new Error('desconectado'))
        const appearance = createAppearance(createScreen(), save)
        appearance.enter({ themeContext: 'sesion-5', theme: 'system' })
        expect(await appearance.choose('dark')).toBe(false)
        expect(appearance.error.value).toBeTruthy()
        expect(appearance.preference.value).toBe('system')
        expect(await appearance.choose('dark')).toBe(true)
        expect(appearance.error.value).toBe('')
        appearance.enter(null)
        expect(appearance.preference.value).toBe('system')
        await appearance.choose('dark')
        expect(save).toHaveBeenCalledTimes(2)
        appearance.enter({ themeContext: 'sesion-6', theme: 'light' })
        expect(appearance.mode.value).toBe('light')
    })

    it('impide escrituras concurrentes y descarta respuestas de otra sesión', async () => {
        let finish!: (value: Preference) => void
        const save = vi.fn(() => new Promise<Preference>(resolve => { finish = resolve }))
        const appearance = createAppearance(createScreen(), save)
        appearance.enter({ themeContext: 'sesion-7', theme: 'system' })
        const pending = appearance.choose('dark')
        expect(appearance.saving.value).toBe(true)
        expect(await appearance.choose('light')).toBe(false)
        expect(save).toHaveBeenCalledTimes(1)
        appearance.enter({ themeContext: 'sesion-8', theme: 'light' })
        finish('dark')
        expect(await pending).toBe(false)
        expect(appearance.preference.value).toBe('light')
        expect(appearance.saving.value).toBe(false)
    })
})
