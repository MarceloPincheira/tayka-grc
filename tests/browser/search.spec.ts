import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('el atajo de búsqueda respeta campos y diálogos y conserva la selección al recargar', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/inventario')
    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC', exact: true })
    const main = page.getByRole('main')
    const editor = page.getByRole('searchbox', { name: 'Buscar en Activos' })
    await editor.focus()
    await page.keyboard.press('Control+k')
    await expect(editor).toBeFocused()

    await page.getByRole('button', { name: 'Nuevo registro' }).click()
    const dialog = page.getByRole('dialog')
    const save = dialog.getByRole('button', { name: 'Guardar registro' })
    await save.focus()
    await page.keyboard.press('Meta+k')
    await expect(save).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(dialog).toBeHidden()

    for (const key of ['Control+k', 'Meta+k']) {
        await main.focus()
        await page.keyboard.press(key)
        await expect(search).toBeFocused()
    }
    await search.fill('Archivo regional')
    await search.press('Enter')
    await expect(main.getByRole('heading', { name: 'Búsqueda', exact: true })).toBeVisible()
    const company = main.getByRole('combobox', { name: 'Empresa', exact: true })
    const selected = await company.selectOption({ label: 'Lectura Norte' })
    await expect(page).toHaveURL(url => url.pathname === '/buscar'
        && url.searchParams.get('q') === 'Archivo regional' && url.searchParams.get('company') === selected[0])
    const north = main.getByRole('link', { name: /Archivo regional Norte/ })
    const south = main.getByRole('link', { name: /Archivo regional Sur/ })
    await expect(north).toBeVisible()
    await expect(south).toHaveCount(0)
    await page.reload()
    await expect(company).toHaveValue(selected[0])
    await expect(search).toHaveValue('Archivo regional')
    await expect(north).toBeVisible()
    await expect(south).toHaveCount(0)
    await main.getByRole('button', { name: 'Limpiar filtros' }).click()
    await expect(south).toBeVisible()
    await north.click()
    await expect(main.getByRole('heading', { name: /Impacto y relaciones/ })).toContainText('Archivo regional Norte')
})
