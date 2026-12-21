import { expect, test, type Page } from '@playwright/test'
import { loginOfficer } from './auth'

test.beforeEach(async ({ page }) => {
    await loginOfficer(page)
    await page.setViewportSize({ width: page.viewportSize()!.width, height: 360 })
})

async function closeAfterScrolling(page: Page, lastAction: string, title?: string) {
    const dialog = page.getByRole('dialog', { name: title })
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
        await closeAfterScrolling(page, submit, name)
        await expect(open).toBeFocused()
    })
}

test('el fondo cierra la ficha de control y devuelve el foco', async ({ page }) => {
    await page.goto('/controles?catalog=iso')
    await page.getByLabel('Buscar por código o nombre').fill('A.5.1')
    const control = page.getByRole('button', { name: /A\.5\.1.*Política de prueba/ })
    await control.click()
    await expect(page.getByRole('dialog')).toBeVisible()
    await page.mouse.click(2, 2)
    await expect(page.getByRole('dialog')).toBeHidden()
    await expect(control).toBeFocused()
})

test('el fondo pide confirmación y conserva la edición si se cancela el descarte', async ({ page }) => {
    await page.goto('/evidencias?view=documentos')
    const trigger = page.getByRole('button', { name: 'Crear documento' })
    await trigger.click()
    const dialog = page.getByRole('dialog')
    const title = dialog.locator('input[name=title]')
    await title.fill('Borrador de prueba')
    let message = ''
    page.once('dialog', async question => {
        message = question.message()
        await question.dismiss()
    })
    await page.mouse.click(2, 2)
    expect(message).toContain('cambios sin guardar')
    await expect(title).toHaveValue('Borrador de prueba')
    page.once('dialog', question => question.accept())
    await page.mouse.click(2, 2)
    await expect(dialog).toBeHidden()
    await expect(trigger).toBeFocused()
})

async function verifyBusyDialog(page: Page, path: string, save: string) {
    const pending = Promise.withResolvers<void>()
    await page.route(path, async route => {
        await pending.promise
        await route.abort()
    })
    const dialog = page.getByRole('dialog')
    try {
        await dialog.getByRole('button', { name: save }).click()
        await expect(dialog.locator('button[aria-busy="true"]')).toBeVisible()
        await page.mouse.click(2, 2)
        await expect(dialog).toBeVisible()
    } finally {
        pending.resolve()
    }
}

test('un clic en el fondo respeta el bloqueo al guardar una ficha', async ({ page }) => {
    await page.goto('/organizacion')
    await page.getByRole('button', { name: 'Crear ficha' }).click()
    await page.getByRole('dialog').getByLabel('Nombre completo').fill('Persona de prueba')
    await verifyBusyDialog(page, '**/organizacion/personas', 'Guardar ficha')
})

test('un clic en el fondo respeta el bloqueo al guardar una edición de control', async ({ page }) => {
    await page.goto('/controles?tab=marcos')
    await page.getByRole('button', { name: 'Añadir edición' }).click()
    const dialog = page.getByRole('dialog')
    await dialog.locator('[name=code]').fill('DEMO')
    await dialog.locator('[name=name]').fill('Medida de prueba')
    await dialog.locator('[name=edition]').fill('2025')
    await verifyBusyDialog(page, '**/controles', 'Guardar edición')
})
