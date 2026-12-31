import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Locator } from '@playwright/test'
import { loginOfficer } from './auth'

for (const section of ['inicio', 'colores', 'iconos']) {
    test('el nombre accesible contiene el texto visible de los botones de ' + section, async ({ page }) => {
        await page.goto('/diseno#' + section)
        await expect(page.locator('main section').first()).toBeVisible()
        const accessibleName = {
            inicio: 'Copiar Tinta #102F3C',
            colores: 'Copiar ink Tinta #102F3C',
            iconos: 'Copiar ClipboardCheck Auditoría',
        }[section]
        await expect(page.getByRole('button', { name: accessibleName, exact: true })).toBeVisible()
        const audit = await new AxeBuilder({ page }).withRules(['label-content-name-mismatch']).analyze()
        expect(audit.violations.flatMap(rule => rule.nodes.map(node => node.target))).toEqual([])
    })
}

test('los nombres y códigos de las muestras caben con texto ampliado en pantalla estrecha', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 720 })
    await page.goto('/diseno#inicio')
    await page.addStyleTag({ content: 'html { font-size: 125% !important }' })
    const swatches = page.getByRole('main').getByRole('button', { name: /Copiar/ })
    await expect(swatches).toHaveCount(5)
    await page.evaluate(() => document.fonts.ready)
    const sizes = await swatches.evaluateAll(items => items.map(item => {
        const code = item.lastElementChild!
        return { size: parseFloat(getComputedStyle(code).fontSize), overflow: code.scrollWidth - code.clientWidth }
    }))
    for (const sample of sizes) {
        expect(sample.size).toBeGreaterThanOrEqual(15)
        expect(sample.overflow).toBeLessThanOrEqual(1)
    }
})

async function expectMarker(navigation: Locator) {
    const active = navigation.locator('a[aria-current="page"]')
    await expect(active).toBeVisible()
    const border = await active.evaluate(el => getComputedStyle(el, '::before').borderLeftWidth)
    expect(parseFloat(border)).toBeGreaterThanOrEqual(2)
}

test('la guía y el GRC señalan el destino activo sin depender del color', async ({ page }, testInfo) => {
    const mobile = testInfo.project.name === 'móvil'
    const open = page.getByRole('button', { name: 'Abrir menú' })
    await page.goto('/diseno#colores')
    await expect(page.locator('main section').first()).toBeVisible()
    if (mobile) await open.press('Enter')
    await expectMarker(page.getByRole('navigation', { name: 'Sistema de diseño' }))

    await loginOfficer(page)
    await page.goto('/organizacion?tab=raci')
    if (mobile) await open.press('Enter')
    const sections = page.getByRole('navigation', { name: 'Secciones' })
    await expectMarker(sections)
    const compact = page.getByRole('button', { name: 'Contraer barra lateral' })
    if (!mobile) {
        await compact.press('Enter')
        await expectMarker(sections)
    }
})
