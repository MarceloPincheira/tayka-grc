import { randomUUID } from 'node:crypto'
import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('navega por teclado, confirma una respuesta, vincula un compromiso y vuelve a la pregunta', async ({ page }) => {
    test.setTimeout(120_000)
    const id = randomUUID().slice(0, 8)
    const title = 'Revisión de accesos ' + id
    const company = 'Cumplimiento ' + id
    const action = 'Validar accesos ' + id
    const errors: string[] = []
    page.on('pageerror', e => errors.push(e.message))
    const field = (name: string) => page.locator('main [name="' + name + '"]:visible')
    const button = (name: string) => page.getByRole('button', { name, exact: true })
    const width = async () => {
        await page.evaluate(() => document.fonts.ready)
        expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth), page.url()).toBeLessThanOrEqual(1)
    }

    await loginOfficer(page)
    await page.goto('/organizacion')
    await button('Empresas').click()
    await page.getByLabel('Razón social').fill(company)
    await page.getByLabel('País').fill('CL')
    await button('Guardar empresa').click()
    await expect(page.getByText(company, { exact: true })).toBeVisible()

    await page.goto('/riesgos')
    const search = page.locator('main').getByRole('textbox', { name: 'Buscar', exact: true })
    const entity = page.locator('main').getByRole('combobox', { name: 'Empresa' })
    await expect(entity).toBeVisible()
    if ((page.viewportSize()?.width ?? 0) < 500) {
        const searchBox = (await search.boundingBox())!
        const companyBox = (await entity.boundingBox())!
        expect(companyBox.y).toBeGreaterThan(searchBox.y + searchBox.height)
        expect(companyBox.width).toBeGreaterThanOrEqual(searchBox.width - 1)
    }
    await width()

    await page.goto('/terceros')
    await button('Crear cuestionario').press('Enter')
    await expect(field('title')).toBeFocused()
    await page.keyboard.press('Shift+Tab')
    await expect(button('Cancelar')).toBeFocused()
    await page.keyboard.press('Enter')
    await expect(button('Crear cuestionario')).toBeFocused()
    await page.keyboard.press('Enter')
    await field('title').fill(title)
    await field('company_id').selectOption({ label: company })
    await field('recipient').fill('Banco ' + id)
    await field('scope').fill('Autorizaciones')
    await field('period_from').fill('2026-01-01')
    await field('period_until').fill('2026-12-31')
    await field('questions').fill('AC01 | ¿Quién revisa las altas y bajas de accesos del equipo de gestión?')
    await width()
    await button('Crear borrador').press('Enter')
    await expect(page.getByRole('heading', { name: title })).toBeFocused()
    await field('answer').fill('El equipo de seguridad')
    await field('metric').fill('Responsables')
    await field('value').fill('3')
    await button('Confirmar respuesta').press('Enter')
    await page.getByText('Vincular un compromiso a una acción', { exact: true }).press('Enter')
    await field('external_due').fill('2027-06-30')
    await field('name').fill(action)
    await field('owner_position_id').selectOption({ label: 'CTO' })
    await expect(page.getByText(/Sin titular vigente en esta empresa/)).toBeVisible()
    await field('due_on').fill('2027-07-15')
    await width()
    await button('Registrar compromiso').press('Enter')
    await page.getByRole('link', { name: new RegExp(action) }).click()
    await expect(page.getByRole('heading', { name: action })).toBeVisible()
    await expect(page.getByText('Responsable (cargo) · CTO', { exact: true })).toBeVisible()
    await expect(page.getByText('Anterior al plazo interno')).toBeVisible()
    await width()
    await page.getByRole('link', { name: /Respuesta #.*Respuesta a tercero/ }).click()
    await expect(page).toHaveURL(/\/terceros\?id=\d+#pregunta-\d+$/)
    await expect(page.getByText('Responsables · 3')).toBeVisible()
    await page.locator('main').getByRole('link', { name: 'Debida diligencia', exact: true }).click()
    await page.locator('#buscar-cuestionario').fill('revision de accesos ' + id)
    await expect(page.getByRole('heading', { name: new RegExp(title) })).toBeVisible()
    await page.locator('#buscar-cuestionario').fill('Ausente ' + id)
    await expect(page.getByText(/Sin coincidencias/)).toBeVisible()
    await button('Limpiar filtros').press('Enter')
    await expect(page.locator('#buscar-cuestionario')).toBeFocused()
    expect(errors).toEqual([])
})
