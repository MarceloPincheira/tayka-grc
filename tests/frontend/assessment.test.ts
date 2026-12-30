import { describe, expect, it } from 'vitest'
import { assessmentDraft, commonMeasures } from '../../resources/js/Pages/Compliance/Controls/assessment'
import { maturityScale } from '../../resources/js/Pages/Compliance/Maturity/maturityScale'

describe('Nueva evaluación de un control', () => {
    const last = {
        current_level: 0, target_level: 4, justification: 'Prueba de revisión',
        projected_level: null, projected_reason: null, target_reason: null,
        version_id: 12, document_version_id: 8,
    }
    const simple = { detailed: false, projected_level: '', projected_reason: '', target_reason: '' }
    const detailed = { ...last, projected_level: 0, projected_reason: 'Falta capacidad', target_reason: 'Medición exigida' }

    it('no copia la descripción histórica al formulario de evaluación', () => {
        const previous = { ...last, measure: 'Texto anterior' }
        expect(assessmentDraft(previous, [], [])).not.toHaveProperty('measure')
        expect(previous.measure).toBe('Texto anterior')
    })

    it('compara las medidas por identidad aunque tengan el mismo nombre', () => {
        const measures = [
            { id: 1, name: 'Recuperación', applications: [{ decision_id: 3 }] },
            { id: 2, name: 'Recuperación', applications: [{ decision_id: 4 }] },
            { id: 3, name: 'Copias', applications: [{ decision_id: 3 }, { decision_id: 4 }] },
        ]
        expect(commonMeasures(measures, [3, 4])).toEqual([measures[2]])
        expect(commonMeasures(measures, [])).toEqual([])
    })

    it('parte de los datos de la evaluación seleccionada, incluido el nivel cero', () => {
        expect(assessmentDraft(last, [{ id: 11 }, { id: 12 }], [{ id: 8 }])).toEqual({ ...last, ...simple })
    })

    it('recupera el análisis detallado con una proyección cero y los tres motivos', () => {
        expect(assessmentDraft(detailed, [{ id: 12 }], [{ id: 8 }])).toEqual({ ...detailed, detailed: true })
        expect(assessmentDraft(detailed, [], [])).toMatchObject({
            current_level: '', projected_level: '', target_level: '', version_id: '',
        })
        expect(detailed.projected_level).toBe(0)
    })

    it('presenta los seis niveles en orden con un criterio propio', () => {
        expect(maturityScale.map(item => item.level)).toEqual([0, 1, 2, 3, 4, 5])
        expect(maturityScale.map(item => item.name)).toEqual([
            'Incompleto', 'Ejecutado', 'Gestionado', 'Establecido', 'Predecible', 'Innovador',
        ])
        expect(new Set(maturityScale.map(item => item.criterion.trim()).filter(Boolean)).size).toBe(6)
    })

    it('conserva los niveles para elegir otro respaldo sin sustituir versiones por su cuenta', () => {
        expect(assessmentDraft(last, [{ id: 15 }], [{ id: 3 }])).toEqual({
            ...last, ...simple, version_id: '', document_version_id: '',
        })
    })

    it('separa el resumen histórico de los campos que se pueden enviar sin evidencia disponible', () => {
        const draft = assessmentDraft(last, [], [])
        expect(draft).toMatchObject({ current_level: '', target_level: '', version_id: '' })
        expect(last.current_level).toBe(0)
    })

    it('deja vacía la primera evaluación aunque haya documentos y evidencias disponibles', () => {
        expect(assessmentDraft(undefined, [{ id: 12 }], [{ id: 8 }])).toEqual({
            ...simple, current_level: '', target_level: '', justification: '', version_id: '', document_version_id: '',
        })
    })
})
