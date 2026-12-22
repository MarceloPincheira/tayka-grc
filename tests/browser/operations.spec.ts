import { test, expect } from '@playwright/test'
import { loginOfficer } from './auth'
test('explora relaciones y abre revisiones sin perder el alcance', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/operaciones')
    const main = page.getByRole('main')
    await expect(main.getByRole('heading', { name: 'Relaciones y eficacia' })).toBeVisible()
    await main.getByLabel('Buscar origen').fill('Archivo regional')
    await expect(main.getByRole('button', { name: /Archivo regional Norte/ }).first()).toBeVisible()
    await main.getByRole('button', { name: 'Revisiones', exact: true }).click()
    await expect(main.getByRole('heading', { name: 'Reevaluación de proveedores' })).toBeVisible()
})
