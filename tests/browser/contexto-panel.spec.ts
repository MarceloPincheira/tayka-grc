import { expect, test, type Page } from '@playwright/test'
import { loginOfficer } from './auth'

async function panel(page: Page, props: object) {
    await loginOfficer(page)
    await page.route(url => url.pathname === '/', async route => {
        const response = await route.fetch()
        const body = await response.text()
        const pattern = /(<script data-page="[^"]+" type="application\/json">)([\s\S]*?)(<\/script>)/
        const script = pattern.exec(body)!
        const data = JSON.parse(script[2])
        Object.assign(data.props, { perspective: 'osi', controls: [], risks: [], commitments: [] }, props)
        await route.fulfill({ response, body: body.replace(pattern, () => script[1] + JSON.stringify(data).replace(/</g, '\\u003c') + script[3]) })
    })
    await page.goto('/')
}

test('el inicio sin empresas ofrece el alta y omite los atajos que necesitan datos', async ({ page }) => {
    await panel(page, { companies: [], records: undefined })
    await expect(page.getByRole('link', { name: /Abrir organización/ })).toBeVisible()
    await expect(page.getByRole('button', { name: /Revisar brechas/ })).toHaveCount(0)
})

test('el panel compara el plazo con Hasta y traduce cantidades y estados', async ({ page }) => {
    await panel(page, {
        today: '2026-04-10', filter: { until: '2026-04-05' },
        records: {
            actions: ['2026-04-04', '2026-04-05'].map((date, id) => ({ id, date, name: 'Plazo ' + id, progress: 10, url: '/acciones?id=' + id })),
            incidents: [{ id: 3, name: 'Aviso', date: '2026-04-05', status: 'en_proceso', progress: null, url: '/incidentes?id=3' }],
            findings: [{ id: 4, name: 'Revisión', date: '2026-04-05', status: 'abierto', progress: null, url: '/auditorias?id=4' }],
        },
    })
    const main = page.locator('main')
    await expect(main.getByText(/Venció el/)).toHaveCount(1)
    await expect(main.getByText('1 plazo vencido')).toBeVisible()
    await expect(main.getByText(/avance actual/i)).toBeVisible()
    await main.getByRole('button', { name: /Incidentes.*1 hallazgo\b/ }).click()
    await expect(main.getByText('En proceso', { exact: true })).toBeVisible()
})

test('la matriz mantiene empresa, método y prioridad relativa entre escalas', async ({ page }) => {
    const companies = [{ id: 31, name: 'Filial de prueba' }, { id: 32, name: 'Otra filial' }]
    const records = [
        { id: 1, method: 'process', scale: 5, likelihood: 4, impact: 3, score: 12 },
        { id: 2, method: 'simple', scale: 2, likelihood: 2, impact: 2, score: 4 },
        { id: 3, method: 'asset', scale: 4, likelihood: 3, impact: 2, score: 28 },
        { id: 4, method: 'asset', scale: 4, likelihood: 3, impact: 2, score: 28 },
    ].map(point => ({
        id: point.id, method: point.method, inherent: point, residual: point, projected: point, name: 'Caso ' + point.id,
        company_id: point.id === 4 ? 32 : 31, company: companies[point.id === 4 ? 1 : 0].name, owner: 'Responsable',
    }))
    await panel(page, { filter: { company: '31', until: '2026-04-05' }, companies, risks: records.slice(0, 3).map(r => ({ ...r.residual, name: r.name })) })
    await page.route(url => url.pathname === '/riesgos', async route => {
        const response = await route.fetch()
        const json = await response.json()
        Object.assign(json.props, { records, companies })
        await route.fulfill({ response, json })
    })
    const main = page.locator('main')
    const method = main.getByLabel('Método y escala')
    await method.selectOption('asset-4')
    await main.getByRole('link', { name: 'Ver matriz', exact: true }).click()
    const table = main.getByRole('table', { name: 'Matriz de riesgos', exact: true })
    await expect(table).toBeVisible()
    await expect(method).toHaveValue('asset-4')
    await expect(table.getByText('Caso 4')).toHaveCount(0)
    await expect(main.getByText(/datos vigentes/i)).toBeVisible()
    const rows = table.locator('tbody tr')
    for (const field of ['Inherente', 'Residual actual', 'Proyectado']) {
        const column = table.getByRole('columnheader', { name: field })
        await column.click()
        await expect(rows.first()).toContainText('Caso 3')
        await column.click()
        await expect(rows.first()).toContainText('Caso 2')
    }
    const search = main.getByLabel('Buscar', { exact: true })
    await search.fill('sin coincidencias')
    await expect(table).toHaveCount(0)
    await search.clear()
    await expect(rows.first()).toContainText('Caso 2')
    await expect(method).toHaveValue('asset-4')
})

test('la empresa implícita del alcance se conserva y el umbral distingue un solo riesgo', async ({ page }) => {
    await panel(page, {
        filter: { scope: '16', critical: '80' },
        companies: [{ id: 31, name: 'Empresa de prueba' }],
        scopes: { '16': { name: 'Alcance de prueba', company: 31, from: '2020-01-01', until: '2099-12-31' } },
        risks: [{ id: 1, name: 'Riesgo de prueba', critical: true, method: 'process', scale: 5, impact: 5, likelihood: 4, score: 20 }],
    })
    const link = page.getByRole('link', { name: 'Ver matriz', exact: true })
    const destination = new URL(await link.getAttribute('href') ?? '', page.url())
    expect.soft(destination.searchParams.get('company')).toBe('31')
    await expect(page.locator('main').getByText('1 crítico', { exact: true })).toBeVisible()
})
