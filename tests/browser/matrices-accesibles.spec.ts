import { expect, test } from '@playwright/test'

test('la guía identifica las bandas en las celdas y la leyenda incluso sin color', async ({ page }) => {
    await page.goto('/diseno#riesgos')
    await page.addStyleTag({ content: 'html { filter: grayscale(1) }' })
    const grid = page.getByRole('group', { name: 'Matriz de riesgo proyectado' })
    await expect(grid.getByRole('radio')).toHaveCount(25)
    await expect(grid.locator('[data-band]')).toHaveCount(25)
    for (const label of ['Bajo', 'Medio', 'Alto', 'Crítico']) {
        const selector = '[data-band="' + label[0] + '"]'
        const cell = grid.getByRole('radio', { name: new RegExp(label) }).first().locator('..')
        const legend = page.getByRole('main').getByRole('listitem').filter({ hasText: label })
        for (const marker of [cell.locator(selector), legend.locator(selector)]) {
            await expect(marker).toBeVisible()
            await expect(marker).toHaveText(label[0])
        }
    }
})

test('el gráfico de ejemplo identifica sus trazos y enlaza la tabla de valores', async ({ page }) => {
    await page.goto('/diseno#graficos')
    const chart = page.getByRole('img', { name: /Cobertura mensual/ })
    await expect(chart).toHaveAccessibleDescription(/continua.*discontinua/)
    await expect(chart).toHaveAttribute('aria-details', /.+/)
    const id = await chart.getAttribute('aria-details')
    await expect(page.getByRole('table', { name: /Cobertura mensual/ })).toHaveAttribute('id', id!)
})
