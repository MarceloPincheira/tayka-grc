import { expect, test, type Locator } from '@playwright/test'
import { loginOfficer } from './auth'

async function checkTarget(control: Locator) {
    await expect(control).toBeVisible()
    const { width, height } = (await control.boundingBox())!
    expect.soft(Math.min(width, height), control.toString()).toBeGreaterThanOrEqual(48)
}

test.describe('Objetivos táctiles', () => {
    test.use({ hasTouch: true })

    test('la guía, los selectores y la cabecera conservan áreas de toque y caben con texto grande', async ({ page }, info) => {
        await page.setViewportSize({ width: info.project.name === 'móvil' ? 320 : 390, height: 720 })
        await page.addInitScript(() => localStorage.setItem('tayka-grc.accessibility.v1', JSON.stringify({ text: true })))
        await page.goto('/diseno#formularios')
        const header = page.getByRole('banner')
        const checkHeader = async () => {
            const buttons = header.getByRole('button')
            await expect(buttons.first()).toBeVisible()
            for (const button of await buttons.all()) await checkTarget(button)
            const fits = await header.evaluate(el => {
                const rects = Array.from(el.querySelectorAll('button, input')).map(e => e.getBoundingClientRect())
                    .filter(box => box.width).sort((a, b) => a.left - b.left)
                return el.scrollWidth <= el.clientWidth && rects.every((box, i) =>
                    box.left >= 0 && box.right <= window.innerWidth && (!i || rects[i - 1].right <= box.left + 1))
            })
            expect(fits).toBe(true)
        }
        await checkHeader()
        await checkTarget(page.getByLabel('Nombre del activo'))
        await checkTarget(page.getByRole('button', { name: 'Mostrar contraseña' }))
        await page.locator('select').first().tap()
        await checkTarget(page.getByRole('listbox').getByRole('option', { name: 'Sistema' }))
        await checkTarget(page.getByRole('combobox', { name: 'Buscar opción' }))
        await page.keyboard.press('Escape')

        await loginOfficer(page)
        await page.goto('/organizacion?tab=raci')
        await checkHeader()
        await header.getByRole('button', { name: 'Abrir menú' }).tap()
        await checkTarget(page.getByRole('button', { name: 'Cumplimiento', exact: true }))
        await page.getByRole('button', { name: 'Cerrar menú' }).tap()
        await page.getByRole('button', { name: 'Nueva actividad' }).tap()
        const dialog = page.getByRole('dialog')
        const trigger = dialog.getByRole('button', { name: /C · Se consulta/ })
        await checkTarget(trigger)
        await trigger.tap()
        const picker = dialog.getByRole('group', { name: 'C · Se consulta', exact: true })
        await checkTarget(picker.getByRole('searchbox'))
        const option = picker.getByRole('checkbox').first()
        await checkTarget(option)
        await option.tap()
        await checkTarget(dialog.getByRole('button', { name: /^Quitar a / }).first())
        await expect(option).toBeChecked()
    })
})

test('el ratón mantiene la densidad compacta de formularios', async ({ page }) => {
    await page.goto('/diseno#formularios')
    await expect(page.getByLabel('Nombre del activo')).toHaveCSS('height', '44px')
    await expect(page.getByRole('button', { name: 'Validar campos' })).toHaveCSS('height', '40px')
})
