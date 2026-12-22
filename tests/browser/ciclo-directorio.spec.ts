import { randomUUID } from 'node:crypto'
import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('filtrar el directorio no cambia de ficha hasta elegir una coincidencia', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/organizacion?tab=personas')
    const main = page.locator('main')
    const name = 'Integrante de pruebas ' + randomUUID().slice(0, 8)
    await main.getByRole('button', { name: 'Crear ficha' }).click()
    const dialog = page.getByRole('dialog', { name: 'Nueva ficha personal' })
    await dialog.getByLabel('Nombre completo').fill(name)
    await dialog.getByRole('button', { name: 'Guardar ficha' }).click()
    await expect(page).toHaveURL(url => url.pathname === '/organizacion'
        && url.searchParams.get('tab') === 'personas' && /^\d+$/.test(url.searchParams.get('persona') ?? ''))
    const original = page.url()
    await page.reload()
    const finder = main.getByRole('searchbox', { name: /Buscar por nombre/ })
    const other = 'Titular de pruebas'
    await expect(main.getByRole('heading', { name })).toBeVisible()
    await finder.fill(other)
    await expect(main.getByRole('article')).toHaveCount(0)
    await expect(main.getByRole('button', { name: 'Editar ficha' })).toHaveCount(0)
    await expect(main.getByText('Selecciona una persona de la lista para ver su ficha.')).toBeVisible()
    const originalId = new URL(original).searchParams.get('persona')
    await expect(page).toHaveURL(url => url.searchParams.get('persona') === originalId)
    await main.getByRole('button', { name: 'Limpiar búsqueda' }).click()
    await expect(main.getByRole('heading', { name })).toBeVisible()
    await finder.fill(other)
    await main.getByRole('button', { name: /Titular de pruebas/ }).press('Enter')
    await expect(main.getByRole('heading', { name: other })).toBeFocused()
    await expect(page).toHaveURL(url => /^\d+$/.test(url.searchParams.get('persona') ?? '')
        && url.searchParams.get('persona') !== originalId)
    await page.reload()
    await expect(main.getByRole('heading', { name: other })).toBeVisible()
})
