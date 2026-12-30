type Scalar = string | number | boolean | null
type Change = { redacted: true } | { before: Scalar; after: Scalar }

export type SystemEvent = {
    id: number
    occurred_at: string
    actor_id: number | null
    actor: string | null
    source: string
    request_id: string | null
    event: string
    object_type: string
    object_id: string | null
    result: 'ok' | 'denied' | 'failed'
    reason: string | null
    db_role?: string
    details?: {
        job_id?: string
        operation?: string
        method?: string
        status?: number
        changes?: Record<string, Change>
    }
}

export const reasons = {
    unattributed_change: 'Cambio sin atribución',
    privilege_change: 'Cambio de privilegios',
    audit_mutation: 'Alteración de la bitácora',
    table_truncated: 'Vaciado de tabla',
    untrusted_actor: 'Identidad enviada por el cliente',
    access_denied: 'Acceso denegado',
    request_failed: 'Solicitud fallida',
    authentication_failed: 'Autenticación fallida',
    job_failed: 'Tarea fallida',
}

const results = { ok: 'Correcto', denied: 'Denegado', failed: 'Fallido' }

export function resultLabel(result: SystemEvent['result']) {
    return results[result]
}

export function reasonLabel(reason: string) {
    return Object.hasOwn(reasons, reason) ? reasons[reason as keyof typeof reasons] : reason
}

export function changeValue(change: Change, side: 'before' | 'after') {
    if ('redacted' in change) return 'Valor reservado'
    const value = change[side]
    if (value == null) return 'Sin valor'
    if (value === '') return 'Texto vacío'
    if (typeof value === 'boolean') return value ? 'Sí' : 'No'
    return String(value)
}

export function correlationQuery(requestId: string | null) {
    return requestId ? { request_id: requestId } : undefined
}
