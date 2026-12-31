import { describe, expect, it } from 'vitest'
import { filterOptions, moveOption, menuPosition } from '../../resources/js/Design/selectMenu'

const options = [
    { index: 0, label: 'Seleccionar…', disabled: true },
    { index: 1, label: 'Operación', disabled: false },
    { index: 3, label: 'Gestión comercial', disabled: true },
    { index: 5, label: 'Gestión de proyectos', disabled: false },
]

describe('Menú de selección de Tayka GRC', () => {
    it('filtra sin tildes ni mayúsculas y conserva la identidad y el orden del catálogo', () => {
        expect(filterOptions(options, ' GESTION ')).toEqual(options.slice(2))
        expect(filterOptions(options, 'opéracion')).toEqual([options[1]])
        expect(filterOptions(options, '   ')).toEqual(options)
        expect(filterOptions(options, 'otro')).toEqual([])
    })

    it('omite las opciones deshabilitadas al navegar, incluso al filtrar', () => {
        expect(moveOption(options, -1, 1)).toBe(1)
        expect(moveOption(options, 1, 1)).toBe(5)
        expect(moveOption(options, 5, -1)).toBe(1)
        expect(moveOption(options.slice(2), -1, -1)).toBe(5)
        expect(moveOption(options.slice(0, 1), -1, 1)).toBe(-1)
        expect(moveOption([], 1, -1)).toBe(-1)
    })

    it('abre arriba si falta espacio y ensancha un control compacto dentro de la ventana', () => {
        const panel = menuPosition({ left: 310, width: 64, top: 580, bottom: 624 }, { left: 0, top: 0, width: 390, height: 660 })
        expect(panel.width).toBeGreaterThanOrEqual(200)
        expect(panel.left + panel.width).toBeLessThan(390)
        expect(panel.above).toBe(true)
        expect(panel.maxHeight).toBeLessThan(580)
    })

    it('respeta la ventana visible con zoom o teclado en pantalla', () => {
        const panel = menuPosition({ left: 12, width: 460, top: 155, bottom: 199 }, { left: 20, top: 100, width: 310, height: 290 })
        expect(panel.left).toBeGreaterThanOrEqual(20)
        expect(panel.left + panel.width).toBeLessThan(330)
        expect(panel.above).toBe(false)
        expect(panel.maxHeight).toBeLessThan(191)
    })
})
