import { expect, test, type Page } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

const group = 'Consorcio de ensayo Boreal'
const search = '/buscar?q=Ejemplo'
const queries = new Map([
    ['/', /Filtros del panel/],
    ['/?view=indicadores', /Filtros del panel/],
    ['/controles?tab=cobertura', /^Filtros/],
    ['/evidencias?view=solicitudes', /Más filtros/],
])
const consolidated = new Set([
    ...queries.keys(), search, '/inventario', '/inventario?tab=processes', '/inventario?tab=assets&tipo=personas',
    '/inventario?tab=suppliers', '/inventario?tab=clients', '/inventario?tab=contracts', '/inventario?tab=integrations',
    '/riesgos', '/acciones', '/auditorias', '/incidentes',
])

async function configure(page: Page, grouped: boolean) {
    await page.goto('/organizacion?tab=empresas')
    await page.getByRole('button', { name: 'Configurar SGSI' }).click()
    const dialog = page.getByRole('dialog')
    await dialog.getByRole('checkbox', { name: 'Usar un grupo empresarial' }).setChecked(grouped)
    if (grouped) {
        await dialog.getByLabel('Nombre del grupo').fill(group)
        await dialog.getByRole('radio', { name: 'Elegir la empresa en cada documento' }).check()
    }
    await dialog.getByRole('button', { name: 'Guardar configuración' }).click()
    await expect(dialog).toBeHidden()
}

// La configuración afecta a todos los usuarios. Usar un servidor de prueba aislado con un único worker.
if (process.env.SGSI_GROUP_TEST === '1') {
    test('distingue empresas usuarias y empresa contratante al registrar un servicio', async ({ page }) => {
        const name = 'Proveedor sintético ' + randomUUID().slice(0, 8)
        const dialog = page.getByRole('dialog')
        const supplier = page.locator('main details').filter({ hasText: name })
        await loginOfficer(page)
        for (const grouped of [true, false]) {
            await configure(page, grouped)
            await page.goto('/inventario?tab=suppliers')
            if (grouped) {
                await page.getByRole('button', { name: 'Nuevo registro' }).click()
                await dialog.getByLabel('Razón social').fill(name)
                await dialog.getByRole('button', { name: 'Guardar registro' }).click()
                await expect(dialog).toBeHidden()
            }
            await page.getByRole('searchbox', { name: 'Buscar en Proveedores' }).fill(name)
            await supplier.locator(':scope > summary').click()
            await supplier.getByRole('button', { name: 'Registrar servicio' }).click()
            const users = dialog.getByRole('group', { name: 'Empresas usuarias' })
            await expect(users).not.toContainText(group)
            const north = users.getByRole('checkbox', { name: /Lectura Norte/ })
            const south = users.getByRole('checkbox', { name: /Lectura Sur/ })
            await expect(north).toBeChecked({ checked: grouped, timeout: 1500 })
            await expect(south).toBeChecked({ checked: grouped })
            const all = users.getByRole('checkbox', { name: 'Todas las empresas' })
            await expect(all).toBeChecked({ checked: grouped })
            if (!grouped) await all.check()
            const row = users.locator('label').filter({ has: page.getByRole('checkbox', { name: /Lectura Sur/ }) })
            expect(await row.evaluate(el => el.offsetHeight)).toBeGreaterThanOrEqual(44)
            expect(await row.evaluate(el => el.querySelector('span')!.getBoundingClientRect().left
                - el.querySelector('input')!.getBoundingClientRect().right)).toBeGreaterThanOrEqual(4)
            await row.getByText('Lectura Sur', { exact: false }).click()
            await expect(south).not.toBeChecked()
            await expect(all).toHaveJSProperty('indeterminate', true)
            await expect(north).toBeChecked()
            const contractor = dialog.getByLabel('Empresa contratante')
            await expect(contractor).not.toContainText(group)
            await expect(contractor.locator('option:checked')).toHaveText('Sin confirmar')
            await page.keyboard.press('Escape')
        }
    })

    test('un enlace filtrado conserva la empresa y permite volver al grupo', async ({ page }) => {
        await loginOfficer(page)
        await configure(page, true)
        await page.goto('/evidencias?view=documentos')
        await page.getByRole('button', { name: 'Crear documento', exact: true }).click()
        const north = page.getByRole('dialog').locator('select[name=company_id] option').filter({ hasText: 'Lectura Norte' })
        const id = await north.getAttribute('value')
        expect(id).toMatch(/^\d+$/)
        const company = page.getByRole('main').getByRole('combobox', { name: 'Empresa', exact: true })
        await page.goto('/?company=' + id)
        const filters = page.getByRole('button', { name: /Filtros del panel/ })
        await expect(filters).toContainText('Lectura Norte')
        await filters.click()
        await expect(company).toHaveValue(id!)
        await page.locator('#filtros-panel').getByRole('link', { name: 'Limpiar' }).click()
        await expect(filters).toContainText(group)
        const absent = '/buscar?q=' + randomUUID()
        await page.goto(absent + '&company=' + id)
        await expect(company).toHaveValue(id!)
        await expect(company.locator('option:checked')).toHaveText('Sin resultados para esta empresa')
        await expect(company.locator('option:checked')).toBeDisabled()
        await page.getByRole('button', { name: 'Limpiar filtros' }).click()
        await expect(page).toHaveURL(absent)
        await expect(company).toHaveCount(0)
        await configure(page, false)
    })

    test('recorre el menú con grupo y custodia individual y luego sin grupo', async ({ page }) => {
        test.setTimeout(180_000)
        const errors: string[] = []
        page.on('pageerror', error => errors.push(error.message))
        await loginOfficer(page)
        const main = page.getByRole('main')
        const company = main.getByRole('combobox', { name: 'Empresa', exact: true })
        const menu = page.locator('nav[aria-label="Secciones"] a[href]')
        for (const grouped of [true, false]) {
            await configure(page, grouped)
            const links = await menu.evaluateAll(items => items.map(item => item.getAttribute('href')!))
            expect(new Set(links).size).toBeGreaterThanOrEqual(34)
            expect(links).toEqual(expect.arrayContaining(['/controles', '/inventario', '/auditorias', '/accesos', '/terceros', '/comite']))
            const paths = new Set([
                ...consolidated, ...links, '/perfil', '/controles?tab=legal', '/controles?tab=aplicabilidad',
                '/controles?tab=madurez', '/controles?tab=marcos', '/evidencias?view=documentos',
                '/evidencias?view=plantillas', '/riesgos/ciclos', '/organizacion?tab=reasignacion',
            ])
            for (const path of paths) {
                await test.step((grouped ? 'Con grupo ' : 'Sin grupo ') + path, async () => {
                    const response = await page.goto(path)
                    expect(response?.status(), path).toBe(200)
                    expect(new URL(page.url()).pathname).toBe(new URL(path, page.url()).pathname)
                    await expect(main).toBeVisible()
                    if (consolidated.has(path)) {
                        expect.soft((await main.innerText()).includes(group), path).toBe(grouped)
                    }
                    const toggle = queries.get(path)
                    if (toggle) {
                        await main.getByRole('button', { name: toggle }).first().click()
                        await expect.soft(company, path).toHaveCount(grouped ? 0 : 1, { timeout: 1000 })
                    }
                    if (path === '/') {
                        await main.getByRole('button', { name: /Revisar brechas/ }).click()
                        await expect.soft(main.getByRole('heading', { name: grouped ? 'Cobertura del grupo' : 'Cobertura de controles' })).toBeVisible({ timeout: 1000 })
                    }
                    if (path === '/evidencias?view=documentos') {
                        await main.getByRole('button', { name: 'Crear documento', exact: true }).click()
                        const options = page.getByRole('dialog').locator('select[name=company_id]')
                        await expect(options).toContainText('Lectura Norte')
                        await expect(options).toContainText('Lectura Sur')
                    }
                    const choices = await page.locator('select option').allTextContents()
                    expect.soft(choices.map(label => label.trim()), path).not.toContain(group)
                })
            }
            expect(errors).toEqual([])
        }
    })
}
