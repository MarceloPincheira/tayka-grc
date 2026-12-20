import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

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
    await main.getByLabel('Razón social').fill(company)
    await main.getByLabel('País').fill('Chile')
    await main.getByRole('button', { name: 'Guardar empresa' }).press('Enter')
    await expect(main.getByText(company, { exact: true })).toBeVisible()

    await page.goto('/inventario')
    await open('Servicios')
    await form.getByLabel('Empresa').selectOption({ label: company })
    await form.getByLabel('Nombre').fill(service)
    await form.getByLabel('Responsable').selectOption({ label: 'Oficial de pruebas 1' })
    await save(service)
    await open('Proveedores')
    await form.getByLabel('Nombre').fill(supplier)
    await save(supplier)
    await open('Contratos')
    await form.getByLabel('Empresa').selectOption({ label: company })
    await form.getByLabel('Proveedor').selectOption({ label: supplier })
    await form.getByLabel('Servicio contratado').fill(contract)
    await form.getByLabel('Servicio del inventario').selectOption({ label: service })
    await form.getByLabel('Responsable').selectOption({ label: 'Oficial de pruebas 2' })
    await form.getByLabel('Criticidad').fill('Alta')
    await form.getByLabel('Inicio').fill('2025-01-01')
    await form.getByLabel('Evaluación').fill('Aprobada para la filial')
    await save(contract)
    await main.getByRole('button', { name: 'Proveedores', exact: true }).press('Enter')
    const detail = main.locator('details').filter({ hasText: supplier })
    await detail.locator('summary').press('Enter')
    await detail.getByRole('button', { name: 'Explorar dependencias' }).press('Enter')
    const heading = main.getByRole('heading', { name: /Impacto y relaciones/ })
    await expect(heading).toBeFocused()
    await expect(heading).toContainText(supplier)
    const path = main.getByRole('button', { name: new RegExp(service) })
    await expect(path).toContainText('Servicio del contrato vigente')
    await expect(path).toContainText('Responsable · Oficial de pruebas 1')
    await path.press('Enter')
    await expect(heading).toContainText(service)
    await expect(heading).toBeFocused()
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
})
