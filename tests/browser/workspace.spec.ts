import { expect, test } from '@playwright/test'
import AxeBuilder from '@axe-core/playwright'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('registra un sistema, consulta su impacto y verifica las vistas del oficial', async ({ page }, info) => {
    test.setTimeout(process.env.WORKSPACE_A11Y ? 240_000 : 100_000)
    const code = randomUUID().slice(0, 8)
    const company = 'Servicios ' + code
    const asset = 'Sistema ' + code
    const errors: string[] = []
    page.on('pageerror', error => errors.push(page.url() + ' ' + error.message + ' ' + error.stack?.slice(0, 180)))
    await loginOfficer(page)
    await page.goto('/organizacion')
    await page.getByRole('button', { name: 'Empresas', exact: true }).click()
    await page.getByLabel('Razón social').fill(company)
    await page.getByLabel('País').fill('CL')
    await page.getByRole('button', { name: 'Guardar empresa' }).click()
    await expect(page.getByText(company, { exact: true })).toBeVisible()

    await page.goto('/inventario')
    await page.getByRole('button', { name: 'Nuevo registro' }).click()
    const form = page.locator('main form')
    await form.getByLabel('Empresa').selectOption({ label: company })
    await form.getByLabel('Nombre').fill(asset)
    await form.getByLabel('Propietario').selectOption({ index: 1 })
    await form.getByLabel('Custodio').selectOption({ index: 1 })
    await form.getByLabel('Tipo').selectOption({ label: 'Sistema' })
    await form.getByLabel('Sensibilidad').fill('Restringida')
    await form.getByLabel('Criticidad').fill('Alta')
    await form.getByRole('button', { name: 'Guardar registro' }).click()
    await expect(page.locator("summary").getByText(asset, { exact: true })).toBeVisible()
    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka' })
    await search.fill(code)
    await search.press('Enter')
    await page.getByRole('link', { name: new RegExp(asset) }).click()
    await expect(page.getByRole('heading', { name: /Impacto y relaciones/ })).toContainText(asset)

    await page.goto('/')
    if (info.project.name === 'móvil') {
        await expect(page.getByRole('button', { name: /Riesgos/ })).toBeInViewport()
        await page.getByRole('button', { name: /Filtros del panel/ }).click()
    }
    await page.getByLabel('Empresa').first().selectOption({ label: company })
    await page.getByRole('button', { name: 'Aplicar', exact: true }).click()
    await expect(page).toHaveURL(/company=\d+/)
    await expect(page.getByRole('heading', { name: 'Panel ejecutivo' })).toBeVisible()
    const paths = await page.locator('aside nav a').evaluateAll(links => links.map(link => link.getAttribute('href')!))
    expect(paths).toHaveLength(16)
    for (const path of paths) {
        const response = await page.goto(path)
        expect(response?.status(), path).toBe(200)
        await expect(page.locator('main h1').first(), path).toBeVisible()
        await page.evaluate(() => document.fonts.ready)
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
        expect.soft(overflow, path).toBeLessThanOrEqual(1)
        if (process.env.WORKSPACE_A11Y) {
            const report = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze()
            for (const violation of report.violations) {
                console.log('Accesibilidad', path, violation.id, violation.nodes.map(n => n.target.join(' ')).join(' | '))
            }
            expect.soft(report.violations.map(v => v.id), path).toEqual([])
        }
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await page.screenshot({ path: info.outputPath((path.slice(1) || 'panel') + '.png') })
        }
    }
    expect(errors).toEqual([])
})
