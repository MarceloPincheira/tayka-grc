export type PositionId = number | string | null | undefined

export function positionConflict(owner: PositionId, custodian: PositionId, original?: Record<string, string>) {
    const id = Number(owner)
    if (!id || id !== Number(custodian)) return false
    // Una corrección de otros datos puede conservar una asignación anterior a la regla.
    return id !== Number(original?.owner_position_id) || id !== Number(original?.custodian_position_id)
}
