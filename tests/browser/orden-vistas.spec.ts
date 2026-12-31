import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('ordena la bitácora conservando el filtro y la dirección al volver', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/bitacora')
    const event = page.getByRole('button', { name: 'Ordenar por Evento de menor a mayor' })
    await event.click({ timeout: 3500 })
    await expect(page).toHaveURL(url => url.searchParams.get('sort') === 'event' && url.searchParams.get('direction') === 'asc')
    await page.getByRole('button', { name: 'Ordenar por Evento de mayor a menor' }).press('Enter')
    await expect(page).toHaveURL(/direction=desc/)
    await page.getByRole('searchbox', { name: 'Evento', exact: true }).fill('audit.read')
    await page.getByRole('button', { name: 'Filtrar', exact: true }).click()
    await expect(page).toHaveURL(url => url.searchParams.get('event') === 'audit.read' && url.searchParams.get('direction') === 'desc')
    await expect(page.locator('main details').first()).toContainText('audit.read')
    const draft = page.getByRole('searchbox', { name: 'Evento', exact: true })
    await draft.fill('otro.evento')
    await page.getByRole('button', { name: 'Ordenar por Autor de menor a mayor' }).click()
    await expect(page).toHaveURL(/sort=actor/)
    expect(new URL(page.url()).searchParams.get('event')).toBe('audit.read')
    await expect(draft).toHaveValue('otro.evento')
})

test('el panel restringe destinos y la matriz abre solo obligaciones visibles', async ({ page }) => {
    await loginOfficer(page)
    await page.route('**/espacio', route => route.fulfill({ json: { records: [], views: [] } }))
    await page.route(url => url.pathname === '/' || url.pathname === '/controles', async route => {
        const response = await route.fetch()
        const body = await response.text()
        const pattern = /(<script data-page="[^"]+" type="application\/json">)([\s\S]*?)(<\/script>)/
        const script = pattern.exec(body)!
        const data = JSON.parse(script[2])
        if (new URL(route.request().url()).pathname === '/') {
            data.props.auth.nav = ['/']
            data.props.risks = [{ id: 10, name: 'Riesgo de ejercicio', method: 'simple', score: null, date: null }]
            data.props.controls = [{ id: 11, code: 'Ej-01', name: 'Revisión', coverage: null, cells: [
                { company: 'Ejemplo', service: 'Pruebas', applicable: true, verified: false, current: null, target: null, history: [] },
            ] }]
            data.props.records.actions = [{ id: 12, name: 'Acción de ejercicio', url: '/acciones?id=12', progress: 0, date: '2026-01-01' }]
        } else {
            const cell = { id: 3, company_id: 1, company: 'Ejemplo', country: 'CL', service: 'Alta', code: 'A.5.1', name: 'Ejemplo' }
            data.props.matrix = [{ id: 2, code: cell.code, name: cell.name, cells: [cell] }]
            data.props.legalCells = [cell]
            data.props.obligations = [{ id: 7, decision_id: cell.id, company_id: cell.company_id, company: cell.company,
                country: cell.country, regulation: 'Norma de prueba', article: 'Art. 1',
                status: 'pending', duty: 'Revisar', valid_from: '2026-01-01', valid_until: '2026-12-31' }]
        }
        await route.fulfill({ response, body: body.replace(pattern, () => script[1] + JSON.stringify(data).replace(/</g, '\\u003c') + script[3]) })
    })
    await page.reload()
    await expect(page.getByRole('region', { name: 'Matriz de riesgos' })).toBeVisible()
    await expect.soft(page.getByRole('link', { name: /Ver matriz|Ver análisis/ })).toHaveCount(0, { timeout: 1500 })
    const main = page.getByRole('main')
    const unavailable = main.locator('a[href^="/acciones"], a[href^="/riesgos"], a[href^="/controles"]')
    await expect.soft(unavailable).toHaveCount(0, { timeout: 1000 })
    for (const name of [/^Riesgos 1/, /^Controles 1/, /^Acciones 1/]) {
        await main.getByRole('button', { name }).click({ timeout: 3000 })
        await expect.soft(unavailable).toHaveCount(0, { timeout: 1000 })
    }
    await page.goto('/controles?tab=legal&item=7')
    const dialog = page.getByRole('dialog', { name: 'Detalle de la obligación' })
    await expect(dialog).toContainText('Norma de prueba', { timeout: 2500 })
    await dialog.getByRole('button', { name: 'Cerrar', exact: true }).click()
    await expect(page).toHaveURL(url => !url.searchParams.has('item'))
    await page.goto('/controles?tab=legal&item=9')
    await expect(page.getByRole('region', { name: 'Obligaciones por control' })).toBeVisible()
    await expect(dialog).toHaveCount(0)
})
