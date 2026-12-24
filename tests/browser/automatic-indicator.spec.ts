import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('incorpora una métrica del sistema y guarda su medición para un período', async ({ page }) => {
    const name = 'Indicador de ejercicio ' + randomUUID().slice(0, 8)
    const main = page.getByRole('main')
    await loginOfficer(page)
    await page.goto('/?view=indicadores')
    await expect(main.getByRole('heading', { name: 'Indicadores', exact: true })).toBeVisible()
    await main.getByRole('button', { name: 'Nuevo indicador' }).click()
    const editor = page.getByRole('dialog', { name: 'Nuevo indicador' })
    await editor.getByLabel('Empresa').selectOption({ label: 'Lectura Norte' })
    await editor.getByLabel('Fuente de medición').selectOption({ label: 'Lecturas documentales confirmadas' })
    await editor.getByRole('textbox', { name: 'Nombre', exact: true }).fill(name)
    await editor.getByRole('button', { name: 'Guardar indicador' }).click()
    await expect(editor).toBeHidden()
    const indicator = main.locator('details').filter({ has: page.locator('summary').filter({ hasText: name }) })
    await expect(indicator.locator('summary')).toContainText('Sin mediciones en el período')
    await indicator.getByLabel('Inicio del período').fill('2000-01-01')
    await indicator.getByLabel('Fin del período').fill('2000-01-31')
    await indicator.getByRole('button', { name: 'Calcular y registrar' }).click()
    await expect(indicator.locator('summary')).toContainText('0 lecturas')
    await expect(indicator.getByText('01/01/2000 al 31/01/2000 · 0 lecturas', { exact: true })).toBeVisible()
    await main.getByLabel('Filtrar indicadores').selectOption('manual')
    await expect(indicator).toHaveCount(0)
    await main.getByLabel('Filtrar indicadores').selectOption('calculated')
    await expect(indicator).toBeVisible()
})
