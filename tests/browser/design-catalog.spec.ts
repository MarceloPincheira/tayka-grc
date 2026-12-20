import { expect, test } from '@playwright/test'

const sections: Record<string, string> = {
    inicio: 'Sistema de diseño', colores: 'Colores', tipografia: 'Tipografía',
    espaciado: 'Espaciado', iconos: 'Iconografía', botones: 'Botones',
    formularios: 'Formularios', estados: 'Estados y alertas', tablas: 'Tablas',
    dialogos: 'Diálogos y avisos', graficos: 'Gráficos', riesgos: 'Matriz de riesgos',
    patrones: 'Revisión de evidencias',
}

test('la guía compilada muestra todas las secciones sin desbordar la pantalla', async ({ page }, info) => {
    await page.goto('/diseno?v=2')
    for (const [key, name] of Object.entries(sections)) {
        if (key !== 'inicio') {
            if (info.project.name === 'móvil') await page.getByRole('button', { name: 'Abrir menú' }).click()
            await page.getByRole('navigation').getByRole('link', { name, exact: true }).click()
        }
        await expect(page.getByRole('heading', { level: 1, name, exact: true })).toBeVisible()
        await expect(page.locator('main section').first()).toBeVisible()
        await page.evaluate(() => document.fonts.ready)
        expect.soft(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), name).toBe(0)
        if (process.env.GUIDE_SNAPSHOTS) {
            await page.screenshot({ path: info.outputPath(key + '.png'), fullPage: true, animations: 'disabled' })
        }
    }
    expect(await page.pageErrors()).toEqual([])
})
