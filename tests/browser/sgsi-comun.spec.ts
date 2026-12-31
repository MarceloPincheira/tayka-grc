import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'
import { openDestination } from './navigation'

test('distingue un SGSI sin declaración de uno con sociedades pendientes al crear un servicio', async ({ page }) => {
    await loginOfficer(page)
    const dialog = page.getByRole('dialog', { name: 'Crear alcance del SGSI' })
    for (const { count, active } of [{ count: 0, active: true }, { count: 1, active: true }, { count: 2, active: true }, { count: 2, active: false }]) {
        await page.goto('/')
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
        await page.route('**/controles', async route => {
            const response = await route.fetch()
            const json = await response.json()
            const group = 'Grupo de Prueba del Faro'
            const companies = json.props.companies.slice(0, 2)
            json.props.auth.sgsiGroup = null
            json.props.corporateName = active ? group : null
            json.props.companies = companies
            json.props.declarations = count ? [{ id: 23, group_name: group, version: 1, companies: companies.slice(0, count) }] : []
            await route.fulfill({ response, json })
        }, { times: 1 })
        await openDestination(page, 'Cumplimiento', 'Controles')
        await page.getByRole('button', { name: 'Marcos y alcances' }).click()
        await page.getByRole('button', { name: 'Crear alcance', exact: true }).click()
        const company = dialog.locator('select[name=company_id]')
        if (!active) {
            await expect(dialog.locator('input[name=declaration_id]')).toHaveCount(0)
            await expect(dialog).not.toContainText('Grupo de Prueba del Faro')
            await expect(company).toHaveCount(1)
            await expect(company.locator('option').filter({ hasText: 'Grupo de Prueba del Faro' })).toHaveCount(0)
        } else if (!count) {
            await expect(dialog).toContainText('Aún no hay una declaración de alcance', { timeout: 3000 })
            await expect(company).toHaveValue('')
            expect(await company.evaluate((s: HTMLSelectElement) => s.validity.valueMissing)).toBe(true)
            await company.selectOption({ index: 1 })
            await expect(dialog).toContainText('El servicio se seguirá en la sociedad seleccionada')
        } else {
            await expect(dialog.locator('input[name=declaration_id]')).toHaveValue('23')
            if (count === 1) {
                await expect(dialog).toContainText('aún no incluye a todas las empresas')
            }
            await expect(dialog.getByRole('radio', { name: /Todas las empresas declaradas/ })).toBeChecked()
            await expect(company).toHaveCount(0)
        }
        await page.keyboard.press('Escape')
    }
})

// El modo afecta a toda la instalación. Ejecutar con un proyecto de prueba aislado.
if (process.env.SGSI_GROUP_TEST === '1') {
    test('consulta el SGSI de grupo y vuelve a la selección por empresa', async ({ page }, info) => {
        const name = 'Grupo de Prueba del Faro'
        const url = '/organizacion?tab=empresas'
        const configure = page.getByRole('button', { name: 'Configurar SGSI' })
        const dialog = page.getByRole('dialog')
        const submit = dialog.getByRole('button', { name: 'Guardar configuración' })
        const company = page.getByRole('combobox', { name: 'Empresa', exact: true })
        await loginOfficer(page)
        await page.goto(url)
        await expect(configure).toBeVisible({ timeout: 3500 })
        await configure.click()
        await dialog.getByRole('checkbox', { name: 'Usar un grupo empresarial' }).check()
        await dialog.getByLabel('Nombre del grupo').fill(name)
        await dialog.getByRole('radio', { name: 'Una empresa custodia los documentos del grupo' }).check()
        const registrar = dialog.getByRole('combobox', { name: '¿Qué empresa administrará los nuevos documentos del grupo?', exact: true })
        await expect(registrar).toBeVisible({ timeout: 3000 })
        await expect(registrar).toHaveAccessibleDescription(/permisos y reglas de revisión/)
        await expect(dialog).toContainText('La declaración de alcance define qué sociedades')
        const [selected] = await registrar.selectOption({ index: 1 })
        const manager = await registrar.locator('option:checked').innerText()
        await dialog.getByRole('radio', { name: 'Elegir la empresa en cada documento' }).check()
        await expect(registrar).toHaveCount(0)
        await dialog.getByRole('radio', { name: 'Una empresa custodia los documentos del grupo' }).check()
        await expect(registrar).toHaveValue(selected)
        await expect.soft(submit).toBeInViewport({ ratio: 1, timeout: 1000 })
        await reviewPage(page)
        await page.screenshot({ path: info.outputPath('configurar-grupo.png') })
        await page.setViewportSize({ width: 375, height: 812 })
        await expect.soft(submit).toBeInViewport({ ratio: 1, timeout: 1000 })
        await reviewPage(page)
        await page.screenshot({ path: info.outputPath('configurar-grupo-movil.png') })
        await submit.click()
        await expect(dialog).toBeHidden()
        await expect(page.getByText('Administra los documentos nuevos · ' + manager, { exact: true })).toBeVisible()
        await page.getByRole('link', { name: 'Gestionar la declaración de alcance del grupo' }).click()
        await expect(page.getByRole('region', { name: 'Declaración de alcance' })).toBeVisible()
        await page.setViewportSize({ width: 1440, height: 900 })
        for (const [path, button] of [['/', /Filtros del panel/], ['/?view=indicadores', /Filtros del panel/],
            ['/controles?tab=cobertura', /^Filtros/], ['/evidencias?view=solicitudes', /Más filtros/]] as const) {
            await page.goto(path)
            await expect(page.getByRole('main')).toContainText(name)
            await page.getByRole('button', { name: button }).first().click()
            await expect(company).toHaveCount(0)
        }
        for (const path of ['/buscar?q=Ejemplo', '/inventario', '/inventario?tab=assets&tipo=personas', '/riesgos', '/acciones', '/auditorias']) {
            await page.goto(path)
            await expect(page.getByRole('main')).toContainText(name, { timeout: 3000 })
            await expect(page.getByRole('combobox', { name: /^(Filtrar por empresa|Empresa|Empresa de ejercicio)$/ })).toHaveCount(0)
        }
        await page.goto(url)
        await configure.click()
        await dialog.getByRole('radio', { name: 'Elegir la empresa en cada documento' }).check()
        await expect(registrar).toHaveCount(0)
        await submit.click()
        await expect(dialog).toBeHidden()
        await expect(page.getByText('Administra los documentos nuevos · ' + manager, { exact: true })).toHaveCount(0)
        await expect(page.getByText(name, { exact: true }).first()).toBeVisible()
        await configure.click()
        await dialog.getByRole('checkbox', { name: 'Usar un grupo empresarial' }).uncheck()
        await expect(dialog.getByLabel('Nombre del grupo')).toHaveCount(0)
        await submit.click()
        await expect(dialog).toBeHidden()
        await expect(page.getByRole('link', { name: 'Gestionar la declaración de alcance del grupo' })).toHaveCount(0)
        await expect(page.getByText(name, { exact: true })).toHaveCount(0)
        await page.goto('/')
        await page.getByRole('button', { name: /Filtros del panel/ }).click()
        await expect(company).toBeVisible()
    })
}
