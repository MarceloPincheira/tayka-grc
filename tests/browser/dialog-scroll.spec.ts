import { expect, test, type Page } from '@playwright/test'
import { loginOfficer } from './auth'

test.beforeEach(async ({ page }) => {
    await loginOfficer(page)
    await page.setViewportSize({ width: page.viewportSize()!.width, height: 360 })
})

async function closeAfterScrolling(page: Page, lastAction: string) {
    const dialog = page.getByRole('dialog')
    const body = dialog.locator('.ds-dialog-body')
    const close = dialog.getByRole('button', { name: 'Cerrar', exact: true })
    const end = dialog.getByRole('button', { name: lastAction, exact: true })
    await expect(close).toBeInViewport({ ratio: 1 })
    await expect(end).not.toBeInViewport()
    const initial = await close.boundingBox()

    // Desplazar desde el margen para que un campo del formulario no capture la rueda.
    await body.hover({ position: { x: 4, y: 4 } })
    await page.mouse.wheel(0, await body.evaluate(element => element.scrollHeight))
    await expect(end).toBeInViewport({ ratio: 1 })
    await expect(close).toBeInViewport({ ratio: 1 })
    expect(await close.boundingBox()).toEqual(initial)
    await close.click()
    await expect(dialog).toBeHidden()
}

test('la X permanece fija al recorrer la guía de un control ISO', async ({ page }) => {
    await page.goto('/controles?catalog=iso')
    await page.getByLabel('Buscar por código o nombre').fill('A.5.1')
    const control = page.getByRole('button', { name: /A\.5\.1.*Política de prueba/ })
    await control.click()
    await expect(page.getByRole('dialog')).toContainText('Nota de prueba.')
    await closeAfterScrolling(page, 'Cerrar ficha')
    await expect(control).toBeFocused()
})

for (const [tab, name, submit] of [
    ['asignaciones', 'Nueva función', 'Guardar'],
    ['raci', 'Nueva actividad', 'Guardar responsabilidades'],
]) {
    test(`la X permanece fija al recorrer el formulario de «${name}»`, async ({ page }) => {
        await page.goto('/organizacion?tab=' + tab)
        if (tab === 'asignaciones') await page.getByRole('button', { name: 'Asignar titular' }).click()
        const open = page.getByRole('button', { name, exact: true })
        await open.click()
        await closeAfterScrolling(page, submit)
        await expect(open).toBeFocused()
    })
}
