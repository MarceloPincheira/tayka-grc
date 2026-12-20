import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test('contrae la barra en escritorio, mantiene el acceso y recuerda la elección', async ({ page }) => {
    await loginOfficer(page)
    const sidebar = page.locator('aside')
    const collapse = page.getByRole('button', { name: 'Contraer barra lateral' })
    const expand = page.getByRole('button', { name: 'Expandir barra lateral' })
    const start = (await sidebar.boundingBox())!.width
    const width = (await page.locator('main').boundingBox())!.width
    await expect(collapse).toBeVisible()
    await collapse.press('Enter')
    await expect(expand).toHaveAttribute('aria-expanded', 'false')
    expect((await sidebar.boundingBox())!.width).toBeLessThan(start / 2)
    expect((await page.locator('main').boundingBox())!.width).toBeGreaterThan(width)
    await sidebar.getByRole('link', { name: 'Riesgos' }).click()
    await expect(page).toHaveURL(/riesgos/)
    await page.reload()
    await expect(expand).toBeVisible()
    await expect(sidebar.getByRole('link', { name: 'Riesgos' })).toHaveAttribute('aria-current', 'page')
    await expect(sidebar.getByRole('link', { name: /Mi perfil/ })).toBeVisible()
    await expect(sidebar.getByRole('button', { name: 'Cerrar sesión' })).toBeVisible()
    await reviewPage(page)
    if (process.env.WORKSPACE_SNAPSHOTS) {
        await page.screenshot({ path: test.info().outputPath('barra-compacta.png') })
        await page.setViewportSize({ width: 1440, height: 900 })
        await sidebar.getByRole('link', { name: 'Inventario' }).hover()
        await page.screenshot({ path: test.info().outputPath('barra-compacta-1440.png') })
    }
    await page.setViewportSize({ width: 900, height: 800 })
    await page.getByRole('button', { name: 'Abrir menú' }).click()
    await expect(sidebar).toBeVisible()
    expect((await sidebar.boundingBox())!.width).toEqual(start)
    await page.keyboard.press('Escape')
    await page.setViewportSize({ width: 1280, height: 800 })
    await expand.click()
    await page.reload()
    await expect(collapse).toHaveAttribute('aria-expanded', 'true')
})
