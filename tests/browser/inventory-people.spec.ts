import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('incorpora una persona sin cuenta desde la ficha y consulta su cargo en Activos', async ({ page }) => {
    const name = 'Ficha de prueba ' + randomUUID().slice(0, 8)
    const company = 'Lectura Norte'
    const main = page.locator('main')
    const profile = main.getByRole('article')
    await loginOfficer(page)
    await page.goto('/organizacion?tab=personas')
    await main.getByRole('button', { name: 'Crear ficha' }).click()
    await page.getByLabel('Nombre completo').fill(name)
    await page.getByRole('button', { name: 'Guardar ficha' }).click()
    await expect(profile.getByRole('heading', { name })).toBeVisible()
    await expect(profile).toContainText('Sin cargo vigente')
    await profile.getByRole('button', { name: 'Asignar cargo' }).click()
    const dialog = page.getByRole('dialog', { name: 'Asignar titular' })
    await expect(dialog.getByRole('combobox', { name: 'Persona' }).locator('option:checked')).toHaveText(name)
    for (const [field, label] of Object.entries({ Empresa: company, Área: 'Área de pruebas', Cargo: 'CFO', Función: 'Función de pruebas' })) {
        await dialog.getByRole('combobox', { name: field, exact: true }).selectOption({ label })
    }
    await dialog.getByRole('button', { name: 'Guardar asignación' }).click()
    await expect(dialog).toBeHidden()
    await main.getByRole('searchbox', { name: /Buscar por nombre/ }).fill('CFO')
    await expect(profile).toContainText('CFO · ' + company)
    await main.getByRole('link', { name: 'Ver personas en Activos' }).click()
    await expect(main.getByRole('heading', { name: /Activos de personas/ })).toBeVisible()
    await main.getByRole('searchbox', { name: 'Buscar persona o cargo' }).fill(name)
    await main.getByRole('combobox', { name: 'Empresa de ejercicio' }).selectOption({ label: company })
    await expect(main.getByRole('listitem').filter({ hasText: name })).toContainText('CFO')
    await expect(main.getByRole('button', { name: 'Nuevo registro' })).toHaveCount(0)
    await main.getByRole('link', { name: 'Ver ficha de ' + name }).click()
    await expect(profile.getByRole('heading', { name })).toBeVisible()
    await page.goto('/inventario?tab=assets')
    await main.getByRole('link', { name: 'Personas', exact: true }).click()
    await expect(main.getByRole('heading', { name: /Activos de personas/ })).toBeVisible()
    await main.getByRole('button', { name: 'Procesos', exact: true }).click()
    await expect(page).toHaveURL(/inventario\?tab=processes$/)
    await expect(main.getByRole('heading', { name: /Activos de personas/ })).toHaveCount(0)
})
