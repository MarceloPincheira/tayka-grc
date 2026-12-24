import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test('el buscador abre la pestaña sugerida y conserva la búsqueda de registros', async ({ page }) => {
    await loginOfficer(page)
    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC' })
    const suggestions = page.getByRole('navigation', { name: 'Secciones sugeridas' })
    const main = page.getByRole('main')
    await search.fill('procesos')
    await expect(suggestions.getByRole('link', { name: /Procesos/ })).toBeVisible()
    await search.press('ArrowDown')
    await expect(suggestions.getByRole('link', { name: /Procesos/ })).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(search).toBeFocused()
    await expect(suggestions).toBeHidden()
    await search.press('ArrowDown')
    await page.keyboard.press('Enter')
    await expect(page).toHaveURL('/inventario?tab=processes')
    await expect(main.getByRole('button', { name: 'Procesos', exact: true })).toHaveAttribute('aria-pressed', 'true')

    await page.setViewportSize({ width: 320, height: 735 })
    await search.fill('plantillas')
    await expect(suggestions).toBeInViewport({ ratio: 1 })
    await reviewPage(page)
    await page.mouse.click(5, 300) // Margen libre junto a las sugerencias.
    await expect(suggestions).toBeHidden()
    await search.fill('calendario')
    await search.press('Enter')
    await expect(suggestions).toBeHidden()
    await main.getByRole('link', { name: 'Mi trabajo' }).click()
    await expect(page).toHaveURL('/mi-trabajo')
    await page.getByRole('button', { name: 'Abrir menú' }).click()
    await expect(page.getByRole('navigation', { name: 'Secciones' }).locator('[aria-current="page"]')).toHaveText('Mi trabajo')
    await page.keyboard.press('Escape')
    await search.fill('plantillas')
    await suggestions.getByRole('link', { name: /Plantillas/ }).click()
    await expect(page).toHaveURL('/evidencias?view=plantillas')
    await expect(main.getByRole('button', { name: 'Plantillas', exact: true })).toHaveAttribute('aria-current', 'page')
})

test('los campos del panel y del inventario caben en sus paneles a 320 px', async ({ page }) => {
    await loginOfficer(page)
    await page.setViewportSize({ width: 390, height: 844 })
    await expect(page.getByRole('region', { name: 'Análisis GAP' })).toBeVisible()
    await page.evaluate(() => document.fonts.ready)
    await page.setViewportSize({ width: 320, height: 735 })
    expect.soft(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
    for (const url of ['/', '/inventario', '/accesos?panel=campanas']) {
        await page.goto(url)
        await expect(page.locator('main h1').first()).toBeVisible()
        await reviewPage(page, false)
        const clipped = await page.locator('main label:not(.sr-only)').evaluateAll(labels =>
            labels.filter(el => el.clientWidth && el.scrollWidth > el.clientWidth + 1).map(el => el.textContent?.trim().slice(0, 26)))
        expect.soft(clipped, url).toEqual([])
    }
})
