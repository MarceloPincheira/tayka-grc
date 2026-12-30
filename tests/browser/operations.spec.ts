import { test, expect } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('abre el mapa desde un activo y las campañas desde Accesos', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/operaciones')
    await expect(page).toHaveURL('/inventario')
    await expect(page.getByRole('link', { name: 'Relaciones y eficacia' })).toHaveCount(0)
    const row = page.locator('main article').filter({ hasText: 'Archivo regional interno' }).first()
    await row.locator('details > summary').first().click()
    await row.getByRole('button', { name: 'Explorar dependencias' }).click()
    await expect(page.getByRole('heading', { name: /Impacto y relaciones.*Archivo regional interno/ })).toBeVisible()
    await page.getByText('Mapa de impacto entre módulos', { exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Archivo regional interno', exact: true })).toBeVisible()
    await page.goto('/operaciones?tab=revisiones')
    await expect(page).toHaveURL('/accesos?panel=campanas')
    await expect(page.getByRole('heading', { name: 'Recertificación de accesos' })).toBeVisible()
    const create = page.getByRole('button', { name: 'Abrir campaña' })
    await expect(create).toBeVisible()
    const title = 'Recertificación de prueba ' + randomUUID().slice(0, 8)
    await page.getByLabel('Campaña', { exact: true }).fill(title)
    await page.getByLabel('Próxima revisión', { exact: true }).fill('2099-12-30')
    await create.click()
    const campaign = page.locator('summary').filter({ hasText: title })
    await expect(campaign).toBeVisible()
    const response = await page.request.get('/operaciones/contexto/campanas/0', { headers: { Accept: 'application/json' } })
    expect(response.ok()).toBe(true)
    const { campaigns } = await response.json()
    const id = campaigns.find((item: { name: string }) => item.name === title)?.id
    expect(id).toBeTruthy()
    await page.goto('/accesos?campana=' + id)
    await expect(campaign).toBeVisible()
})
