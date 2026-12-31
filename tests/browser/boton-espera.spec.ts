import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('la vista previa permite comparar el botón de texto en reposo y en carga', async ({ page }) => {
    await page.goto('/diseno#botones')
    const preview = page.getByRole('group', { name: 'Botón de prueba' })
    const button = preview.getByRole('button', { name: 'Crear control' })
    await page.getByRole('checkbox', { name: 'Mostrar icono' }).uncheck()
    await expect(button.locator('svg')).toHaveCount(0)
    await page.evaluate(() => document.fonts.ready)
    const width = await button.evaluate(el => el.clientWidth)
    await page.getByText('En carga', { exact: true }).click()
    await expect(button).toHaveAttribute('aria-busy', 'true')
    await expect(preview.getByRole('status')).toHaveText('Procesando…')
    expect(await button.evaluate(el => el.clientWidth)).toBe(width)
})

test('Guardar conserva su tamaño y la posición de Cancelar incluso con movimiento reducido', async ({ page }) => {
    await loginOfficer(page)
    await page.emulateMedia({ reducedMotion: 'reduce' })
    await page.goto('/organizacion?tab=catalogos&catalog=positions')
    await page.getByRole('button', { name: 'Nuevo cargo', exact: true }).click()
    const dialog = page.getByRole('dialog', { name: 'Nuevo cargo' })
    await dialog.getByRole('textbox', { name: 'Nombre', exact: true }).fill('Analista de pruebas')
    const save = dialog.getByRole('button', { name: 'Guardar', exact: true })
    const cancel = dialog.getByRole('button', { name: 'Cancelar', exact: true })
    await save.scrollIntoViewIfNeeded()
    await page.evaluate(() => document.fonts.ready)
    const layout = () => Promise.all([save.boundingBox(), cancel.boundingBox()])
    const before = await layout()

    // Mantener el envío pendiente sin crear un cargo en el servidor.
    let release!: () => void
    const pending = new Promise<void>(resolve => { release = resolve })
    await page.route('**/organizacion/catalogos', async route => {
        await pending
        await route.abort()
    })
    try {
        await save.click()
        await expect(save).toHaveAttribute('aria-busy', 'true')
        await expect(save).toBeDisabled()
        expect.soft(await layout()).toEqual(before)
        const indicator = save.locator('[aria-hidden="true"]')
        await expect(indicator).toBeVisible()
        await expect(indicator).toHaveCSS('animation-name', 'none')
    } finally {
        release()
    }
    await expect(save).toBeEnabled()
    await expect(save.locator('[aria-hidden="true"]')).toHaveCount(0)
})
