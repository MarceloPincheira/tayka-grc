import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test.use({ hasTouch: true })

test('configura los controles del radar en Madurez y en el Panel ejecutivo', async ({ page }, info) => {
    test.setTimeout(60_000)
    const controls = Array.from({ length: 12 }, (_, index) => {
        const id = index + 1
        const code = 'A.8.' + id
        const name = 'Control de ejercicio ' + id
        const current = index < 6 ? 1 : 3
        const target = 4
        const projected = 4
        const cell = { company: 'Filial de prueba', service: 'Servicio de prueba', applicable: true, current, projected, target }
        return { id, code, name, cell, current, target, projected }
    })
    await page.route(url => url.pathname === '/' || url.pathname === '/controles', async route => {
        const inertia = !!route.request().headers()['x-inertia']
        const response = await route.fetch()
        const markup = inertia ? '' : await response.text()
        const initial = /(<script data-page="[^"]+" type="application\/json">)([\s\S]*?)(<\/script>)/.exec(markup)
        if (!inertia && !initial) return route.fulfill({ response })
        const json = inertia ? await response.json() : JSON.parse(initial![2])
        if (new URL(route.request().url()).pathname === '/') {
            json.props.controls = controls.map(({ id, code, name, cell }) => ({ id, code, name, cells: [cell] }))
            json.props.risks = [{
                id: 1, name: 'Proceso de prueba', method: 'process', scale: 5,
                likelihood: 4, impact: 5, score: 8, maximum: 25, pending: false, critical: false,
                inherent: { scale: 5, likelihood: 4, impact: 5, score: 20, maximum: 25 },
            }, {
                id: 2, name: 'Activo de prueba', method: 'asset', scale: 4,
                likelihood: 3, impact: 2, score: 28, maximum: 80, pending: false, critical: false,
                inherent: { scale: 4, likelihood: 3, impact: 2, score: 28, maximum: 80 },
            }]
        } else {
            json.props.matrix = controls.map(({ id, code, name, cell, current, projected }) => ({
                id, code, name, cells: [{ ...cell, id, control_id: id, code, name, framework: 'annex', current_level: current,
                    history: [{ projected_level: projected }] }],
            }))
            json.props.maturity.radar = controls.map(({ id, current, target }) => ({
                decision_id: id, current, target, gap: target - current,
                reason: id === 1 ? 'Seguimiento del control según la evaluación del alcance. '.repeat(5) : '',
            }))
            const last = json.props.matrix.at(-1).cells[0]
            json.props.matrix.at(-1).cells.push({ ...last, id: 13, service: 'Segundo alcance', current_level: 4, history: [] })
            json.props.maturity.radar.push({ decision_id: 13, current: 4, target: 5, gap: 1 })
        }
        if (initial) {
            const serialized = JSON.stringify(json).replace(/</g, '\\u003c')
            return route.fulfill({ response, body: markup.replace(initial[0], () => initial[1] + serialized + initial[3]) })
        }
        await route.fulfill({ response, json })
    })
    await loginOfficer(page)
    await page.reload()
    const matrix = page.getByRole('region', { name: 'Matriz de riesgos' })
    const method = matrix.getByLabel('Método y escala')
    await expect(method).toBeVisible()
    await method.selectOption('process-5')
    const populated = /Probabilidad 4, impacto 5.*1 riesgo.*Extremo/
    await expect(matrix.getByRole('button', { name: populated })).toHaveClass(/bg-rose-900/)
    await expect(matrix.getByRole('button', { name: populated })).toHaveAccessibleName(/E 1 riesgo/)
    await expect(matrix.getByRole('button', { name: /Probabilidad 5, impacto 5/ })).toHaveAccessibleName(/E 0 riesgos/)
    await expect(matrix.getByRole('button', { name: /Probabilidad 5, impacto 5.*0 riesgos.*Extremo/ })).toHaveClass(/bg-rose-900/)
    await matrix.getByRole('button', { name: 'Inherente', exact: true }).click()
    await expect(matrix.getByRole('button', { name: populated })).toHaveClass(/bg-rose-900/)
    await method.selectOption('asset-4')
    await expect(matrix.getByRole('button', { name: /Amenaza 3, vulnerabilidad 2.*1 riesgo.*Medio/ })).toHaveClass(/bg-warning-soft/)
    await expect(matrix.getByRole('button', { name: /Amenaza 4, vulnerabilidad 4.*Crítico.*Base 16/ })).toHaveClass(/bg-rose-200/)
    await expect(matrix.getByRole('button', { name: /Amenaza 1, vulnerabilidad 1.*Bajo.*Base 1/ })).toHaveClass(/bg-success-soft/)
    await page.getByRole('link', { name: 'Ver análisis', exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Madurez por control' })).toBeVisible()

    const chart = page.getByRole('img', { name: /Radar de nivel/ })
    const chooser = page.getByRole('dialog', { name: 'Controles del radar' })
    async function verifySelection() {
        await expect(chart).toHaveAttribute('data-controls', 'A.8.1,A.8.2,A.8.3,A.8.4,A.8.5,A.8.6')
        await expect(page.getByText('Ver valores del radar', { exact: true })).toHaveCount(0)
        const control = page.getByLabel('A.8.1 · Control de ejercicio 1', { exact: true })
        const tooltip = page.getByRole('tooltip')
        if (info.project.name === 'móvil') await control.tap()
        else await control.hover()
        await expect(tooltip).toBeVisible()
        await expect(tooltip).toContainText('A.8.1 · Control de ejercicio 1')
        await expect(tooltip.locator('dd')).toHaveText(['1', '4', '4', '3'])
        await control.focus()
        await expect(tooltip).toBeVisible()
        await control.press('Escape')
        await expect(tooltip).toHaveCount(0)
        await page.getByRole('button', { name: 'Configurar radar' }).click()
        const search = chooser.getByLabel('Buscar por código o nombre')
        await chooser.getByRole('button', { name: 'Quitar selección' }).click()
        for (const id of [8, 9, 10, 11]) await chooser.getByRole('checkbox', { name: new RegExp('A\\.8\\.' + id + ' ·') }).check()
        const apply = chooser.getByRole('button', { name: 'Aplicar al radar' })
        await expect(apply).toBeDisabled()
        await search.fill('Control de ejercicio 12')
        await chooser.getByRole('checkbox', { name: /A\.8\.12/ }).check()
        await apply.click()
        await expect(chart).toHaveAttribute('data-controls', 'A.8.8,A.8.9,A.8.10,A.8.11,A.8.12')
        await page.getByRole('button', { name: 'Configurar radar' }).click()
        for (const id of [1, 2, 3, 4, 5]) await chooser.getByRole('checkbox', { name: new RegExp('A\\.8\\.' + id + ' ·') }).check()
        await expect(chooser.getByRole('checkbox', { name: /A\.8\.6 ·/ })).toBeDisabled()
        await apply.click()
        const customAxes = 'A.8.8,A.8.9,A.8.10,A.8.11,A.8.12,A.8.1,A.8.2,A.8.3,A.8.4,A.8.5'
        await expect(chart).toHaveAttribute('data-controls', customAxes)
        await page.reload()
        await expect(chart).toHaveAttribute('data-controls', customAxes)
        await page.getByRole('button', { name: 'Configurar radar' }).click()
        await chooser.getByRole('button', { name: 'Usar mayores brechas' }).click()
        await page.reload()
        await expect(chart).toHaveAttribute('data-controls', /A\.8\.6$/)
    }

    await page.getByRole('button', { name: 'Configurar radar' }).click()
    await chooser.getByRole('checkbox', { name: /A\.8\.6 ·/ }).uncheck()
    await chooser.getByRole('checkbox', { name: /A\.8\.7 ·/ }).check()
    await chooser.getByRole('button', { name: 'Aplicar al radar' }).click()
    const replacement = 'A.8.1,A.8.2,A.8.3,A.8.4,A.8.5,A.8.7'
    await expect(chart).toHaveAttribute('data-controls', replacement)
    await page.reload()
    await expect(chart).toHaveAttribute('data-controls', replacement)
    await page.getByRole('button', { name: 'Configurar radar' }).click()
    await chooser.getByRole('button', { name: 'Usar mayores brechas' }).click()

    await verifySelection()
    await expect(page.getByText(/13 de 13 · 0 sin evaluar/)).toBeVisible()
    await expect(page.getByRole('region', { name: 'Niveles de madurez por control' }).getByRole('rowheader')).toHaveCount(12)
    const maturity = page.getByRole('region', { name: 'Niveles de madurez por control' })
    const firstControl = maturity.getByRole('row').filter({ has: page.getByRole('rowheader', { name: /A\.8\.1 ·/ }) })
    await expect(firstControl.getByRole('cell')).toHaveText(['1', '4', '4', '3', 'Mayor brecha', /Seguimiento del control/])
    const multiple = maturity.getByRole('row').filter({ has: page.getByRole('rowheader', { name: /A\.8\.12 ·/ }) })
    await expect(multiple.getByRole('cell')).toHaveText(['3 a 4', /4\s*1 de 2 alcances/, '4 a 5', '1', 'Menor brecha', 'Valores de 2 alcances evaluados.'])
    const columns = async () => maturity.getByRole('columnheader').evaluateAll(headers => headers.map(header => {
        const { x, width } = header.getBoundingClientRect()
        return [x, width]
    }))
    const controlHeader = maturity.getByRole('columnheader', { name: 'Control y alcance' })
    await controlHeader.getByRole('button').click({ timeout: 2500 })
    await expect(controlHeader).toHaveAttribute('aria-sort', 'ascending')
    await expect(maturity.getByRole('rowheader').first()).toContainText('A.8.1 ·')
    await controlHeader.getByRole('button').press('Enter')
    await expect(controlHeader).toHaveAttribute('aria-sort', 'descending')
    await expect(maturity.getByRole('rowheader').first()).toContainText('A.8.12 ·')
    const before = await columns()
    await firstControl.getByRole('button', { name: /Ver alcances/ }).click()
    await expect(maturity.getByRole('button', { name: /A\.8\.1 · Control de ejercicio 1.*Filial de prueba/ })).toBeVisible()
    expect(await columns()).toEqual(before)
    await firstControl.getByRole('button', { name: /Ocultar alcances/ }).click()
    expect(await columns()).toEqual(before)
    await expect(page.getByRole('region', { name: 'Distribución de madurez del Anexo A', exact: true })).toHaveCount(0)
    await page.getByRole('button', { name: 'Elegir controles' }).click()
    const scopes = page.getByRole('dialog', { name: 'Elegir controles' })
    await scopes.getByRole('button', { name: 'Quitar selección' }).click()
    for (const id of [1, 2, 3, 4]) {
        await scopes.getByRole('checkbox', { name: new RegExp('A\\.8\\.' + id + ' ·') }).check()
    }
    await scopes.getByRole('button', { name: 'Aplicar selección' }).click()
    await expect(chart).toHaveCount(0)
    await expect(page.getByText('El radar requiere al menos 5 controles evaluados.')).toBeVisible()
    await expect(page.getByRole('table', { name: 'Valores del radar de madurez' })).toHaveCount(0)
    await expect(maturity.getByRole('rowheader')).toHaveCount(4)
    await page.getByRole('button', { name: 'Ver todos', exact: true }).click()
    await expect(chart).toHaveAttribute('data-controls', /A\.8\.6$/)
    const mobileMenu = page.getByRole('button', { name: 'Abrir menú' })
    if (await mobileMenu.isVisible()) await mobileMenu.click()
    await page.getByRole('link', { name: 'Resumen', exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Panel ejecutivo' })).toBeVisible()
    await verifySelection()
    await expect(page.getByText(/12 de 12 evaluados/)).toBeVisible()
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
    await expect(chart).toBeVisible()
    await page.setViewportSize({ width: 320, height: 735 })
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
    await chart.scrollIntoViewIfNeeded()
    await expect(chart).toBeInViewport({ ratio: 1 })
})
