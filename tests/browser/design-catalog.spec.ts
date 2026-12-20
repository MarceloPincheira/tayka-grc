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

for (const [section, action, lastItem] of [
    ['tablas', 'Ver detalle de Gestión de accesos', 'Falta la revisión de permisos de México.'],
    ['patrones', 'Ver detalle de Matriz de permisos', 'Aprobar'],
    ['inicio', 'Buscar en la guía', 'Revisión de evidencias'],
    ['inicio', 'Abrir menú', 'Revisión de evidencias'],
]) {
    test(`la X permanece fija al desplazarse tras «${action}»`, async ({ page }) => {
        const width = page.viewportSize()!.width
        await page.setViewportSize({ width: action === 'Abrir menú' ? Math.min(width, 768) : width, height: 240 })
        await page.goto('/diseno#' + section)
        const trigger = page.getByRole('button', { name: action, exact: true })
        await trigger.click()
        const dialog = page.getByRole('dialog')
        const close = dialog.getByRole('button', { name: /^Cerrar / })
        const end = dialog.getByText(lastItem, { exact: true })
        await expect(close).toBeInViewport({ ratio: 1 })
        await expect(end).not.toBeInViewport()
        const initial = await close.boundingBox()
        await end.scrollIntoViewIfNeeded()
        await expect(end).toBeInViewport({ ratio: 1 })
        await expect(close).toBeInViewport({ ratio: 1 })
        expect(await close.boundingBox()).toEqual(initial)
        await close.click()
        await expect(dialog).toBeHidden()
        await expect(trigger).toBeFocused()
    })
}
