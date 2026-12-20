import { test, expect } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

// bin/review-ux prepara su propia base y un oficial con contenido de ejemplo.
if (process.env.WORKSPACE_UX === '1') {
    test('revisión de las vistas con datos de ejemplo', async ({ page }, info) => {
        test.setTimeout(240_000)
        page.setDefaultTimeout(8_000)
        const errors: string[] = []
        page.on('pageerror', error => errors.push(page.url() + ' ' + error.message))
        await loginOfficer(page)
        const paths = await page.locator('aside nav a').evaluateAll(links => links.map(link => link.getAttribute('href')!))
        expect(new Set(paths).size).toBe(17)
        expect(paths).toContain('/evidencias?view=lecturas')
        for (const path of [...paths, '/perfil', '/buscar?q=Ejemplo']) {
            await test.step(path, async () => {
                if (info.project.name === 'escritorio') await page.setViewportSize({ width: 1280, height: 720 })
                const response = await page.goto(path)
                expect(response?.status()).toBe(200)
                await expect(page.locator('main h1').first()).toBeVisible()
                if (path === '/comunicaciones' || path === '/intercambio') {
                    const company = page.getByRole('combobox', { name: 'Empresa', exact: true })
                    const option = company.locator('option').filter({ hasText: '[Ejemplo]' }).first()
                    const value = await option.getAttribute('value')
                    await company.selectOption(value!)
                    await expect(page).toHaveURL(url => url.searchParams.get('company') === value)
                }
                if (path === '/inventario') await expect(page.locator('main')).toContainText('[Ejemplo]')
                await reviewPage(page)
                const slug = path === '/evidencias?view=lecturas' ? 'biblioteca' : path.slice(1).split('?')[0] || 'panel'
                await page.screenshot({ path: info.outputPath(slug + '.png'), animations: 'disabled' })
                if (info.project.name === 'escritorio') {
                    await expect(page.locator('aside nav a').last()).toBeInViewport({ ratio: 1 })
                    await expect(page.locator('aside nav a').first()).toBeInViewport({ ratio: 1 })
                    await page.setViewportSize({ width: 1440, height: 900 })
                    await reviewPage(page, false)
                    await page.screenshot({ path: info.outputPath('1440', slug + '.png'), animations: 'disabled' })
                }
            })
        }
        const main = page.getByRole('main')
        await main.getByRole('combobox', { name: 'Tipo de registro', exact: true }).selectOption({ label: 'Activo' })
        const companies = main.getByRole('combobox', { name: 'Empresa', exact: true })
        const selected = await companies.locator('option').filter({ hasText: '[Ejemplo]' }).first().textContent()
        if (!selected) throw new Error('Falta la empresa de ejemplo en los resultados de búsqueda.')
        await companies.selectOption({ label: selected })
        await expect(main.getByRole('link').first()).toContainText(selected)
        await main.getByRole('button', { name: 'Limpiar filtros' }).click()
        await expect(companies).toHaveValue('')

        await page.goto('/comunicaciones')
        await main.getByRole('combobox', { name: 'Empresa' }).selectOption({ label: selected })
        await expect(page).toHaveURL(/company=/)
        const button = (name: string) => main.getByRole('button', { name, exact: true })
        await main.getByRole('searchbox', { name: 'Buscar registro' }).fill('riesgo')
        await main.locator('button[aria-pressed]').filter({ hasText: 'Riesgo ·' }).first().click()
        await button('Notas del oficial').click()
        await button('Nueva nota').click()
        const note = main.getByRole('textbox', { name: 'Nota privada' })
        await note.fill('Borrador de prueba')
        await button('Hilos compartidos').click()
        await button('Nuevo mensaje').click()
        await expect(main.getByRole('textbox', { name: 'Mensaje', exact: true })).toHaveValue('')
        await button('Notas del oficial').click()
        await expect(note).toHaveValue('Borrador de prueba')
        await button('Cancelar').click()
        await button('Canales de la empresa').click()
        await expect(main.getByRole('checkbox', { name: 'Chat interno' })).toBeChecked()

        await page.goto('/bitacora')
        const entry = main.locator('details').first()
        const event = await entry.locator('summary strong').innerText()
        await entry.locator('summary').press('Enter')
        await entry.getByRole('button', { name: 'Filtrar por evento' }).click()
        await expect(page).toHaveURL(url => url.searchParams.get('event') === event)
        await expect(main.getByLabel('Evento', { exact: true })).toHaveValue(event)
        expect(errors).toEqual([])
    })
}
