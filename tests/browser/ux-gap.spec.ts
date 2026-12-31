import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

if (process.env.WORKSPACE_UX === '1') {
    test('justifica los tres niveles de madurez y contrasta la brecha por tema y selección', async ({ page }, info) => {
        test.setTimeout(90_000)
        const dialog = page.getByRole('dialog')
        const field = (name: string) => dialog.locator('[name="' + name + '"]')
        const button = (name: string) => page.getByRole('button', { name, exact: true })
        const row = page.getByRole('row').filter({ hasText: 'NX-ACC' }).filter({ hasText: 'Nexo Norte' })
        async function capture(name: string) {
            if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath(name + '.png'), animations: 'disabled' })
        }
        await loginOfficer(page)
        await page.goto('/controles?tab=madurez')
        await expect(page.getByRole('heading', { name: 'Análisis GAP' })).toBeVisible()
        const openScopes = () => page.getByRole('row').filter({ hasText: 'NX-ACC' }).getByRole('button', { name: /Ver alcances/ }).click()
        await openScopes()
        await expect(page.getByText(/Controles sin evaluar/)).toBeVisible()
        await expect(row.locator('[data-label=Proyectado]')).toHaveText('—')
        await row.getByRole('button', { name: /NX-ACC/ }).click()
        await dialog.getByRole('button', { name: 'Reevaluar madurez' }).click()
        await dialog.getByLabel('Análisis detallado').check()
        await field('current_level').selectOption('2')
        await field('justification').fill('El equipo revisa cada trimestre el informe de permisos.')
        await field('projected_level').selectOption('3')
        await field('projected_reason').fill('La revisión se documentará en un procedimiento común.')
        await field('target_level').selectOption('4')
        await field('target_reason').fill('El indicador debe detectar cada autorización sin respaldo.')
        await button('Guardar evaluación').click()
        await expect(dialog.getByRole('region', { name: 'Madurez del control' }).locator('dd')).toHaveText(['2 de 5', '3 de 5', '4 de 5', '2'])
        if (info.project.name === 'móvil') {
            await dialog.getByRole('button', { name: 'Cerrar', exact: true }).click()
        } else {
            await page.mouse.click(2, 2)
        }
        await expect(dialog).toBeHidden()
        await page.reload()
        await openScopes()
        await expect(row.locator('[data-label=Proyectado]')).toHaveText('3')
        await expect(row.locator('[data-label=Brecha]')).toHaveText('2')
        await expect(row).toContainText('Mayor brecha')
        const radar = page.getByRole('img', { name: /Radar de nivel actual, proyectado y objetivo/ })
        await capture('analisis')
        const matrix = page.getByRole('region', { name: 'Niveles de madurez por control' })
        const levels = await matrix.innerText()
        const drawsColor = (rgb: number[]) => radar.evaluate((canvas: HTMLCanvasElement, [r, g, b]) => {
            const pixels = canvas.getContext('2d')!.getImageData(0, 0, canvas.width, canvas.height).data
            for (let i = 0; i < pixels.length; i += 4) {
                if (pixels[i] === r && pixels[i + 1] === g && pixels[i + 2] === b && pixels[i + 3] === 255) return true
            }
            return false
        }, rgb)
        if (await radar.count()) {
            await expect.poll(() => drawsColor([8, 121, 107])).toBe(true)
            await page.emulateMedia({ colorScheme: 'dark' })
            await expect.poll(() => drawsColor([77, 217, 193])).toBe(true)
            await expect(matrix).toHaveText(levels, { useInnerText: true })
            await capture('analisis-oscuro')
            await page.emulateMedia({ colorScheme: 'light' })
            await expect.poll(() => drawsColor([8, 121, 107])).toBe(true)
            await expect(matrix).toHaveText(levels, { useInnerText: true })
        } else {
            await expect(page.getByText('El radar requiere al menos 5 controles evaluados.')).toBeVisible()
        }
        await page.getByLabel('Tema de madurez').selectOption({ label: 'CIS Controls' })
        await expect(row).toHaveCount(0)
        await page.getByLabel('Tema de madurez').selectOption('')
        await page.setViewportSize({ width: 1550, height: 980 })
        await capture('comparacion')
        await button('Elegir controles').click()
        await dialog.getByRole('button', { name: 'Quitar selección' }).click()
        await dialog.getByRole('button', { name: /Elegir empresas de NX-ACC/ }).click()
        const destinations = dialog.getByRole('group', { name: /Destinos de NX-ACC/ })
        await destinations.getByRole('checkbox', { name: /Nexo Norte/ }).check()
        await expect(destinations.getByRole('checkbox', { name: /Nexo Sur/ })).not.toBeChecked()
        await dialog.getByRole('button', { name: 'Aplicar selección' }).click()
        await expect(row).toBeVisible()
        await expect(row).toContainText('Brecha uniforme')
        await expect(page.getByRole('button', { name: /NX-REC/ })).toHaveCount(0)
        await row.getByRole('button', { name: /NX-ACC/ }).click()
        await dialog.getByRole('button', { name: 'Reevaluar madurez' }).click()
        await expect(field('projected_level')).toHaveValue('3')
        await expect(field('target_reason')).toHaveValue('El indicador debe detectar cada autorización sin respaldo.')
        await capture('detalle')
    })
}
