import { expect, test } from '@playwright/test'

test('actualiza el gráfico, los indicadores y la tabla de cobertura al elegir otro control', async ({ page }) => {
    await page.goto('/diseno#graficos')
    const panel = page.getByRole('region', { name: 'Cobertura por control' })
    const chart = panel.getByRole('img', { name: 'Cobertura mensual de Gestión de accesos' })
    await expect(chart).toBeVisible()
    await expect(panel.getByRole('status')).toContainText('80 %')
    await expect(panel.getByRole('status')).toContainText('60 %')
    const original = await chart.evaluate((canvas: HTMLCanvasElement) => canvas.toDataURL())

    const button = panel.getByRole('button', { name: 'Copias de seguridad' })
    await button.press('Enter')
    await expect(button).toHaveAttribute('aria-pressed', 'true')
    await expect(panel.getByRole('status')).toContainText('100 %')
    await expect(panel.getByRole('status')).toContainText('80 %')
    const updated = panel.getByRole('img', { name: 'Cobertura mensual de Copias de seguridad' })
    expect(await updated.evaluate((canvas: HTMLCanvasElement) => canvas.toDataURL())).not.toBe(original)

    const table = page.getByRole('table', { name: 'Cobertura mensual de Copias de seguridad' })
    await expect(table.getByRole('row')).toHaveCount(7)
    const december = table.getByRole('row').last()
    await expect(december.getByRole('cell')).toHaveText([/5 de 5\s*100 %/, /4 de 5\s*80 %/])
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    expect(await page.pageErrors()).toEqual([])
})
