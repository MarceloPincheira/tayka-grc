import { expect, it } from 'vitest'
import { isSearchShortcut } from '../../resources/js/navigation'

const key = {
    key: 'k', ctrlKey: true, metaKey: false, shiftKey: false, altKey: false,
    defaultPrevented: false, isComposing: false,
}

it('acepta Ctrl+K o ⌘K desde el contenido', () => {
    expect(isSearchShortcut(key, false, false)).toBe(true)
    expect(isSearchShortcut({ ...key, ctrlKey: false, metaKey: true, key: 'K' }, false, false)).toBe(true)
})

it('respeta la edición y los diálogos abiertos', () => {
    expect(isSearchShortcut(key, true, false)).toBe(false)
    expect(isSearchShortcut(key, false, true)).toBe(false)
})

it.each([
    { key: 'j' }, { ctrlKey: false }, { metaKey: true }, { shiftKey: true }, { altKey: true },
    { defaultPrevented: true }, { isComposing: true },
])('no intercepta otras combinaciones o teclas consumidas %o', override => {
    expect(isSearchShortcut({ ...key, ...override }, false, false)).toBe(false)
})
