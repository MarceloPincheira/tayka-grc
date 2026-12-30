import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

if (process.env.WORKSPACE_UX === '1') {
    for (const method of ['asset', 'process']) {
        test('evalúa, verifica y simula por ' + method, async ({ page }, info) => {
            test.setTimeout(75_000)
            await loginOfficer(page)
            await page.setViewportSize({ width: 1440, height: 920 })
            await page.goto('/riesgos')
            const main = page.getByRole('main')
            const button = (name: string) => main.getByRole('button', { name, exact: true })
            const field = (key: string) => main.locator('[name="' + key + '"]:visible')
            const factor = (key: string) => field('factors[' + key + ']')
            const asset = method === 'asset'
            const name = asset ? 'Evaluación del directorio' : 'Evaluación de altas de usuarios'
            await button('Registrar riesgo').click()
            await expect(field('method')).toBeVisible()
            await field('method').selectOption(method)
            await field('company_id').selectOption({ label: '[Ejemplo] Nexo Norte' })
            await field('name').fill(name)
            await field('owner_position_id').selectOption({ label: '[Ejemplo] OSI' })
            await field(method + '_id').selectOption({ index: 1 })
            await expect(field(asset ? 'process_id' : 'asset_id')).toHaveCount(0)
            await field('threat').fill('Acceso indebido')
            await field('vulnerability').fill('Permisos sin revisar')
            await button('Registrar riesgo').click()
            await main.getByRole('link', { name, exact: true }).click()
            await main.getByText('Evaluar riesgo o simular cambios', { exact: true }).click()
            await expect(field('kind')).toHaveValue('inherente')
            const initial = asset
                ? { confidentiality: 5, integrity: 4, availability: 2, threat: 4, vulnerability: 2 }
                : { exposure: 1, frequent: 1, participation: 1, incidents: 0, severity: 5 }
            for (const [key, value] of Object.entries(initial)) await factor(key).selectOption(String(value))
            const summary = main.getByRole('region', { name: 'Cálculo de la evaluación' })
            await expect(summary).toContainText(asset ? '29,33 / 80' : '20 / 25')
            await field('justification').fill('Exposición anterior a la revisión de permisos.')
            await button('Registrar evaluación').click()
            await expect(main.getByText(/Historial de evaluaciones · 1/)).toBeVisible()
            await field('kind').selectOption('residual')
            await main.getByRole('checkbox', { name: /Revisión de privilegios/ }).check()
            if (asset) {
                await factor('threat').selectOption('2')
                await factor('vulnerability').selectOption('1')
            } else {
                await factor('control_type').selectOption('specific')
                for (const key of ['application', 'monitoring', 'responsibility', 'prevention', 'documentation']) await factor(key).selectOption('4')
            }
            await expect(summary).toContainText(asset ? '7,33 / 80' : '8 / 25')
            await field('justification').fill('Revisión periódica con respaldo vigente.')
            await button('Registrar evaluación').click()
            await expect(main.getByText(/Historial de evaluaciones · 2/)).toBeVisible()
            await field('kind').selectOption('simulacion')
            if (asset) await factor('threat').selectOption('1')
            else await factor('control_type').selectOption('general')
            await expect(summary).toContainText(asset ? '3,67 / 80' : '17 / 25')
            await field('justification').fill('Escenario privado.')
            await button('Guardar borrador privado').click()
            await expect(main.getByText(/Historial de evaluaciones · 3/)).toBeVisible()
            await page.reload()
            await expect(main.getByRole('group', { name: 'Matriz de riesgo inherente', exact: true })).toBeVisible()
            await expect(main.getByRole('group', { name: 'Matriz de riesgo residual actual', exact: true })).toBeVisible()
            await expect(main).toContainText(asset ? '7,33 / 80' : '8 / 25')
            await reviewPage(page)
            if (process.env.WORKSPACE_SNAPSHOTS) {
                await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }))
                await expect(main.getByRole('heading', { name: /Matriz de riesgo ·/ })).toBeInViewport()
                await page.screenshot({ path: info.outputPath(method + '.png'), animations: 'disabled' })
            }
            await main.getByText(/Historial de evaluaciones · 3/).click()
            await expect(main.getByRole('article').filter({ hasText: 'Escenario privado.' })).toContainText(asset ? 'Confidencialidad' : 'Prevención')
        })
    }
}
