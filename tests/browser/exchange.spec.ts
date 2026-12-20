import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { readFile } from 'node:fs/promises'
import { loginOfficer } from './auth'

test('guarda una plantilla, descarga la matriz y valida el Excel generado', async ({ page }) => {
    test.setTimeout(90_000)
    const code = randomUUID().slice(0, 8)
    const company = 'Filial ' + code
    const action = 'Validar respaldo ' + code
    await loginOfficer(page)
    await page.goto('/organizacion')
    await page.getByRole('button', { name: 'Empresas', exact: true }).click()
    await page.getByLabel('Razón social').fill(company)
    await page.getByLabel('País').fill('CL')
    await page.getByRole('button', { name: 'Guardar empresa' }).click()
    await expect(page.getByText(company, { exact: true })).toBeVisible()

    await page.goto('/acciones')
    await page.getByRole('button', { name: 'Registrar acción' }).click()
    const form = page.locator('#nuevo')
    await form.getByLabel('Acción de tratamiento').fill(action)
    await form.getByLabel('Empresa').selectOption({ label: company })
    await form.getByLabel('Responsable (cargo)').selectOption({ label: 'OSI' })
    await form.getByLabel('Plazo interno').fill('2030-10-01')
    await form.getByRole('button', { name: 'Registrar acción' }).click()
    await expect(page.getByRole('link', { name: action, exact: true })).toBeVisible()

    await page.goto('/intercambio')
    const selector = page.getByRole('combobox', { name: 'Empresa', exact: true })
    if (await selector.locator('option:checked').textContent() !== company) {
        await selector.selectOption({ label: company })
        await expect(page).toHaveURL(/company=\d+/)
    }
    await expect(page.getByRole('combobox', { name: 'Empresa', exact: true }).locator('option:checked')).toHaveText(company)
    await page.getByLabel('Nombre de la plantilla').fill('Matriz ' + code)
    await page.getByLabel('Encabezado de Descripción').fill('Medida correctiva')
    await page.getByRole('button', { name: 'Subir Descripción' }).click()
    await page.getByRole('button', { name: 'Guardar plantilla' }).click()
    await expect(page.getByText(/Identificador corporativo · Medida correctiva · Código local/)).toBeVisible()
    await page.getByLabel('Módulo').selectOption('actions')
    const downloadEvent = page.waitForEvent('download')
    await page.getByRole('link', { name: 'Descargar Excel' }).click()
    const download = await downloadEvent
    expect(download.suggestedFilename()).toMatch(/^tayka-actions-\d+\.xlsx$/)
    await page.getByLabel('Libro de acciones').setInputFiles({
        name: download.suggestedFilename(),
        mimeType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        buffer: await readFile(await download.path()),
    })
    await page.getByRole('button', { name: 'Revisar archivo' }).click()
    await expect(page.getByRole('cell', { name: action })).toBeVisible()
    await expect(page.getByRole('cell', { name: /OSI/ })).toBeVisible()
    await page.getByRole('button', { name: 'Seleccionar válidas' }).click()
    await page.getByLabel('Corregir 1 fila').selectOption({ label: 'Responsable (cargo)' })
    await page.getByLabel('Nuevo cargo responsable').selectOption({ label: 'CFO' })
    await page.getByRole('button', { name: 'Corregir y revalidar' }).click()
    await expect(page.getByText('Antes · OSI')).toBeVisible()
    await page.getByRole('button', { name: 'Seleccionar válidas' }).click()
    await page.getByLabel('Nuevo valor').fill('2031-01-15')
    await page.getByRole('button', { name: 'Corregir y revalidar' }).click()
    await expect(page.getByText('Antes · 2030-10-01')).toBeVisible()
    await page.getByRole('button', { name: 'Seleccionar válidas' }).click()
    await page.getByRole('button', { name: 'Aplicar 1 fila' }).click()
    await expect(page.getByText(/Procesada · #/)).toBeVisible()
    await expect(page.getByRole('cell', { name: 'CFO', exact: true })).toBeVisible()
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1)
})
