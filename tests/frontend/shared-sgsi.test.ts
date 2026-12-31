import { it, expect } from 'vitest'
import { groupSettings, defaultRegistrar, matchesGroupDeclaration } from '../../resources/js/sharedSgsi'

const one = { id: 10 }
const two = { id: 20 }
it('solo propone una empresa de registro si es única o si está configurada', () => {
    expect(defaultRegistrar([], null)).toBeNull()
    expect(defaultRegistrar([one], null)).toBe(10)
    expect(defaultRegistrar([one, two], null)).toBeNull()
    expect(defaultRegistrar([one, two], 20)).toBe(20)
    expect(defaultRegistrar([one, two], 30)).toBeNull()
})
it('solo usa como alcance común una declaración completa de las empresas registradas', () => {
    expect(matchesGroupDeclaration([], [])).toBe(false)
    expect(matchesGroupDeclaration([one], undefined)).toBe(false)
    expect(matchesGroupDeclaration([one, two], [one])).toBe(false)
    expect(matchesGroupDeclaration([one], [two])).toBe(false)
    expect(matchesGroupDeclaration([one], [one, two])).toBe(false)
    expect(matchesGroupDeclaration([one, two], [two, one])).toBe(true)
})

it('solo envía el nombre y la custodia activos aunque el formulario conserve sus valores al cambiar de opción', () => {
    const data = { enabled: true, name: 'Grupo Río', revision: 5, shared_sgsi: true, registration_company_id: 20 }
    expect(groupSettings(data)).toEqual(data)
    expect(groupSettings({ ...data, shared_sgsi: false })).toEqual({ ...data, shared_sgsi: false, registration_company_id: null })
    expect(groupSettings({ ...data, enabled: false })).toEqual({ enabled: false, revision: 5 })
})
