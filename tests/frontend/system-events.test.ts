import { expect, it } from 'vitest'
import { changeValue, correlationQuery, reasonLabel, resultLabel } from '../../resources/js/Pages/Workspace/systemEvents'

it('conserva ceros, distingue valores vacíos y marca los datos reservados', () => {
    expect(changeValue({ before: 0, after: false }, 'before')).toBe('0')
    expect(changeValue({ before: 0, after: false }, 'after')).toBe('No')
    expect(changeValue({ before: null, after: '' }, 'before')).toBe('Sin valor')
    expect(changeValue({ before: null, after: '' }, 'after')).toBe('Texto vacío')
    expect(changeValue({ redacted: true }, 'after')).toBe('Valor reservado')
})

it('explica señales y resultados sin interpretar una señal como un rechazo', () => {
    expect(reasonLabel('privilege_change')).toBe('Cambio de privilegios')
    expect(reasonLabel('unattributed_change')).toBe('Cambio sin atribución')
    expect(reasonLabel('untrusted_actor')).toBe('Identidad enviada por el cliente')
    expect(reasonLabel('other_signal')).toBe('other_signal')
    expect(resultLabel('ok')).toBe('Correcto')
    expect(resultLabel('denied')).toBe('Denegado')
    expect(resultLabel('failed')).toBe('Fallido')
})

it('sigue únicamente la correlación y permite ver resultados de otras operaciones', () => {
    const id = 'a00a657d-c421-4962-a2d0-44b381c8df59'
    expect(correlationQuery(id)).toEqual({ request_id: id })
    expect(correlationQuery(null)).toBeUndefined()
})
