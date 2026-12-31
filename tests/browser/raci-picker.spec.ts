import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test.use({ hasTouch: true })

test('el bloque completo alterna un solo cargo con clic, toque o teclado', async ({ page }, info) => {
    await loginOfficer(page)
    await page.goto('/organizacion?tab=raci')
    const dialog = page.getByRole('dialog')
    const row = page.getByRole('row').filter({ hasText: 'Revisión heredada de proceso ' + info.project.name })
    await row.getByRole('button', { name: /Cambiar responsables/ }).click()
    await dialog.getByRole('radio', { name: 'Cargos específicos' }).check()

    async function toggleBlock(field: string) {
        const trigger = dialog.getByRole('button', { name: field })
        await trigger.click()
        const group = dialog.getByRole('group', { name: field, exact: true })
        const search = group.getByRole('searchbox')
        await search.fill('sopo')
        const option = group.getByRole('checkbox', { name: 'Soporte', exact: true })
        const block = group.locator('label').filter({ hasText: 'Soporte' })
        await expect(block).toBeVisible()
        const { width, height } = (await block.boundingBox())!
        const press = async (x: number) => {
            const target = { position: { x, y: height / 2 } }
            if (info.project.name === 'móvil') await block.tap(target)
            else await block.click(target)
        }

        await press(width - 7)
        await expect(option).toBeChecked()
        await expect(search).toHaveValue('sopo')
        await expect(dialog.getByRole('button', { name: 'Quitar a Soporte' })).toHaveCount(1)
        if (field === 'Cargos a los que se informa') {
            await expect(dialog).toContainText('Se informa a 1 cargo')
            await reviewPage(page)
        }
        await press(44)
        await expect(option).not.toBeChecked()
        await press(16)
        await expect(option).toBeChecked()
        await option.press('Space')
        await expect(option).not.toBeChecked()
        await expect(option).toBeFocused()
        // Una pulsación sostenida puede terminar después de que el navegador libere el toque.
        await press(16)
        await expect(option).toBeChecked()
        await option.press('Space', { delay: 220 })
        await expect(option).not.toBeChecked()
        await expect(option).toBeFocused()
        await page.keyboard.down('Space')
        await page.keyboard.down('Space')
        await expect(option).not.toBeChecked()
        await page.keyboard.up('Space')
        await expect(option).toBeChecked()
        await page.keyboard.down('Space')
        await search.focus()
        await page.keyboard.up('Space')
        await expect(option).toBeChecked()
        await expect(search).toHaveValue('sopo')
        await option.press('Space')
        await expect(option).not.toBeChecked()
        await expect(option).toBeFocused()
        expect(await option.boundingBox()).toEqual(await block.boundingBox())
        await option.press('Escape')
        await expect(trigger).toBeFocused()
    }

    await toggleBlock('Cargos a los que se informa')
    await dialog.getByRole('radio', { name: 'Todos los demás cargos' }).check()
    await toggleBlock('Excepto estos cargos')
    await dialog.getByRole('button', { name: 'Cancelar' }).click()
    await page.getByRole('button', { name: 'Nueva actividad' }).click()
    await toggleBlock('C · Se consulta')
    await dialog.getByRole('button', { name: 'Cancelar' }).click()
    expect(await page.pageErrors()).toEqual([])
})
