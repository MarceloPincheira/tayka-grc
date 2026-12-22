import type { Question } from '../shared/training'

export type CampaignInfo = {
    name: string
    company_id: number
    owner_position_id: number
    starts_on: string
    due_on: string
    objective: string
}

export type Content = {
    material: string
    video_url: string
    presentation: File | null
    attendance_required: '0' | '1'
    minimum_score: number | ''
    quiz: Question[]
}

export type Problem = { field: string; message: string }

export const emptyContent = (): Content => ({
    material: '', video_url: '', presentation: null, attendance_required: '1', minimum_score: '', quiz: [],
})

export function stepForField(field: string) {
    const [key] = field.split(/\.|\[/)
    return ['material', 'video_url', 'presentation', 'attendance_required', 'minimum_score', 'quiz'].includes(key) ? 2 : 1
}

export function campaignError(info: CampaignInfo, count: number): Problem | null {
    if (!info.name.trim()) return { field: 'name', message: 'Escribe el nombre de la campaña.' }
    if (!info.company_id) return { field: 'company_id', message: 'Selecciona la empresa que recibirá la capacitación.' }
    if (!info.owner_position_id) return { field: 'owner_position_id', message: 'Selecciona el cargo responsable de la campaña.' }
    if (!info.starts_on) return { field: 'starts_on', message: 'Indica cuándo comienza la capacitación.' }
    if (!info.due_on) return { field: 'due_on', message: 'Indica la fecha límite para completar el curso.' }
    if (info.due_on < info.starts_on) return { field: 'due_on', message: 'La fecha límite debe coincidir con el inicio o ser posterior.' }
    if (!info.objective.trim()) return { field: 'objective', message: 'Describe qué deben aprender los participantes.' }
    if (!count) return { field: 'areas', message: 'No hay personas para convocar. Revisa la empresa y los filtros de participantes.' }
    return null
}

function safeVideo(value: string) {
    try {
        const url = new URL(value)
        return /^https:\/\//i.test(value) && !url.username && !url.password && !/[\s\\]/.test(value)
    } catch {
        return false
    }
}

export function contentError(content: Content): Problem | null {
    const { material, presentation, video_url, attendance_required, minimum_score, quiz } = content
    if (!material.trim()) return { field: 'material', message: 'Indica qué deben estudiar los participantes.' }
    if (video_url.trim() && !safeVideo(video_url.trim())) return { field: 'video_url', message: 'Usa un enlace HTTPS sin usuario ni contraseña.' }
    if (presentation && (!/\.pdf$/i.test(presentation.name) || !presentation.size || presentation.size > 10 * 1024 * 1024)) {
        return { field: 'presentation', message: 'Elige un archivo PDF con contenido de hasta 10 MB.' }
    }
    const min = quiz.length ? 1 : 0
    if (minimum_score === '' && (attendance_required === '0' || quiz.length)) {
        return { field: 'minimum_score', message: 'Indica el puntaje mínimo para aprobar la evaluación.' }
    }
    if (minimum_score !== '' && (!Number.isInteger(minimum_score) || minimum_score < min || minimum_score > 100)) {
        return { field: 'minimum_score', message: `Usa un puntaje entero entre ${min} y 100.` }
    }
    for (const [i, question] of quiz.entries()) {
        const prefix = `quiz[${i}]`
        if (!question.prompt.trim()) return { field: prefix + '[prompt]', message: `Escribe el enunciado de la pregunta ${i + 1}.` }
        const choices = question.options.map(o => o.trim().toLowerCase())
        const j = choices.findIndex((o, index) => !o || choices.indexOf(o) !== index)
        if (j >= 0) return { field: prefix + `[options][${j}]`, message: `Completa la pregunta ${i + 1} con opciones diferentes.` }
        if (!choices[question.correct]) return { field: prefix + '[correct]', message: `Marca la respuesta correcta de la pregunta ${i + 1}.` }
    }
    return null
}

export function certificateCriteria({ attendance_required, minimum_score, quiz }: Content) {
    const rules = attendance_required === '1' ? ['Registrar la asistencia con evidencia.'] : []
    if (minimum_score !== '') {
        rules.push(quiz.length
            ? `Aprobar el cuestionario en línea con al menos ${minimum_score}/100.`
            : `Registrar una evaluación externa de al menos ${minimum_score}/100 con evidencia.`)
    }
    return rules
}
