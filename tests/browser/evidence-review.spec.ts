import { expect, test, type Page } from '@playwright/test'
import { loginOfficer } from './auth'
import { openDestination } from './navigation'
import type { EvidenceItem } from '../../resources/js/Pages/Compliance/types'

function request(id: number, schedule: number, status: EvidenceItem['status']): EvidenceItem {
    return {
        id, schedule_id: schedule, decision_id: id, status, title: 'Revisión de accesos ' + schedule,
        company_id: 1, company: 'Filial de prueba', service: 'Portal', code: 'PR-' + id,
        owner_position_id: 2, owner: 'Seguridad', period_from: '2026-01-01', period_until: '2026-01-31',
        original_due_on: '2026-02-01', due_on: '2026-02-01', late: false, can_assign: false,
        can_submit: false, can_follow: true, can_review: false, versions: [], events: [],
    }
}

async function openRequests(page: Page, items: EvidenceItem[]) {
    await loginOfficer(page)
    // Proyección autorizada sintética, sin mutar las solicitudes de otros recorridos.
    await page.route('**/evidencias', async route => {
        const response = await route.fetch()
        const json = await response.json()
        Object.assign(json.props, { items, decisions: [] })
        await route.fulfill({ response, json })
    }, { times: 1 })
    await openDestination(page, 'Cumplimiento', 'Evidencias')
}

test('conserva ocho aprobaciones de diez al filtrar dos pendientes y buscar una sola', async ({ page }) => {
    await openRequests(page, Array.from({ length: 10 }, (_, i) => request(i + 1, 1, i < 8 ? 'approved' : 'open')))
    const batch = page.getByRole('article').filter({ hasText: 'Revisión de accesos 1' })
    await page.getByRole('combobox', { name: 'Estado' }).selectOption('open')
    await expect(batch.getByRole('listitem')).toHaveCount(2)
    await expect(batch).toContainText('8 de 10 aprobadas')
    await expect(batch).toContainText('2 coincidencias')
    await page.getByLabel('Buscar solicitud').fill('PR-10')
    await expect(batch.getByRole('listitem')).toHaveCount(1)
    await expect(batch).toContainText('8 de 10 aprobadas')
    await expect(batch).toContainText('1 coincidencia')
    await expect(batch.getByRole('progressbar')).toHaveAttribute('aria-valuenow', '80')
    await batch.getByRole('button', { name: /Ver detalle/ }).click()
    const dialog = page.getByRole('dialog')
    await expect(dialog.getByRole('button', { name: 'Anterior' })).toBeDisabled()
    await expect(dialog.getByRole('button', { name: 'Siguiente' })).toBeDisabled()
})

test('recorre solo las solicitudes filtradas y devuelve el foco y el desplazamiento al cerrar', async ({ page }) => {
    await openRequests(page, [
        ...Array.from({ length: 12 }, (_, i) => request(i + 1, 1, 'open')),
        request(13, 1, 'approved'), request(14, 2, 'open'), request(15, 2, 'open'),
    ])
    const search = page.getByLabel('Buscar solicitud')
    const status = page.getByRole('combobox', { name: 'Estado' })
    await search.fill('PR-1')
    await status.selectOption('open')
    const origin = page.getByRole('button', { name: /Ver detalle de solicitud PR-12 / })
    await origin.evaluate(element => element.scrollIntoView({ block: 'center' }))
    const position = await page.evaluate(() => scrollY)
    expect(position).toBeGreaterThan(0)
    await origin.press('Enter')
    const dialog = page.getByRole('dialog')
    const previous = dialog.getByRole('button', { name: 'Anterior', exact: true })
    const next = dialog.getByRole('button', { name: 'Siguiente', exact: true })
    await expect(dialog).toContainText('4 de 6')
    await dialog.getByText('Registrar seguimiento', { exact: true }).click()
    const note = dialog.getByLabel('Motivo o detalle')
    await note.fill('Pendiente de revisión')
    page.once('dialog', question => question.dismiss())
    await next.press('Enter')
    await expect(note).toHaveValue('Pendiente de revisión')
    page.once('dialog', question => question.accept())
    await next.press('Enter')
    await expect(dialog).toHaveAccessibleName(/PR-14$/)
    await expect(page).toHaveURL(/request_id=14$/)
    await dialog.getByText('Registrar seguimiento', { exact: true }).click()
    await expect(note).toHaveValue('')
    await next.press('Enter')
    await expect(dialog).toHaveAccessibleName(/PR-15$/)
    await expect(next).toBeDisabled()
    await previous.press('Enter')
    await expect(dialog).toHaveAccessibleName(/PR-14$/)
    await page.keyboard.press('Escape')
    await expect(origin).toBeFocused()
    await expect(search).toHaveValue('PR-1')
    await expect(status).toHaveValue('open')
    await expect(page).not.toHaveURL(/request_id=/)
    await expect.poll(() => page.evaluate(() => scrollY)).toBe(position)
})
