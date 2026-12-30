import { searchText } from '../../Workspace/types'
import { shortDate } from '../shared/types'
import { passedEvaluation, type Campaign, type Entry } from './program'

export type ParticipantStatus = 'all' | 'pending' | 'late' | 'passed'

export function filterParticipants(assignments: Entry[], search: string, status: ParticipantStatus) {
    const query = searchText(search)
    return assignments.filter(entry => {
        if (status === 'passed' && !entry.passed_at) return false
        if (status === 'pending' && entry.passed_at) return false
        if (status === 'late' && !entry.overdue) return false
        return !query || searchText([entry.participant, ...entry.positions].join(' ')).includes(query)
    })
}

export function progressLabel(course: Pick<Campaign, 'version' | 'attendance_required' | 'minimum_score'>, entry: Entry) {
    if (entry.passed_at) return 'Completada el ' + shortDate(entry.passed_at)
    const attendance = course.attendance_required && !entry.attended_at
    const evaluation = course.minimum_score !== null && !passedEvaluation(course, entry)
    if (attendance && evaluation) return 'Faltan asistencia y evaluación'
    if (attendance) return 'Falta asistencia'
    if (evaluation) return 'Falta evaluación'
    return 'Pendiente de acreditación'
}
