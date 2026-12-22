import { expect, it } from 'vitest'
import { noticeRow } from '../../resources/js/Pages/Workspace/Shared/notices'

const notice = {
    id: 7,
    message: 'Se aprobó la versión solicitada.',
    created_at: '2026-08-04T09:00:00Z',
    action: null,
    read_at: null,
}

it('un aviso informativo explica la situación y permite marcarlo leído sin abrir una URL antigua', () => {
    const old = { ...notice, url: '/evidencias', hint: 'La versión aún no se ha publicado.' }
    const row = noticeRow(old)
    expect(row.open).toBeNull()
    expect(row.hint).toBe(old.hint)
    expect(row.readUrl).toBe('/bandeja/7')
})

it('un aviso leído sin acción queda como información, incluso si no trae explicación', () => {
    const row = noticeRow({ ...notice, action: '   ', read_at: notice.created_at })
    expect(row.open).toBeNull()
    expect(row.readUrl).toBeNull()
    expect(row.hint).toBe('Aviso informativo')
})

it.each(['Publicar versión', 'Revisar versión', 'Leer documento', 'Abrir curso', 'Abrir registro'])(
    'ofrece «%s» mediante la apertura del aviso y conserva la lectura manual independiente',
    action => {
        const pending = noticeRow({ ...notice, action })
        expect(pending.open).toEqual({ label: action, href: '/bandeja/7/abrir' })
        expect(pending.hint).toBeNull()
        expect(pending.readUrl).toBe('/bandeja/7')
        const read = noticeRow({ ...notice, action, read_at: notice.created_at })
        expect(read.open).toEqual(pending.open)
        expect(read.readUrl).toBeNull()
    },
)
