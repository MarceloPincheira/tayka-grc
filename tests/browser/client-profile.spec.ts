import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('completa la ficha de cliente, la encuentra por identificación y abre sus integraciones', async ({ page }) => {
    const code = randomUUID().slice(0, 8)
    const name = 'Cliente ficticio ' + code
    const taxId = 'FICT-' + code
    const main = page.getByRole('main')
    await loginOfficer(page)
    await page.goto('/inventario?tab=clients')
    await main.getByRole('button', { name: 'Nuevo cliente' }).click()
    const create = page.getByRole('dialog', { name: 'Nuevo cliente' })
    await create.getByRole('textbox', { name: 'Nombre', exact: true }).fill(name)
    await create.getByLabel('Razón social').fill('Empresa de ejercicio ' + code)
    await create.getByLabel('Identificación fiscal').fill(taxId)
    await create.getByLabel('País').fill('Chile')
    await create.getByLabel('Persona de contacto').fill('Contacto de ejercicio')
    await create.getByLabel('Correo de contacto').fill('contacto@example.test')
    await create.getByLabel('Teléfono de contacto').fill('+56 2 2000 0000')
    await create.getByRole('button', { name: 'Guardar registro' }).click()
    await expect(create).toBeHidden()

    const search = main.getByRole('searchbox', { name: 'Buscar en Clientes' })
    await search.fill(taxId)
    const row = main.getByRole('article').filter({ hasText: name })
    await row.locator(':scope > details > summary').click()
    await expect(row.getByText('contacto@example.test', { exact: true })).toBeVisible()
    await row.getByRole('button', { name: 'Editar ' + name }).click()
    const edit = page.getByRole('dialog', { name: 'Editar cliente' })
    await expect(edit.getByLabel('Razón social')).toHaveValue('Empresa de ejercicio ' + code)
    await edit.getByLabel('Teléfono de contacto').clear()
    await edit.getByRole('button', { name: 'Guardar cambios' }).click()
    await expect(edit).toBeHidden()
    await expect(row.getByText('+56 2 2000 0000', { exact: true })).toHaveCount(0)
    await row.getByRole('link', { name: 'Ver integraciones' }).click()
    await expect(page).toHaveURL(url => url.searchParams.get('tab') === 'integrations' && url.searchParams.has('party'))
    await expect(main.getByText(name, { exact: true })).toBeVisible()
})
