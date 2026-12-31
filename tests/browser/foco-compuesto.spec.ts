import { expect, test, type Locator } from '@playwright/test'
import { loginOfficer } from './auth'

async function checkSearchRow(input: Locator, width = 2) {
    await expect(input).toBeFocused()
    const row = await input.evaluate(el => {
        const parent = el.parentElement!
        const indicator = getComputedStyle(parent, '::after')
        const icon = parent.querySelector('svg')!.getBoundingClientRect()
        const box = parent.getBoundingClientRect()
        return {
            inner: getComputedStyle(el).outlineStyle,
            line: indicator.borderBottomStyle,
            stroke: indicator.borderBottomWidth,
            includesIcon: icon.left >= box.left && icon.right <= box.right && Math.abs(parseFloat(indicator.width) - box.width) < 1,
        }
    })
    expect.soft(row).toEqual({ inner: 'none', line: 'solid', stroke: width + 'px', includesIcon: true })
}

test('Controles integra el foco de País y de la cabecera sin marcos interiores', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/controles?tab=cobertura')
    const filters = page.getByRole('button', { name: /^Filtros/ })
    await expect(filters).toBeVisible()
    if (await filters.getAttribute('aria-expanded') === 'false') await filters.click()
    const country = page.getByRole('combobox', { name: 'País' })
    await country.press('Space')
    const search = page.getByRole('combobox', { name: 'Buscar opción' })
    if (process.env.WORKSPACE_SNAPSHOTS === '1') {
        await page.locator('[popover]:popover-open').screenshot({ path: test.info().outputPath('buscador.png') })
    }
    await checkSearchRow(search)
    await search.fill('tod')
    await expect(page.getByRole('listbox').getByRole('option', { name: 'Todos', exact: true })).toBeVisible()
    await search.press('Escape')
    await expect(country).toBeFocused()
    await expect.soft(country).toHaveCSS('outline-offset', '-2px', { timeout: 500 })
    await expect.soft(country).toHaveCSS('box-shadow', 'none', { timeout: 500 })

    const header = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC' })
    await page.getByRole('main').focus()
    await page.keyboard.press('Control+k')
    await expect(header).toBeFocused()
    const form = page.getByRole('banner').getByRole('search')
    await expect.soft(header).toHaveCSS('outline-style', 'none', { timeout: 500 })
    await expect.soft(form).toHaveCSS('outline-width', '2px', { timeout: 500 })
    await header.press('Tab')
    const submit = form.getByRole('button', { name: 'Buscar', exact: true })
    await expect(submit).toBeFocused()
    await expect(submit).toHaveCSS('outline-style', 'solid')
    await expect(form).toHaveCSS('outline-style', 'none')
    await expect.soft(form).toHaveCSS('box-shadow', 'none', { timeout: 500 })
})

test('la búsqueda de cargos conserva el foco de la fila y vuelve al selector', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/organizacion?tab=raci')
    await page.getByRole('button', { name: 'Nueva actividad' }).click()
    const dialog = page.getByRole('dialog')
    const trigger = dialog.getByRole('button', { name: /C · Se consulta/ })
    await trigger.press('Enter')
    const input = dialog.getByRole('searchbox', { name: 'Buscar cargo' })
    await checkSearchRow(input)
    await input.press('Escape')
    await expect(trigger).toBeFocused()
    await expect.soft(trigger).toHaveCSS('outline-style', 'none', { timeout: 500 })
    await expect.soft(trigger.locator('..')).toHaveCSS('outline-style', 'solid', { timeout: 500 })
    await expect.soft(trigger.locator('..')).toHaveCSS('outline-width', '2px', { timeout: 500 })
})

test('la guía mantiene la señal de búsqueda en contraste alto y colores forzados', async ({ page }) => {
    await page.goto('/diseno?tema=oscuro#formularios')
    await page.getByRole('button', { name: 'Accesibilidad', exact: true }).click()
    await page.getByRole('checkbox', { name: 'Mayor contraste' }).check()
    await page.keyboard.press('Escape')
    await page.getByRole('button', { name: 'Buscar en la guía' }).click()
    const input = page.getByRole('searchbox', { name: 'Buscar sección' })
    await checkSearchRow(input, 3)
    await page.emulateMedia({ forcedColors: 'active' })
    await checkSearchRow(input, 3)
    await input.press('Tab')
    const close = page.getByRole('button', { name: 'Cerrar búsqueda' })
    await expect(close).toBeFocused()
    await expect(close).toHaveCSS('outline-width', '3px')
    await page.keyboard.press('Escape')
    await page.emulateMedia({ forcedColors: 'none' })
    const field = page.getByLabel('Evidencia solicitada')
    await page.getByRole('button', { name: 'Validar campos' }).click()
    await field.focus()
    const style = await field.evaluate(el => {
        const { outlineColor, borderTopColor, outlineWidth, boxShadow } = getComputedStyle(el)
        return { outlineColor, borderTopColor, outlineWidth, boxShadow }
    })
    expect.soft(style.outlineColor).toBe(style.borderTopColor)
    expect.soft(style.outlineWidth).toBe('3px')
    expect.soft(style.boxShadow).toBe('none')
})

test('el editor identifica su área de escritura sin rodear también el texto', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/evidencias?view=plantillas')
    await page.getByRole('button', { name: 'Nueva plantilla' }).click()
    const editor = page.getByRole('dialog').getByLabel('Contenido de la plantilla', { exact: true })
    await editor.click()
    await expect(editor).toBeFocused()
    await expect.soft(editor).toHaveCSS('outline-style', 'none', { timeout: 500 })
    await expect.soft(editor.locator('..')).toHaveCSS('outline-style', 'solid', { timeout: 500 })
    await expect.soft(editor.locator('..')).toHaveCSS('outline-width', '2px', { timeout: 500 })
})

test('la matriz conserva el marco de la celda elegida en sus cuatro lados', async ({ page }) => {
    await page.goto('/diseno#riesgos')
    const selected = page.getByRole('group', { name: 'Matriz de riesgo proyectado' }).getByRole('radio', { checked: true })
    const cell = selected.locator('..').locator('span[data-band]').locator('..')
    await expect(cell).toHaveCSS('box-shadow', /0px 0px 0px 2px/, { timeout: 1000 })
})
