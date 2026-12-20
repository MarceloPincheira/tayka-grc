import { expect, test } from '@playwright/test'

test.beforeEach(async ({ page }) => {
    await page.goto('/diseno#dialogos')
})

test('cancelar la eliminación con el teclado conserva el borrador y devuelve el foco', async ({ page }) => {
    const remove = page.getByRole('button', { name: 'Eliminar borrador' })
    const dialog = page.getByRole('dialog', { name: '¿Eliminar el borrador?' })
    const message = page.getByRole('region', { name: 'Notificación de resultado' }).getByRole('status')
    await remove.click()
    await expect(dialog).toHaveAccessibleDescription(/Plan de remediación.*no se puede deshacer/)
    await expect(dialog.getByRole('button', { name: 'Cancelar' })).toBeFocused()
    await page.keyboard.press('Enter')
    await expect(remove).toBeFocused()
    await expect(message).toContainText('Vista previa')
    await page.keyboard.press('Enter')
    await expect(dialog).toBeVisible()
    await page.keyboard.press('Escape')
    await expect(remove).toBeFocused()
    await expect(message).toContainText('Vista previa')
})

test('confirmar actualiza la notificación local y permite cerrarla sin perder el foco', async ({ page }) => {
    const writes: string[] = []
    page.on('request', request => {
        if (!['GET', 'HEAD', 'OPTIONS'].includes(request.method())) writes.push(request.url())
    })
    const dialog = page.getByRole('dialog')
    const message = page.getByRole('region', { name: 'Notificación de resultado' }).getByRole('status')
    const send = page.getByRole('button', { name: 'Enviar a revisión' })
    const remove = page.getByRole('button', { name: 'Eliminar borrador' })
    await send.click()
    await expect(dialog).toHaveAccessibleName('¿Enviar el informe a revisión?')
    await dialog.getByRole('button', { name: 'Enviar a revisión' }).click()
    await expect(send).toBeFocused()
    await expect(message).toContainText('Informe enviado')
    await remove.click()
    await dialog.getByRole('button', { name: 'Eliminar borrador' }).click()
    await expect(message).toContainText('Borrador eliminado')
    await expect(message).not.toContainText('Informe enviado')
    await page.getByRole('button', { name: 'Cerrar notificación' }).click()
    await expect(message).toContainText('Vista previa')
    await expect(remove).toBeFocused()
    expect(writes).toEqual([])
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
})
