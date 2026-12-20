import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

if (process.env.WORKSPACE_UX === '1') {
    test('la matriz y sus referencias siguen al escenario y a los filtros del listado', async ({ page }, info) => {
        await loginOfficer(page)
        await page.goto('/riesgos')
        const panel = page.getByRole('region', { name: 'Matriz del escenario' })
        const selector = panel.getByLabel('Escenario de riesgo')
        const search = page.getByRole('textbox', { name: 'Buscar', exact: true })
        await expect(panel).toBeVisible()
        await expect(panel.getByRole('group', { name: 'Matriz de riesgo' })).toBeVisible()
        const risk = selector.locator('option').filter({ hasText: 'Privilegios excesivos' })
        await selector.selectOption((await risk.getAttribute('value'))!)
        await expect(panel.locator('dl > div').filter({ has: page.getByText('Residual actual', { exact: true }) })).toContainText('10 / 25')
        await expect(panel.locator('dl > div').filter({ hasText: 'Riesgo inherente' })).toContainText('20 / 25')
        await search.fill('Cuentas de servicio sin responsable')
        await expect(selector.locator('option:checked')).toContainText('Cuentas de servicio sin responsable')
        await expect(panel.locator('dl > div').filter({ has: page.getByText('Residual actual', { exact: true }) })).toContainText('8 / 25')
        await search.fill('Sin coincidencia para la matriz')
        await expect(panel).toHaveCount(0)
        await search.fill('Reactivación de cuentas')
        await expect(panel).toBeVisible()
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await page.setViewportSize({ width: 1512, height: 960 })
            await page.screenshot({ path: info.outputPath('riesgos.png'), animations: 'disabled' })
        }
        await panel.getByRole('link', { name: 'Abrir escenario' }).click()
        await expect(page).toHaveURL(/riesgos\?id=/)
        const matrix = page.getByRole('group', { name: /Matriz de riesgo/ })
        await expect(matrix).toBeVisible()
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await matrix.scrollIntoViewIfNeeded()
            await page.screenshot({ path: info.outputPath('ficha.png'), animations: 'disabled' })
        }
    })
}
