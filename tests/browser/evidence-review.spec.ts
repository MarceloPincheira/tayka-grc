import { expect, test, type Page } from '@playwright/test'
import { loginOfficer } from './auth'
import { openDestination } from './navigation'
import type { EvidenceItem } from '../../resources/js/Pages/Compliance/types'

function request(id: number, schedule: number, status: EvidenceItem['status']): EvidenceItem {
    return {
        id, schedule_id: schedule, decision_id: id, status, title: 'Revisión de accesos ' + schedule,
        company_id: 1, company: 'Filial de prueba', service: 'Portal', code: 'PR-' + id,
        control_name: 'Accesos de prueba', control_url: null, is_mine: false,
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

test('prioriza los atrasos y filtra por empresa, control, cargo y período sin perder la acción', async ({ page }) => {
    const overdue = {
        ...request(23, 3, 'open'), late: true, can_submit: true, is_mine: true,
        company_id: 2, company: 'Empresa del sur', owner_position_id: 3, owner: 'Operaciones',
        control_url: '/controles?tab=cobertura&decision_id=23',
    }
    await openRequests(page, [request(21, 1, 'open'), request(22, 2, 'review'), overdue])
    const main = page.getByRole('main')
    const entries = main.getByRole('button', { name: /Ver detalle de solicitud/ })
    await expect(entries.first()).toHaveAccessibleName(/PR-23.*Adjuntar evidencia/)
    await main.getByRole('button', { name: /Atrasadas/ }).click()
    await expect(entries).toHaveCount(1)
    await main.getByRole('button', { name: /Más filtros/ }).click()
    const filter = (name: string) => main.getByRole('combobox', { name, exact: true })
    await filter('Empresa').selectOption({ label: 'Empresa del sur' })
    await filter('Control').selectOption({ label: 'PR-23' })
    await filter('Responsable').selectOption({ label: 'Operaciones' })
    const from = main.getByLabel('Período desde')
    await from.fill('2026-02-01')
    await expect(entries).toHaveCount(0)
    await from.fill('2026-01-01')
    await expect(entries).toHaveCount(1)
    await entries.click()
    const detail = page.getByRole('dialog')
    await expect(detail.getByRole('link', { name: 'Abrir control' })).toHaveAttribute('href', overdue.control_url)
    await expect(detail.getByRole('button', { name: 'Presentar evidencia' })).toBeVisible()
    await page.keyboard.press('Escape')
    await expect(entries).toBeFocused()
    await expect(from).toHaveValue('2026-01-01')
    await main.getByRole('button', { name: 'Limpiar filtros' }).click()
    await expect(entries).toHaveCount(3)
    await entries.filter({ hasText: 'Ver detalle' }).first().click()
    await expect(detail.getByRole('link', { name: 'Abrir control' })).toHaveCount(0)
})

test.describe('Solicitud en pantalla táctil', () => {
    test.use({ hasTouch: true })

    test('adjuntar y hacer seguimiento sin desplazar el panel a los lados', async ({ page }, testInfo) => {
        const large = testInfo.project.name === 'móvil'
        await page.setViewportSize({ width: large ? 320 : 390, height: 690 })
        if (large) await page.addInitScript(() => localStorage.setItem('tayka-grc.accessibility.v1', JSON.stringify({ text: true })))
        await page.emulateMedia({ colorScheme: 'dark' })
        const rows = Array.from({ length: 100 }, (_, i) => ({
            ...request(i + 1, 1, 'open'), can_submit: true, is_mine: true, can_assign: true,
            service: 'Plataforma de verificación de registros y seguimiento de pruebas',
            control_url: '/controles?tab=cobertura&decision_id=' + (i + 1),
        }))
        await openRequests(page, rows)
        await page.getByRole('button', { name: /Ver detalle de solicitud/ }).nth(5).tap()
        const dialog = page.getByRole('dialog')
        const reader = dialog.getByRole('region').first()
        const nav = dialog.getByRole('group', { name: 'Recorrer solicitudes' })
        const position = nav.locator('p')
        await expect(position).toContainText('6 de 100')
        await page.evaluate(() => document.fonts.ready)
        const upload = dialog.locator('input[type=file]')
        await upload.setInputFiles({ name: 'documento'.repeat(15) + '.txt', mimeType: 'text/plain', buffer: Buffer.from('Contenido de ejemplo') })
        const date = dialog.getByLabel('Válida hasta')
        await expect(date).toHaveAttribute('type', 'date')
        await expect(date).toHaveAttribute('required', '')
        await date.fill('2099-01-01')
        const checkWidth = async () => {
            const metrics = await reader.evaluate(el => {
                const style = getComputedStyle(el)
                const rect = el.getBoundingClientRect()
                const left = rect.left + parseFloat(style.paddingLeft)
                const right = rect.left + el.clientWidth - parseFloat(style.paddingRight)
                const outside = Array.from(el.querySelectorAll<HTMLElement>('input, textarea, select, summary, button, article > div'))
                    .filter(field => field.getClientRects().length)
                    .filter(field => {
                        const r = field.getBoundingClientRect()
                        return r.left < left - 1 || r.right > right + 1
                    }).map(field => field.getAttribute('name') ?? field.tagName)
                el.scrollLeft = 60
                return { overflow: el.scrollWidth - el.clientWidth, left: el.scrollLeft, outside, bounce: style.overscrollBehaviorX }
            })
            expect.soft(metrics).toEqual({ overflow: 0, left: 0, outside: [], bounce: 'none' })
        }
        await checkWidth()
        const counter = await position.evaluate(el => el.getBoundingClientRect().height / parseFloat(getComputedStyle(el).lineHeight))
        expect.soft(counter).toBeLessThan(1.1)
        const send = dialog.getByRole('button', { name: 'Presentar evidencia' })
        await send.scrollIntoViewIfNeeded()
        await expect(send).toBeInViewport()
        await expect(nav).toBeInViewport()
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await page.screenshot({ path: testInfo.outputPath('solicitud.png'), animations: 'disabled' })
        }
        for (const control of [send, nav.getByText('Siguiente'), dialog.getByRole('button', { name: 'Cerrar', exact: true })]) {
            const box = await control.boundingBox()
            expect.soft(box!.height).toBeGreaterThanOrEqual(48)
            expect.soft(box!.width).toBeGreaterThanOrEqual(48)
        }
        await dialog.getByText('Registrar seguimiento o solicitar una prórroga').tap()
        await expect(dialog.getByLabel('Fecha propuesta')).toBeVisible()
        await checkWidth()
        await page.setViewportSize({ width: 430, height: 750 })
        await checkWidth()
        page.once('dialog', question => question.accept())
        await nav.getByText('Siguiente').tap()
        await expect(position).toContainText('7 de 100')
        await expect(date).toHaveValue('')
        await checkWidth()
    })
})
