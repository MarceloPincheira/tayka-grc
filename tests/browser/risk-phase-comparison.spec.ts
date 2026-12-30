import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('agrega ambas fases y conserva la escala al filtrar escenarios', async ({ page }, info) => {
    await loginOfficer(page)
    const point = (id: number, scale: number, likelihood: number, impact: number, score: number, factors?: object) => ({
        id, scale, likelihood, impact, score, factors, assessed_on: '2025-11-15', support: {},
    })
    const asset = { confidentiality: 5, integrity: 5, availability: 4 }
    const process = { exposure: 1, frequent: 1, participation: 1, incidents: 0, severity: 5 }
    const protection = { control_type: 'specific', application: 4, monitoring: 4, responsibility: 4, prevention: 4, documentation: 4 }
    const records = [
        { id: 1001, name: 'Activo de ejercicio', method: 'asset', inherent: point(1, 4, 3, 3, 42, asset), residual: point(2, 4, 3, 2, 28, asset) },
        { id: 1002, name: 'Proceso de ejercicio', method: 'process', inherent: point(3, 5, 4, 5, 20, process), residual: point(4, 5, 4, 5, 8, { ...process, ...protection }) },
        { id: 1005, name: 'Otro proceso de ejercicio', method: 'process', inherent: point(8, 5, 5, 5, 25, process), residual: point(9, 5, 4, 5, 11.2, { ...process, ...protection }) },
        { id: 1003, name: 'Escenario simple', method: 'simple', inherent: point(5, 6, 4, 5, 20), residual: point(6, 5, 2, 4, 8) },
        { id: 1006, name: 'Activo con impacto moderado', method: 'asset', inherent: point(10, 4, 1, 1, 3, asset) },
        { id: 1007, name: 'Activo con impacto alto', method: 'asset', inherent: point(11, 4, 1, 1, 5, asset) },
        { id: 1004, name: 'Residual pendiente', method: 'asset', inherent: point(7, 4, 3, 3, 42, asset) },
    ].map(record => ({ company: 'Filial ficticia', owner: 'Responsable de ejercicio', pending: false, manage: record.id !== 1001, ...record }))
    await page.route(url => url.pathname === '/riesgos', async route => {
        const response = await route.fetch()
        const json = await response.json()
        json.props.records = records
        await route.fulfill({ response, json })
    })
    await page.getByRole('link', { name: 'Ver matriz', exact: true }).click()

    const panel = page.getByRole('region', { name: 'Distribución de riesgos' })
    const select = panel.getByLabel('Método y escala')
    const inherent = panel.getByRole('article', { name: 'Riesgo inherente', exact: true })
    const residual = panel.getByRole('article', { name: 'Riesgo residual actual', exact: true })
    await select.selectOption('process-5')
    await expect(select).toHaveValue('process-5')
    await expect(inherent.getByRole('columnheader')).toHaveText(['1', '2', '3', '4', '5'])
    await expect(inherent.getByRole('rowheader')).toHaveText(['5', '4', '3', '2', '1'])
    await expect(residual.getByRole('rowheader')).toHaveText(['5', '4', '3', '2', '1'])
    await expect(residual.getByRole('columnheader')).toHaveText(['1', '2', '3', '4', '5'])
    await expect(inherent.getByRole('cell')).toHaveCount(26)
    await expect(residual.getByRole('cell')).toHaveCount(26)
    const axes = await inherent.getByRole('table').evaluate(table => ({
        x: table.querySelector('th[scope=col]')!.getBoundingClientRect().top,
        lastRow: [...table.querySelectorAll('th[scope=row]')].at(-1)!.getBoundingClientRect().bottom,
    }))
    expect(axes.x).toBeGreaterThanOrEqual(axes.lastRow)
    async function verifyTiles(scale: number) {
        if (scale <= 5) {
            const hidden = await panel.getByRole('region', { name: /Cuadrícula/ }).evaluateAll(regions =>
                regions.map(region => region.scrollWidth - region.clientWidth),
            )
            expect(hidden).toEqual([0, 0])
        }
        const tiles = await panel.locator('tbody td > *').evaluateAll(nodes =>
            nodes.map(node => {
                const { width, height } = node.getBoundingClientRect()
                const minimum = parseFloat(getComputedStyle(node).minHeight)
                return { width, height, minimum, clipped: node.scrollHeight > node.clientHeight || node.scrollWidth > node.clientWidth }
            }),
        )
        expect(tiles).toHaveLength(2 * scale ** 2)
        const side = tiles[0].width
        for (const { width, height, minimum, clipped } of tiles) {
            expect(clipped).toBe(false)
            expect(Math.abs(width - side)).toBeLessThan(1)
            expect(minimum).toBeGreaterThanOrEqual(48)
            expect(Math.abs(height - Math.max(minimum, side * 9 / 16))).toBeLessThan(1)
        }
    }
    await verifyTiles(5)
    const viewport = page.viewportSize()!
    await page.setViewportSize({ ...viewport, width: info.project.name === 'móvil' ? 320 : 1366 })
    await verifyTiles(5)
    await page.setViewportSize(viewport)
    await expect(inherent.getByRole('button', { name: /Probabilidad 5.*Impacto 5.*Base 25.*1.*Prom. 25/ })).toBeVisible()
    const shared = residual.getByRole('button', { name: /Probabilidad 4.*Impacto 5.*Base 20.*2.*Prom. 9,6/ })
    await expect(shared.locator(':scope > *')).toHaveText(['Base 20', '2', 'Prom. 9,6'])
    await expect(shared).toHaveAccessibleName(/Base 20 · 2 · Prom. 9,6 · Extremo/)
    await expect(shared).toHaveAccessibleDescription('2 riesgos · Puntaje promedio 9,6')
    await expect(shared).toHaveClass(/bg-rose-900/)
    const emptyExtreme = residual.getByRole('group', { name: /Probabilidad 5.*Impacto 5.*0 riesgos.*Base 25 · Extremo/ })
    await expect(emptyExtreme).toHaveClass(/bg-rose-900/)
    await shared.click()
    const dialog = page.getByRole('dialog')
    await expect(dialog.getByRole('link', { name: 'Proceso de ejercicio', exact: true })).toHaveAttribute('href', '/riesgos?id=1002')
    await expect(dialog.getByRole('link', { name: 'Otro proceso de ejercicio' })).toBeVisible()
    await dialog.getByRole('button', { name: 'Cerrar' }).click()

    const first = (await inherent.boundingBox())!
    const second = (await residual.boundingBox())!
    if (info.project.name === 'móvil') {
        expect(second.y).toBeGreaterThanOrEqual(first.y + first.height)
    } else {
        expect(second.x).toBeGreaterThanOrEqual(first.x + first.width)
    }
    const state = page.getByRole('combobox', { name: 'Estado de evaluación', exact: true })
    const list = page.getByRole('table', { name: 'Matriz de riesgos', exact: true })
    const matrixBox = (await panel.boundingBox())!
    expect((await state.boundingBox())!.y).toBeGreaterThanOrEqual(matrixBox.y + matrixBox.height)
    const distributions = await panel.innerText()
    await state.evaluate(el => { el.scrollIntoView({ block: 'center' }); el.focus({ preventScroll: true }) })
    const position = () => state.evaluate(el => {
        const { x, y } = el.getBoundingClientRect()
        return [Math.round(x), Math.round(y), window.scrollY]
    })
    const initial = await position()
    expect(initial[2]).toBeGreaterThan(0)
    await state.selectOption('Sin evaluar')
    await expect(page.getByText('Sin coincidencias', { exact: true })).toBeVisible()
    expect.soft(await position()).toEqual(initial)
    await expect(state).toBeFocused()
    await page.getByRole('button', { name: 'Limpiar filtros' }).click()
    await expect(state).toHaveValue('')
    expect.soft(await position()).toEqual(initial)
    await expect.soft(state).toBeFocused({ timeout: 1000 })
    await state.selectOption('Sin residual')
    await expect(list.getByRole('link', { name: 'Proceso de ejercicio', exact: true })).toHaveCount(0)
    await expect(list.getByRole('link', { name: 'Residual pendiente', exact: true })).toBeVisible()
    expect.soft(await position()).toEqual(initial)
    await expect(panel).toHaveText(distributions, { useInnerText: true })
    await state.selectOption('Evaluado')
    await expect(list.getByRole('link', { name: 'Residual pendiente', exact: true })).toHaveCount(0)
    await expect(list.getByRole('link', { name: 'Proceso de ejercicio', exact: true })).toBeVisible()
    await expect(panel).toHaveText(distributions, { useInnerText: true })
    await state.selectOption('')
    await expect(panel).toHaveText(distributions, { useInnerText: true })

    const headers = list.getByRole('columnheader')
    await expect(headers).toHaveCount(6, { timeout: 1500 })
    for (const header of await headers.all()) {
        await header.click()
        await expect(header).toHaveAttribute('aria-sort', 'ascending')
        await header.press('Enter')
        await expect(header).toHaveAttribute('aria-sort', 'descending')
    }

    const search = page.getByRole('textbox', { name: 'Buscar', exact: true })
    await search.fill('Residual pendiente')
    await expect(select).toHaveValue('process-5')
    await expect(residual.getByRole('columnheader')).toHaveCount(5)
    await expect(inherent.getByRole('button')).toHaveCount(0)
    await expect(residual.getByRole('button')).toHaveCount(0)
    await expect(residual.getByRole('cell').filter({ hasText: /^Base 1\s*0\s*—$/ })).toHaveCount(1)
    await select.selectOption('asset-4')
    await expect(inherent.getByRole('columnheader')).toHaveCount(4)
    await expect(inherent.getByRole('button', { name: /Amenaza 3.*Vulnerabilidad 3.*Base 9.*1.*Prom. 42/ })).toBeVisible()
    await expect(residual.getByRole('columnheader')).toHaveCount(4)
    await verifyTiles(4)
    await expect(residual.getByRole('button')).toHaveCount(0)
    await state.selectOption('Sin evaluar')
    await page.getByRole('button', { name: 'Limpiar filtros' }).click()
    await expect(state).toBeFocused({ timeout: 1000 })
    await expect(search).toHaveValue('')
    const low = inherent.getByRole('button', { name: /Amenaza 1.*Vulnerabilidad 1.*Base 1.*2.*Prom. 4/ })
    await expect(low).toHaveAccessibleName(/Base 1 · 2 · Prom. 4 · Bajo/)
    await expect(low).toHaveAccessibleDescription('2 riesgos · Puntaje promedio 4')
    await expect(low).toHaveClass(/bg-success-soft/)
    for (const phase of [inherent, residual]) {
        await expect(phase.getByRole('group', { name: /Amenaza 4.*Vulnerabilidad 4.*Base 16 · Crítico/ })).toHaveClass(/bg-rose-200/)
    }
    await expect(residual.getByRole('group', { name: /Amenaza 1.*Vulnerabilidad 1.*Base 1 · Bajo/ })).toHaveClass(/bg-success-soft/)
    await expect(panel.getByText('Color según la base de cada celda')).toBeVisible()
    await select.selectOption('simple-6')
    await expect(panel.getByText(/sin bandas de color/i)).toBeVisible()
    await expect(inherent.getByRole('columnheader')).toHaveCount(6)
    await expect(residual.getByRole('columnheader')).toHaveCount(6)
    await verifyTiles(6)
    await expect(inherent.getByRole('button', { name: /Probabilidad 4.*Impacto 5.*Base 20.*1.*Prom. 20/ })).toBeVisible()
    await expect(residual.getByRole('button')).toHaveCount(0)
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
})

test('la escala de cien niveles permite recorrer ambas fases en tramos con ejes comunes', async ({ page }) => {
    if (page.viewportSize()!.width < 400) await page.setViewportSize({ width: 320, height: 720 })
    await loginOfficer(page)
    const point = (likelihood: number, impact: number) => ({ likelihood, impact, scale: 100, score: likelihood * impact })
    const records = Array.from({ length: 10 }, (_, index) => ({
        id: index + 1, name: 'Riesgo de ejemplo ' + (index + 1), company: 'Empresa ficticia', method: 'simple',
        owner: 'Responsable de ejercicio', pending: false, manage: true,
        inherent: point(100 - index, index + 11),
        residual: index ? null : point(1, 100),
    }))
    await page.route(url => url.pathname === '/riesgos', async route => {
        const response = await route.fetch()
        const json = await response.json()
        json.props.records = records
        await route.fulfill({ response, json })
    })
    await page.getByRole('link', { name: 'Ver matriz', exact: true }).click()
    const panel = page.getByRole('region', { name: 'Distribución de riesgos' })
    await expect(panel.getByLabel('Método y escala')).toHaveValue('simple-100')
    const inherent = panel.getByRole('article', { name: 'Riesgo inherente' })
    const residual = panel.getByRole('article', { name: 'Riesgo residual actual' })
    await expect(inherent.locator('tbody td')).toHaveCount(100)
    await expect(residual.locator('tbody td')).toHaveCount(100)
    await expect(panel.getByText(/ejes resumidos/i)).toBeVisible()
    await expect(panel.getByText(/sin bandas de color/i)).toBeVisible()
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
    await expect(inherent.getByRole('button', { name: /Probabilidad 100.*Impacto 11 .*1 · Prom. 1100/ })).toBeVisible()
    await panel.getByLabel('Filas de probabilidad').selectOption({ index: 1 })
    await panel.getByLabel('Columnas de impacto').selectOption({ index: 1 })
    for (const phase of [inherent, residual]) {
        await expect(phase.getByRole('rowheader')).toHaveText(['1'])
        await expect(phase.getByRole('columnheader')).toHaveText(['100'])
    }
    await residual.getByRole('button', { name: /Probabilidad 1 .*Impacto 100.*1 · Prom. 100/ }).click()
    const dialog = page.getByRole('dialog')
    await expect(dialog.getByRole('link', { name: 'Riesgo de ejemplo 1' })).toBeVisible()
    await dialog.getByRole('button', { name: 'Cerrar' }).click()
    const search = page.getByRole('textbox', { name: 'Buscar', exact: true })
    await search.fill('Sin resultados en la escala')
    await expect(panel.getByText('Sin evaluaciones en esta escala.')).toBeVisible()
    await search.fill('Riesgo de ejemplo 2')
    await expect(inherent.getByRole('columnheader')).toHaveText(['12'])
    await expect(residual.getByRole('rowheader')).toHaveText(['99'])
    await expect(residual.getByRole('group', { name: /0 riesgos · Base 1188/ })).toBeVisible()
})
