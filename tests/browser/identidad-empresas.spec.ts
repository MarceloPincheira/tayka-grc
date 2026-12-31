import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

// Este recorrido cambia la identidad de la instalación de prueba.
if (process.env.SGSI_GROUP_TEST === '1') {
    test('la matriz distingue una identidad común de las empresas al crear y editar', async ({page}) => {
        const suffix = randomUUID().slice(0, 8)
        const name = 'Alianza ' + suffix
        const regulation = 'Norma ' + suffix
        const dialog = page.getByRole('dialog')
        const choices = dialog.getByRole('group', { name: 'Empresas a las que aplica' })
        const all = choices.getByRole('checkbox', { name: 'Todas las empresas', exact: true })
        const north = choices.getByRole('checkbox', { name: /Lectura Norte/ })
        const south = choices.getByRole('checkbox', { name: /Lectura Sur/ })
        const configure = async (enabled: boolean) => {
            await page.goto('/organizacion?tab=empresas')
            await page.getByRole('button', {name: 'Configurar SGSI'}).click()
            await dialog.getByRole('checkbox', {name: 'Usar un grupo empresarial'}).setChecked(enabled)
            if (enabled) {
                await dialog.getByLabel('Nombre del grupo').fill(name)
                await dialog.getByRole('radio', {name: 'Elegir la empresa en cada documento'}).check()
            }
            await dialog.getByRole('button', {name: 'Guardar configuración'}).click()
            await expect(dialog).toBeHidden()
        }

        await loginOfficer(page)
        await configure(true)
        await page.goto('/controles?tab=legal')
        await page.getByRole('button', {name: 'Agregar obligación'}).click()
        await expect(all).toBeChecked()
        await expect(choices).not.toContainText(name)
        await south.uncheck()
        await expect(north).toBeChecked()
        await expect(all).not.toBeChecked()
        await dialog.locator('[name=regulation]').fill(regulation)
        await dialog.locator('[name=article]').fill('Art. 5')
        await dialog.locator('[name=duty]').fill('Evaluar las medidas')
        await dialog.locator('[name=valid_until]').fill('2099-06-30')
        await dialog.locator('[name=owner_position_id]').selectOption({label:'OSI'})
        await dialog.getByRole('button', {name: 'Guardar obligación'}).click()
        await expect(dialog).toBeHidden()
        await page.getByRole('button', {name: new RegExp('Editar obligación de ' + regulation + '.*Lectura Norte')}).click()
        await expect(north).toBeChecked()
        await expect(south).not.toBeChecked()
        await expect(dialog).not.toContainText(name)
        await dialog.getByRole('button', {name:'Cancelar'}).click()
        await configure(false)
        await page.goto('/controles?tab=legal')
        await expect(page.getByRole('button', {name:'Alcance del grupo'})).toHaveCount(0)
        await page.getByRole('button', {name:'Agregar obligación'}).click()
        await expect(choices.locator('input:checked')).toHaveCount(0)
        await expect(choices).not.toContainText(name)
    })
}
