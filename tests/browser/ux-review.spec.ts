import { test, expect } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

// bin/review-ux prepara su propia base y un oficial con contenido de ejemplo.
if (process.env.WORKSPACE_UX === '1') {
    test('revisión de las vistas con datos de ejemplo', async ({ page }, info) => {
        test.setTimeout(240_000)
        const errors: string[] = []
        page.on('pageerror', error => errors.push(page.url() + ' ' + error.message))
        await loginOfficer(page)
        const paths = await page.locator('aside nav a').evaluateAll(links => links.map(link => link.getAttribute('href')!))
        expect(new Set(paths).size).toBe(16)
        for (const path of [...paths, '/perfil', '/buscar?q=Ejemplo']) {
            await test.step(path, async () => {
                const response = await page.goto(path)
                expect(response?.status()).toBe(200)
                await expect(page.locator('main h1').first()).toBeVisible()
                if (path === '/inventario') await expect(page.locator('main')).toContainText('[Ejemplo]')
                await reviewPage(page)
                const slug = path.slice(1).split('?')[0] || 'panel'
                await page.screenshot({ path: info.outputPath(slug + '.png'), animations: 'disabled' })
            })
        }
        expect(errors).toEqual([])
    })
}
