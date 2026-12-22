import { expect, it } from 'vitest'
import { assessment, phase, registerPage, result, series } from '../../resources/js/Pages/Extension/shared/rules'

it('distingue objetivos de recuperación, pérdida cero y ejercicios pendientes', () => {
    expect(result(null, 20)).toBe('Pendiente')
    expect(result(0, 0)).toBe('Cumple')
    expect(result(21, 20)).toBe('Fuera de objetivo')
})

it('distingue la lectura de la aprobación y el vencimiento', () => {
    expect(assessment({ passed_at:null, overdue:true })).toBe('Vencida')
    expect(assessment({ passed_at:null, overdue:false })).toBe('Pendiente')
    expect(assessment({ passed_at:'2026-03-01', overdue:false })).toBe('Aprobada')
})

it('cuenta pasos por fase, incluso al revertir', () => {
    const steps = [{kind:'ejecución'}, {kind:'reversión'}]
    expect(phase(steps, 'reversión')).toBe(2)
})

it('separa categorías en líneas e ignora las vacías y repetidas', () => {
    expect(series('Correo\n\n Teléfono\nCorreo ')).toEqual(['Correo','Teléfono'])
})

it('regresa a la primera página del listado conservando el año y sin el expediente', () => {
    expect(registerPage('/privacidad', 1, 2025)).toBe('/privacidad?page=1&year=2025')
    expect(registerPage('/cambios', 3, null)).toBe('/cambios?page=3')
})
