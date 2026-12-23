import { it, expect } from 'vitest'
import { defaultRegistrar, matchesGroupDeclaration } from '../../resources/js/sharedSgsi'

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
