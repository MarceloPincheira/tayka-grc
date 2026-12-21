export function questionnaireStep(reviewed: boolean, confirmed: number, total: number) {
    if (reviewed) return { tab:'entregas', label:'Ver entregas' }
    if (!total) return null
    const remaining = total - confirmed
    return remaining
        ? { tab:'respuestas', label:remaining === 1 ? 'Ver 1 pendiente' : 'Ver '+remaining+' pendientes' }
        : { tab:'revision', label:'Ver revisión' }
}

export function evidenceStep(status: string, canSubmit: boolean, canReview: boolean) {
    if (status === 'review' && canReview) return 'Revisar evidencia'
    if (status === 'open' && canSubmit) return 'Adjuntar evidencia'
    if (status === 'observed' && canSubmit) return 'Adjuntar corrección'
    return null
}
