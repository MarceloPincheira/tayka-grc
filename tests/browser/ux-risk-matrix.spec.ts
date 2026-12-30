import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

if (process.env.WORKSPACE_UX === '1') {
    test('compara fases en la misma cuadrícula y abre la ficha desde una celda', async ({ page }, info) => {
        await loginOfficer(page)
        await page.goto('/riesgos')
        const panel = page.getByRole('region', { name: 'Distribución de riesgos' })
        const selector = panel.getByLabel('Método y escala')
        const search = page.getByRole('textbox', { name: 'Buscar', exact: true })
        await selector.selectOption('simple-5')
        const inherent = panel.getByRole('article', { name: 'Riesgo inherente', exact: true })
        const residual = panel.getByRole('article', { name: 'Riesgo residual actual', exact: true })
        await search.fill('Privilegios excesivos')
        await expect(inherent.getByRole('button', { name: /Probabilidad 4.*Impacto 5.*Prom. 20/ })).toBeVisible()
        await expect(residual.getByRole('button', { name: /Probabilidad 2.*Impacto 5.*Prom. 10/ })).toBeVisible()
        await search.fill('Sin coincidencia para la matriz')
        await expect(inherent.getByRole('button')).toHaveCount(0)
        await expect(residual.getByRole('columnheader')).toHaveCount(5)
        await search.fill('Reactivación de cuentas')
        await expect(selector).toHaveValue('simple-5')
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await page.setViewportSize({ width: 1512, height: 960 })
            await page.screenshot({ path: info.outputPath('riesgos.png'), animations: 'disabled' })
        }
        await residual.getByRole('button', { name: /Probabilidad 3.*Impacto 4.*Base 12.*Prom. 12/ }).click()
        await page.getByRole('dialog').getByRole('link', { name: /Reactivación de cuentas/ }).click()
        await expect(page).toHaveURL(/riesgos\?id=/)
        const matrix = page.getByRole('group', { name: 'Matriz de riesgo proyectado', exact: true })
        await expect(matrix).toBeVisible()
        await expect(matrix.getByRole('radio')).toHaveCount(25)
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await matrix.scrollIntoViewIfNeeded()
            await page.screenshot({ path: info.outputPath('ficha.png'), animations: 'disabled' })
        }
    })
}
