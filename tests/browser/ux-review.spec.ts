import { test, expect } from '@playwright/test'
import { views } from './ux-views.mjs'
import { loginOfficer } from './auth'
import { openCompanyView } from './ux-company'
import { reviewPage } from './reviewPage'

// bin/review-ux prepara su propia base y un oficial con contenido de ejemplo.
if (process.env.WORKSPACE_UX === '1') {
    test('revisión de las vistas con datos de ejemplo', async ({ page }, info) => {
        test.setTimeout(240_000)
        page.setDefaultTimeout(8_000)
        const errors: string[] = []
        page.on('pageerror', error => errors.push(page.url() + ' ' + error.message))
        page.on('console', message => {
            if (message.type() === 'error') errors.push(page.url() + ' ' + message.text())
        })
        page.on('response', response => {
            if (response.status() >= 400) errors.push(response.status() + ' ' + response.url())
        })
        page.on('requestfailed', request => {
            const reason = request.failure()?.errorText
            if (reason !== 'net::ERR_ABORTED') errors.push(request.url() + ' ' + reason)
        })
        await loginOfficer(page)
        const paths = await page.locator('aside nav a').evaluateAll(links => links.map(link => link.getAttribute('href')!))
        expect(paths).toContain('/mi-trabajo')
        expect(new Set([...paths, '/perfil', '/buscar']).size).toBe(Object.keys(views).length)
        expect(paths).not.toContain('/revision-documental')
        expect(paths).toContain('/evidencias?view=lecturas')
        const names: Record<string, string> = {
            '/': 'panel', '/mi-trabajo': 'mi-trabajo', '/?view=indicadores': 'indicadores', '/buscar?q=Ejemplo': 'buscar',
            '/evidencias?view=lecturas': 'biblioteca', '/organizacion?tab=personas': 'organizacion',
        }
        const destinations = [...paths, '/perfil', '/buscar?q=Ejemplo']
        const slugFor = (path: string) => names[path] ?? path.slice(1).replace('?tab=', '-')
        expect(Object.keys(views).sort()).toEqual(destinations.map(slugFor).sort())
        for (const path of destinations) {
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
                if (path === '/mi-trabajo' && info.project.name === 'móvil') {
                    const task = page.getByRole('main').getByRole('link', { name: /Revisar evidencia/ }).first()
                    await expect(task).toBeVisible()
                    const inset = await task.evaluate(link => {
                        const arrow = link.querySelector('svg')!
                        return link.getBoundingClientRect().right - arrow.getBoundingClientRect().right
                    })
                    expect(inset, 'La flecha debe seguir a la derecha de su tarea').toBeLessThanOrEqual(16)
                }
                await reviewPage(page)
                const slug = slugFor(path)
                await page.screenshot({ path: info.outputPath(slug + '.png'), animations: 'disabled' })
                if (info.project.name === 'escritorio') {
                    const nav = page.getByRole('navigation', { name: 'Secciones', exact: true })
                    const checkMenu = async () => {
                        if (paths.includes(path)) await expect(nav.locator('[aria-current="page"]')).toBeInViewport({ ratio: 1 })
                        await expect(nav.getByRole('link').first()).toBeInViewport({ ratio: 1 })
                        await expect(nav.getByRole('link').last()).toBeInViewport({ ratio: 1 })
                        await expect(page.getByRole('link', { name: 'Tayka GRC' })).toBeInViewport({ ratio: 1 })
                        await expect(page.locator('aside a[href="/perfil"]')).toBeInViewport({ ratio: 1 })
                    }
                    await checkMenu()
                    await page.setViewportSize({ width: 1440, height: 900 })
                    await reviewPage(page, false)
                    await checkMenu()
                    await page.screenshot({ path: info.outputPath('1440', slug + '.png'), animations: 'disabled' })
                }
            })
        }
        const main = page.getByRole('main')
        await main.getByRole('combobox', { name: 'Tipo de registro', exact: true }).selectOption({ label: 'Activo' })
        const companies = main.getByRole('combobox', { name: 'Empresa', exact: true })
        await expect(page).toHaveURL(url => url.searchParams.has('type'))
        await expect(companies).toHaveCount(0)
        await openCompanyView(page, 'Sur')
        const selected = await companies.locator('option').filter({ hasText: '[Ejemplo] Nexo Norte' }).textContent()
        if (!selected) throw new Error('Falta la empresa de ejemplo en los resultados de búsqueda.')
        await companies.selectOption({ label: selected })
        await expect(main.getByRole('link').first()).toContainText(selected)
        await main.getByRole('button', { name: 'Limpiar filtros' }).click()
        await expect(page).toHaveURL(url => !url.searchParams.has('company') && !url.searchParams.has('type'))
        await expect(companies).toHaveCount(0)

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
