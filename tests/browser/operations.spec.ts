import { test, expect } from '@playwright/test'
import { loginOfficer } from './auth'
test('explora relaciones y abre revisiones sin perder el alcance', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/operaciones')
    const main = page.getByRole('main')
    await expect(main.getByRole('heading', { name: 'Relaciones y eficacia' })).toBeVisible()
    const company = await main.getByRole('combobox', { name: 'Empresa', exact: true }).selectOption({ label: 'Lectura Norte' })
    await main.getByLabel('Buscar origen').fill('Archivo regional')
    await expect(main.getByRole('button', { name: /Archivo regional Norte/ }).first()).toBeVisible()
    await main.getByRole('button', { name: /Archivo regional Norte/ }).first().click()
    await main.getByRole('button', { name: 'Revisiones', exact: true }).click()
    await expect(page).toHaveURL(url => url.searchParams.get('tab') === 'revisiones' && url.searchParams.get('company') === company[0]
        && url.searchParams.has('origin') && !url.searchParams.has('q'))
    await page.reload()
    await expect(main.getByRole('heading', { name: 'Reevaluación de proveedores' })).toBeVisible()
    await main.getByRole('button', { name: 'Mapa de impacto', exact: true }).click()
    await expect(main.getByRole('button', { name: /Archivo regional Norte/, pressed: true })).toHaveCount(1)
})
