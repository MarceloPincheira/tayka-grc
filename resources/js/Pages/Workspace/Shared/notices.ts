import type { Notice } from '../types'

export function noticeRow(notice: Notice) {
    const base = '/bandeja/' + notice.id
    const action = notice.action?.trim()
    return {
        id: notice.id,
        message: notice.message,
        created_at: notice.created_at,
        open: action ? { label: action, href: base + '/abrir' } : null,
        hint: action ? null : notice.hint?.trim() || 'Aviso informativo',
        readUrl: notice.read_at ? null : base,
    }
}
