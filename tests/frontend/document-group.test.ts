import { expect, it } from 'vitest'
import { documentIdentity } from '../../resources/js/Pages/Compliance/Documents/libraryContent'

it('identifica la versión común por el nombre guardado aunque no se vea su empresa de registro', () => {
    const version = { company_id: 7, sgsi_group_name: 'Grupo del Faro' }
    expect(documentIdentity(version, [{ id: 7, name: 'Taller Azul' }])).toBe('Grupo del Faro')
    expect(documentIdentity(version, [])).toBe('Grupo del Faro')
})

it('conserva la empresa de las versiones anteriores sin mostrar un identificador desconocido', () => {
    const version = { company_id: 7, sgsi_group_name: null }
    expect(documentIdentity(version, [{ id: 7, name: 'Taller Azul' }])).toBe('Taller Azul')
    expect(documentIdentity(version, [{ id: 8, name: 'Taller Verde' }])).toBeUndefined()
})
