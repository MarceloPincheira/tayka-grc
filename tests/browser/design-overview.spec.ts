import { readFile } from 'node:fs/promises'
import { expect, test } from '@playwright/test'

test.afterEach(async ({ page }) => {
    expect(await page.pageErrors()).toEqual([])
})

test('permite navegar desde la portada con el menú lateral o el menú móvil', async ({ page }, testInfo) => {
    await page.goto('/diseno')
    await expect(page.getByRole('heading', { level: 1, name: 'Sistema de diseño' })).toBeVisible()
    const menu = page.getByRole('button', { name: 'Abrir menú' })
    const buttons = page.getByRole('navigation').getByRole('link', { name: 'Botones' })
    if (testInfo.project.name === 'móvil') {
        await expect(buttons).toBeHidden()
        await menu.click()
    } else {
        await expect(menu).toBeHidden()
    }
    await buttons.click()
    await expect(page).toHaveURL(/\/diseno#botones$/)
    await expect(page.getByRole('heading', { level: 1, name: 'Botones' })).toBeVisible()
})

test('filtra secciones, enfoca el título al pulsar Enter y permite cerrar la búsqueda con Escape', async ({ page }) => {
    await page.goto('/diseno')
    await page.getByRole('button', { name: 'Buscar en la guía' }).click()
    const dialog = page.getByRole('dialog')
    const search = dialog.getByRole('searchbox')
    await expect(search).toBeFocused()
    const colors = dialog.getByText('Colores', { exact: true })
    await expect(colors).toBeVisible()
    await search.fill('botones')
    await expect(colors).toBeHidden()
    await expect(dialog.getByText('Botones', { exact: true })).toBeVisible()
    await search.press('Enter')
    await expect(dialog).toBeHidden()
    await expect(page).toHaveURL(/\/diseno#botones$/)
    await expect(page.getByRole('heading', { level: 1, name: 'Botones' })).toBeFocused()

    await page.keyboard.press('Control+k')
    await expect(search).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(dialog).toBeHidden()
})

test('intercambia los colores de texto y fondo y actualiza los dos resultados de contraste', async ({ page }) => {
    await page.goto('/diseno#colores')
    const contrast = page.getByRole('region', { name: 'Contraste de texto' })
    const text = contrast.getByRole('combobox', { name: 'Color del texto' })
    const background = contrast.getByRole('combobox', { name: 'Color de fondo' })
    const results = contrast.getByRole('status').getByText(/^(Cumple|No cumple)$/)
    await expect(text).toHaveValue('brand')
    await expect(background).toHaveValue('white')
    await expect(results).toHaveText(['Cumple', 'Cumple'])
    await contrast.getByRole('button', { name: 'Intercambiar colores' }).click()
    await expect(text).toHaveValue('white')
    await expect(background).toHaveValue('brand')
    await text.selectOption('brand')
    await expect(results).toHaveText(['No cumple', 'No cumple'])
    await background.selectOption('sun')
    await expect(results).toHaveText(['No cumple', 'Cumple'])
})

test('descarga desde la cabecera el JSON de colores, tipografía y espaciado', async ({ page }) => {
    await page.goto('/diseno')
    const button = page.getByRole('button', { name: 'Descargar tokens' })
    await expect(button).toBeInViewport()
    const pending = page.waitForEvent('download')
    await button.click()
    const download = await pending
    expect(download.suggestedFilename()).toBe('tayka-grc-tokens.json')
    const tokens = JSON.parse(await readFile(await download.path(), 'utf8'))
    expect(tokens).toMatchObject({
        colors: { brand: '#08796B' },
        typography: { display: 'Manrope' },
        spacing: [4, 8, 12, 16, 20, 24, 32, 40, 48, 64],
    })
})
