import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('el acceso antiguo de guardias vuelve al directorio y mantiene las asignaciones del SGSI', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/organizacion?tab=guardias')
    await expect(page).toHaveURL(/organizacion\?tab=personas$/)
    const main = page.locator('main')
    await expect(main.getByRole('heading', { name: /^Directorio/ })).toBeVisible()
    await expect(main.getByText(/guardia/i)).toHaveCount(0)
    const request = main.getByRole('button', { name: 'Solicitar acceso', exact: true })
    await main.getByRole('link', { name: 'Gestionar accesos' }).press('Enter')
    await request.press('Enter')
    const dialog = main.getByRole('dialog', { name: 'Solicitar acceso' })
    await expect(dialog.getByRole('combobox', { name: 'Cuenta' })).toBeFocused()
    await dialog.getByLabel('Rol o recurso').selectOption('inventory')
    await dialog.getByLabel('Tipo de registro').selectOption('assets')
    await expect(dialog.getByLabel('Identificador del registro')).toHaveAttribute('required', '')
    await page.keyboard.press('Escape')
    await expect(request).toBeFocused()
    await page.goto('/organizacion')
    await main.getByRole('button', { name: 'Matriz RACI' }).click()
    await expect(page).toHaveURL(/tab=raci/)
    await main.getByRole('button', { name: /Reasignación/ }).click()
    await expect(main.getByText(/guardia/i)).toHaveCount(0)
})

test('la empresa contratante es opcional y puede diferir de la empresa donde se ejerce el cargo', async ({ page }) => {
    const code = randomUUID().slice(0, 8)
    const employer = 'Norte ' + code
    const company = 'Sur ' + code
    const person = 'Inés ' + code
    const main = page.locator('main')
    const button = (name: string) => main.getByRole('button', { name, exact: true })
    await loginOfficer(page)
    await page.goto('/organizacion?tab=empresas')
    await expect(main.getByRole('link', { name: 'Gestionar la declaración de alcance del grupo' })).toHaveAttribute('href', '/controles?tab=grupo')
    for (const name of [employer, company]) {
        await page.getByRole('button', { name: 'Registrar empresa', exact: true }).press('Enter')
        await main.getByLabel('Razón social').fill(name)
        await main.getByLabel('País').fill('Chile')
        await button('Guardar empresa').click()
        await expect(main.getByText(name, { exact: true })).toBeVisible()
    }
    await button('Personas').click()
    await button('Crear ficha').click()
    const employerField = main.getByRole('combobox', { name: 'Empresa contratante' })
    await expect(employerField.locator('option:checked')).toHaveText('Sin empresa contratante')
    await main.getByLabel('Nombre completo').fill(person)
    await employerField.selectOption({ label: employer })
    await button('Guardar ficha').click()
    await expect(button('Crear ficha')).toBeVisible()
    await main.getByLabel('Buscar por nombre').fill(person)
    await expect(main.locator('article').getByText(employer, { exact: true })).toBeVisible()

    await button('Asignaciones').click()
    await page.getByRole('button', { name: 'Asignar titular', exact: true }).click()
    const form = main.locator('form').filter({ hasText: 'Asignar titular' })
    for (const [name, label] of Object.entries({
        Empresa: company, Área: 'Área de pruebas', Cargo: 'CFO', Función: 'Función de pruebas', Persona: person,
    })) {
        await form.getByRole('combobox', { name, exact: true }).selectOption({ label })
    }
    await button('Guardar asignación').click()
    await expect(main.getByText(person + ' · ' + company, { exact: true })).toBeVisible()
})

test('el oficial recorre con teclado el impacto de un proveedor hasta el servicio de una filial', async ({ page }) => {
    test.setTimeout(90_000)
    const code = randomUUID().slice(0, 8)
    const company = 'Filial ' + code
    const service = 'Identidad ' + code
    const supplier = 'Soporte ' + code
    const contract = 'Mantenimiento ' + code
    const main = page.locator('main')
    const form = main.locator('form').first()
    async function open(type: string) {
        await main.getByRole('button', { name: type, exact: true }).press('Enter')
        await main.getByRole('button', { name: 'Nuevo registro' }).press('Enter')
    }
    async function save(title: string) {
        await form.getByRole('button', { name: 'Guardar registro' }).press('Enter')
        await expect(main.locator('summary').getByText(title, { exact: true })).toBeVisible()
        await expect(main.getByRole('alert')).toHaveCount(0)
    }
    await loginOfficer(page)
    await page.goto('/organizacion')
    await main.getByRole('button', { name: 'Empresas', exact: true }).press('Enter')
    await page.getByRole('button', { name: 'Registrar empresa', exact: true }).press('Enter')
    await main.getByLabel('Razón social').fill(company)
    await main.getByLabel('País').fill('Chile')
    await main.getByRole('button', { name: 'Guardar empresa' }).press('Enter')
    await expect(main.getByText(company, { exact: true })).toBeVisible()

    await page.goto('/inventario')
    await open('Servicios')
    await form.getByRole('combobox', { name: 'Empresa', exact: true }).selectOption({ label: company })
    await form.getByLabel('Nombre').fill(service)
    await form.getByLabel('Responsable (cargo)').selectOption({ label: 'OSI' })
    await save(service)
    await open('Proveedores')
    await form.getByLabel('Nombre').fill(supplier)
    await save(supplier)
    await open('Contratos')
    await form.getByRole('combobox', { name: 'Empresa', exact: true }).selectOption({ label: company })
    await form.getByLabel('Proveedor').selectOption({ label: supplier })
    await form.getByLabel('Servicio contratado').fill(contract)
    await form.getByLabel('Servicio del inventario').selectOption({ label: service })
    await form.getByLabel('Responsable (cargo)').selectOption({ label: 'CFO' })
    await form.getByLabel('Criticidad').fill('Alta')
    await form.getByLabel('Inicio').fill('2025-01-01')
    await form.getByLabel('Evaluación').fill('Aprobada para la filial')
    await save(contract)
    const agreement = main.locator('details').filter({ hasText: contract })
    await agreement.locator('summary').press('Enter')
    await agreement.getByRole('button', { name: 'Cambiar responsable' }).press('Enter')
    await agreement.getByLabel('Nuevo cargo').selectOption({ label: 'CTO' })
    await agreement.getByRole('button', { name: 'Confirmar reasignación' }).press('Enter')
    await expect(agreement.locator('dd').filter({ hasText: 'CTO' })).toBeVisible()
    await agreement.getByRole('button', { name: 'Vincular evidencia' }).press('Enter')
    await expect(agreement.getByText('No hay otras versiones vigentes y accesibles para esta empresa.')).toBeVisible()
    await agreement.getByRole('button', { name: 'Cancelar' }).press('Enter')
    const providers = main.getByRole('button', { name: 'Proveedores', exact: true })
    await providers.press('Enter')
    await expect(providers).toHaveAttribute('aria-pressed', 'true')
    const detail = main.locator('details').filter({ has: page.locator('summary').filter({ hasText: supplier }) })
    await expect(detail).toHaveJSProperty('open', false)
    await detail.locator('summary').press('Enter')
    await expect(detail).toHaveJSProperty('open', true)
    await detail.getByRole('button', { name: 'Explorar dependencias' }).press('Enter')
    const heading = main.getByRole('heading', { name: /Impacto y relaciones/ })
    await expect(heading).toBeFocused()
    await expect(heading).toContainText(supplier)
    const path = main.getByRole('button', { name: new RegExp(service) })
    await expect(path).toContainText('Servicio del contrato vigente')
    await expect(path).toContainText('Responsable · OSI')
    await path.press('Enter')
    await expect(heading).toContainText(service)
    await expect(heading).toBeFocused()
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
})
