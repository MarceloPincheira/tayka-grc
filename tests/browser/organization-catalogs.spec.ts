import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('crea la función en una asignación y edita la descripción desde su catálogo', async ({ page }) => {
    const code = randomUUID().slice(0, 8)
    const name = 'Revisión de vigencia ' + code
    const note = 'Identificar los permisos próximos a vencer.'
    const revised = 'Verificar renovación trimestral ' + code
    const main = page.locator('main')
    const button = (name: string) => main.getByRole('button', { name, exact: true })
    await loginOfficer(page)
    await page.goto('/organizacion?tab=asignaciones')
    const company = main.locator('form').filter({ hasText: 'Asignar titular' }).getByRole('combobox', { name: 'Empresa', exact: true })
    const [selected] = await company.selectOption({ index: 1 })
    await button('Nueva función').click()
    const dialog = page.getByRole('dialog')
    await dialog.getByLabel('Nombre').fill(name)
    await dialog.getByLabel('Descripción').fill(note)
    await dialog.getByRole('button', { name: 'Guardar' }).click()
    await expect(dialog).toBeHidden()
    await expect(company).toHaveValue(selected)
    const field = main.getByRole('combobox', { name: 'Función', exact: true })
    await expect(field.locator('option:checked')).toHaveText(name)
    await expect(main.getByText(note)).toBeVisible()
    const id = await field.inputValue()
    await button('Gestionar catálogos').click()
    await button('Funciones').click()
    await expect(button('Funciones')).toHaveAttribute('aria-pressed', 'true')
    await button('Editar ' + name).click()
    await expect(dialog.getByLabel('Descripción')).toHaveValue(note)
    await dialog.getByLabel('Descripción').fill(revised)
    await dialog.getByRole('button', { name: 'Guardar cambios' }).click()
    await expect(dialog).toBeHidden()
    await expect(main.getByText(revised)).toBeVisible()
    await page.reload()
    await expect(button('Funciones')).toHaveAttribute('aria-pressed', 'true')
    await main.getByRole('searchbox').fill('renovacion trimestral ' + code)
    await expect(main.getByRole('listitem')).toHaveCount(1)
    await expect(main.getByText(revised)).toBeVisible()
    await button('Asignaciones').click()
    await field.selectOption(id)
    await expect(main.getByText(revised)).toBeVisible()
})
