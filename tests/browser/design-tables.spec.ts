import { expect, test } from '@playwright/test'

test('ordena controles por teclado y permite revisar el detalle de un resultado filtrado', async ({ page }) => {
    await page.goto('/diseno#tablas')
    const table = page.getByRole('table', { name: 'Controles de ejemplo' })
    const heading = table.getByRole('columnheader', { name: 'Control', exact: true })
    await heading.press('Enter')
    await expect(heading).toHaveAttribute('aria-sort', 'ascending')
    await expect(table.getByRole('row').nth(1)).toContainText('Continuidad operativa')
    await heading.press('Enter')
    await expect(heading).toHaveAttribute('aria-sort', 'descending')
    await expect(table.getByRole('row').nth(1)).toContainText('Monitoreo de eventos')

    const search = page.getByRole('searchbox', { name: 'Buscar controles' })
    await search.fill('gestion')
    await expect(table.getByRole('row')).toHaveCount(3)
    await page.getByRole('combobox', { name: 'Filtrar por verificación' }).selectOption('Pendiente')
    await expect(table.getByRole('row')).toHaveCount(2)
    const action = table.getByRole('button', { name: 'Ver detalle de Gestión de accesos' })
    await action.click()
    const detail = page.getByRole('dialog', { name: 'Gestión de accesos' })
    await expect(detail).toContainText('En proceso')
    await expect(detail).toContainText('Pendiente')
    await expect(detail.getByRole('progressbar')).toHaveAttribute('aria-valuenow', '80')
    await page.keyboard.press('Escape')
    await expect(detail).not.toBeVisible()
    await expect(action).toBeFocused()

    await search.fill('CT-002')
    await expect(table).toContainText('Sin coincidencias')
    await page.getByRole('button', { name: 'Limpiar filtros' }).click()
    await expect(search).toBeFocused()
    await expect(table.getByRole('row')).toHaveCount(7)
})

test('el vencimiento afecta la verificación y conserva el avance y el riesgo evaluado', async ({ page }) => {
    await page.goto('/diseno#estados')
    const progress = page.getByRole('progressbar', { name: 'Implementación corporativa' })
    await expect(progress).toHaveAttribute('aria-valuenow', '80')
    await page.getByRole('button', { name: 'Cinco filiales' }).click()
    await expect(progress).toHaveAttribute('aria-valuenow', '100')
    await expect(page.getByText('Verificado', { exact: true })).toBeVisible()
    await page.getByRole('button', { name: 'Evidencia vencida' }).click()
    await expect(page.getByText('Pendiente', { exact: true })).toBeVisible()
    await expect(progress).toHaveAttribute('aria-valuenow', '100')
    await expect(page.getByText('Alto · 15/25')).toBeVisible()
    await expect(page.getByText('Evaluado el 12 nov 2026')).toBeVisible()

    await page.getByRole('button', { name: 'Carga', exact: true }).click()
    await expect(page.getByText('Consultando evidencias…')).toBeVisible()
    await page.getByRole('button', { name: 'Error', exact: true }).click()
    await page.getByRole('alert').getByRole('button', { name: 'Reintentar' }).click()
    await expect(page.getByText('Se cargaron 5 evidencias')).toBeVisible()
})

for (const section of ['tipografia', 'graficos', 'tablas']) {
    test('permite ordenar cada cabecera de ' + section, async ({ page }) => {
        await page.goto('/diseno#' + section)
        const headers = page.getByRole('table').first().getByRole('columnheader')
        await expect(headers.first()).toBeVisible()
        if (section === 'tablas') await expect(headers).toHaveCount(5, { timeout: 1500 })
        for (const header of await headers.all()) {
            const button = header.getByRole('button')
            const target = await button.count() ? button : header
            await target.click()
            await expect(header).toHaveAttribute('aria-sort', 'ascending', { timeout: 1500 })
            await target.press('Enter')
            await expect(header).toHaveAttribute('aria-sort', 'descending')
        }
    })
}
