import { expect, test, type Page } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { readFileSync } from 'node:fs'
import { loginEventReader, loginMember, loginOfficer, loginRbac, type RbacProfile } from './auth'

const ledger = '/bitacora/sistema'
const limited = ['P02', 'P03', 'P04', 'P05', 'P06', 'custom', 'tecnico', 'member'] as const
type Actor = Exclude<RbacProfile, 'P01'> | 'member' | 'metadata'
function fixture(): { actors: Record<Actor, number>, action: number } {
    return JSON.parse(readFileSync('storage/framework/testing/browser-identities/event-context.json', 'utf8'))
}

async function openEvents(page: Page) {
    page.setDefaultTimeout(8_000)
    await page.goto('/bitacora')
    const link = page.getByRole('link', { name: 'Eventos del sistema', exact: true })
    await expect(link).toBeVisible()
    await link.click()
    await expect(page).toHaveURL(ledger)
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Eventos del sistema')
    return page.locator('main')
}

test('el OSI distingue los accesos denegados de ocho cuentas de sesión independientes', async ({ browser, page }) => {
    test.setTimeout(180_000)
    const { actors } = fixture()
    expect(new Set(limited.map(key => actors[key])).size).toBe(limited.length)
    for (const key of limited) {
        await test.step(key + ' intenta acceder directamente', async () => {
            const session = await browser.newPage()
            try {
                if (key === 'member') await loginMember(session)
                else await loginRbac(session, key)
                const response = await session.goto(ledger + '?user_id=' + actors.metadata)
                expect(response?.status()).toBe(403)
            } finally {
                await session.close()
            }
        })
    }
    await loginOfficer(page)
    const main = await openEvents(page)
    await main.getByLabel('Operación', { exact: true }).fill('request.completed')
    await main.getByLabel('Tipo de objeto').fill('route')
    await main.getByLabel('ID del objeto').fill('bitacora/sistema')
    await main.getByRole('combobox', { name: 'Resultado' }).selectOption('denied')
    await main.getByRole('combobox', { name: 'Señal de revisión' }).selectOption('access_denied')
    await main.getByRole('button', { name: 'Filtrar', exact: true }).click()
    await expect(page).toHaveURL(/reason=access_denied/)
    for (const key of limited) {
        const actor = page.getByText('#' + actors[key], { exact: true })
        const event = main.locator('details').filter({ has: actor }).first()
        await expect(event.locator('summary')).toContainText('Denegado')
        await event.locator('summary').click()
        for (const field of ['access_denied', 'bitacora/sistema', 'web', 'GET', '403']) {
            await expect(event).toContainText(field)
        }
    }
})

test('P05 cambia un avance y el OSI reconstruye el incidente con el antes y después reservados', async ({ browser, page }) => {
    test.setTimeout(90_000)
    const { actors, action } = fixture()
    const forged = randomUUID()
    const operator = await browser.newPage()
    await loginRbac(operator, 'P05')
    await operator.goto('/acciones?id=' + action)
    const progress = operator.getByRole('progressbar', { name: 'Avance de la acción', exact: true })
    const before = await progress.getAttribute('aria-valuenow')
    expect(['17', '63']).toContain(before)
    const after = before === '17' ? '63' : '17'
    await operator.getByRole('button', { name: 'Actualizar avance' }).click()
    const form = operator.locator('#avance form')
    await form.getByLabel('Avance (%)').fill(after)
    // El cliente propone una cuenta y una correlación ajenas. El servidor debe ignorarlas.
    await form.evaluate((form, fields) => {
        for (const [name, value] of Object.entries(fields)) {
            const input = document.createElement('input')
            Object.assign(input, { type: 'hidden', name, value })
            form.append(input)
        }
    }, { user_id: String(actors.metadata), actor_id: String(actors.metadata), request_id: forged })
    await form.getByRole('button', { name: 'Guardar avance' }).click()
    await expect(progress).toHaveAttribute('aria-valuenow', after)
    await operator.close()

    await loginOfficer(page)
    const main = await openEvents(page)
    await main.getByLabel('ID de usuario').fill(String(actors.P05))
    await main.getByLabel('Tipo de objeto').fill('actions')
    await main.getByLabel('ID del objeto').fill(String(action))
    await main.getByLabel('Operación', { exact: true }).fill('data.update')
    await main.getByRole('button', { name: 'Filtrar', exact: true }).click()
    await expect(page).toHaveURL(/event=data.update/)
    const filtered = page.url()
    const change = main.locator('details').first()
    await expect(change.locator('summary')).toContainText('#' + actors.P05)
    await change.locator('summary').click()
    const field = change.getByRole('list', { name: 'Cambios registrados' }).getByRole('listitem').filter({ hasText: 'progress' })
    await expect(field).toContainText(new RegExp('Antes\\s*' + before + '.*Después\\s*' + after, 's'))
    await change.getByRole('button', { name: 'Seguir correlación' }).click()
    await expect(page).toHaveURL(/request_id=/)
    const correlation = new URL(page.url()).searchParams.get('request_id')
    expect(correlation).toBeTruthy()
    expect(correlation).not.toBe(forged)
    const ignored = main.locator('details').filter({ hasText: 'request.identity_ignored' })
    await expect(ignored.locator('summary')).toContainText('Identidad enviada por el cliente')
    await expect(ignored.locator('summary')).toContainText('#' + actors.P05)
    const request = main.locator('details').filter({ hasText: 'request.completed' })
    await expect(request.locator('summary')).toContainText('acciones/{id}/avance')
    await request.locator('summary').click()
    await expect(request).toContainText('POST')
    await expect(request).toContainText('Correcto')
    const business = main.locator('details').filter({ hasText: 'audit_events' })
    await expect(business.locator('summary')).toContainText('data.insert')
    await business.locator('summary').click()
    await expect(business).toContainText('accion.avance')
    await expect(main.locator('summary').filter({ hasText: 'data.update' }).filter({ hasText: 'actions' })).toHaveCount(1)

    const reader = await browser.newPage()
    await loginEventReader(reader)
    await reader.goto(filtered)
    const metadata = reader.locator('main details').first()
    await expect(metadata.locator('summary')).toContainText('data.update')
    await metadata.locator('summary').click()
    await expect(metadata).toContainText('El detalle de los cambios está reservado al OSI.')
    await expect(metadata.getByRole('list', { name: 'Cambios registrados' })).toHaveCount(0)
    const props = await reader.locator('script[data-page]').evaluate(element => JSON.parse(element.textContent!).props)
    expect(props.canInspect).toBe(false)
    expect(props.rows.data[0]).not.toHaveProperty('details')
    expect(props.rows.data[0]).not.toHaveProperty('db_role')
    await reader.close()
})

test('el OSI reconoce un cambio directo sin atribuirlo al último usuario', async ({ page }) => {
    const { action } = fixture()
    await loginOfficer(page)
    const main = await openEvents(page)
    await main.getByLabel('Tipo de objeto').fill('actions')
    await main.getByLabel('ID del objeto').fill(String(action))
    await main.getByLabel('Operación', { exact: true }).fill('data.update')
    await main.getByLabel('Señal de revisión').selectOption('unattributed_change')
    await main.getByRole('button', { name: 'Filtrar', exact: true }).click()
    await expect(page).toHaveURL(/reason=unattributed_change/)
    const change = main.locator('details').first()
    await expect(change.locator('summary')).toContainText('Sin cuenta atribuida')
    await change.locator('summary').click()
    await expect(change).toContainText('database')
    await expect(change).toContainText('Rol de conexión')
    await expect(change).toContainText('Sin correlación')
    await expect(change.getByRole('button', { name: 'Seguir correlación' })).toHaveCount(0)
    const progress = change.getByRole('listitem').filter({ hasText: 'progress' })
    await expect(progress).toContainText(/Antes\s*63.*Después\s*17/s)
})
