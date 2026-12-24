import { describe, expect, it } from 'vitest'
import {
    classifications, draftVersionRows, referenceVersionRows, versionApprovalDate, type VersionRow,
} from '../../resources/js/Pages/Compliance/Documents/versionRows'

const row: VersionRow = {
    number: 1, author: 'Autor <externo> & editor', approver: 'Revisión técnica',
    approved_on: '02/03/2026', classification: 'Pública', published: true,
}

describe('Control de versiones de documentos con diseño', () => {
    it('ordena la fecha de aprobación cronológicamente y deja pendientes sin fecha', () => {
        expect(versionApprovalDate('31/12/2025')).toBe('2025-12-31')
        expect(versionApprovalDate('02/01/2026')).toBe('2026-01-02')
        expect(versionApprovalDate('Sin registrar')).toBeNull()
        expect(versionApprovalDate('Pendiente')).toBeNull()
    })

    it('muestra un ejemplo en el diseñador sin inventar autor ni aprobación', () => {
        expect(referenceVersionRows).toEqual([{
            number: 1, author: 'Por asignar', approver: 'Pendiente', approved_on: 'Pendiente',
            classification: 'Sin clasificar', published: false,
        }])
    })

    it('ofrece solo las clasificaciones admitidas y permite retirar una selección anterior', () => {
        expect(classifications).toEqual({
            '': 'Sin clasificar', public: 'Pública', internal: 'Interna', confidential: 'Confidencial', restricted: 'Restringida',
        })
        expect(draftVersionRows(2, 'Responsable', '', [row]).map(item => item.classification)).toEqual(['Sin clasificar', 'Pública'])
    })

    it('antepone un borrador del actor sin heredar la aprobación y conserva solo publicaciones anteriores', () => {
        const history = [
            row, { ...row, number: 4, published: false }, { ...row, number: 3 },
            { ...row, number: 6 }, { ...row, number: 5 },
        ]
        expect(draftVersionRows(5, 'Nombre largo '.repeat(12) + '& equipo', 'confidential', history)).toEqual([
            { number: 5, author: 'Nombre largo '.repeat(12) + '& equipo', approver: 'Pendiente', approved_on: 'Pendiente',
                classification: 'Confidencial', published: false },
            history[2], row,
        ])
        expect(history.map(item => item.number)).toEqual([1, 4, 3, 6, 5])
    })
})
