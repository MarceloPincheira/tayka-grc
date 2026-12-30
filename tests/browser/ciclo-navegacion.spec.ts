import { expect, test, type Locator } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

// Chromium sin interfaz oculta las barras nativas, incluso si restan espacio en el escritorio.
test.use({ launchOptions: { ignoreDefaultArgs: ['--hide-scrollbars'] } })

async function expectLabelBesideIcon(link: Locator, name: string) {
    const label = link.getByText(name, { exact: true })
    await expect(label).toHaveCSS('opacity', '1')
    await expect.poll(async () => {
        const icon = (await link.locator('svg').boundingBox())!
        const text = (await label.boundingBox())!
        return Math.abs((icon.y + icon.height / 2) - (text.y + text.height / 2))
    }, { message: 'La etiqueta de ' + name + ' debe quedar centrada junto al icono', timeout: 2000 }).toBeLessThanOrEqual(1)
    await expect(label).toBeInViewport({ ratio: 1 })
}

test('conserva los grupos en memoria al navegar sin almacenamiento de sesión', async ({ page }) => {
    await loginOfficer(page)
    await page.addInitScript(() => {
        Object.defineProperty(window, 'sessionStorage', { get() { throw new DOMException('Bloqueado', 'SecurityError') } })
    })
    await page.goto('/riesgos')
    const nav = page.getByRole('navigation', { name: 'Secciones' })
    const risks = nav.getByRole('button', { name: 'Activos y riesgos' })
    const compliance = nav.getByRole('button', { name: 'Cumplimiento' })
    await expect(risks).toHaveAttribute('aria-expanded', 'true')
    await compliance.click()
    await nav.getByRole('link', { name: 'Controles', exact: true }).click()
    await expect(page).toHaveURL('/controles')
    await expect(risks).toHaveAttribute('aria-expanded', 'true')
    await compliance.click()
    await expect(compliance).toHaveAttribute('aria-expanded', 'false')
    await expect(risks).toHaveAttribute('aria-expanded', 'true')
})

test('la etiqueta de Personas y cuentas sigue al icono tras desplazar la barra compacta', async ({ page }) => {
    await page.setViewportSize({ width: 1920, height: 969 })
    await loginOfficer(page)
    await page.getByRole('button', { name: 'Contraer barra lateral' }).click()
    const nav = page.getByRole('navigation', { name: 'Secciones' })
    const people = nav.getByRole('link', { name: 'Personas y cuentas' })
    await nav.hover()
    await page.mouse.wheel(0, 1000)
    await expect.poll(() => nav.evaluate(el => el.scrollTop)).toBeGreaterThan(0)
    await people.hover()
    await expectLabelBesideIcon(people, 'Personas y cuentas')
    if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: test.info().outputPath('etiqueta-personas.png') })
    await page.mouse.move(260, 150)
    await expect(people.getByText('Personas y cuentas')).toHaveCSS('opacity', '0')
    await nav.getByRole('link', { name: 'Debida diligencia' }).focus()
    await page.keyboard.press('Tab')
    await expect(people).toBeFocused()
    await nav.evaluate(el => el.scrollBy(0, -60))
    await expectLabelBesideIcon(people, 'Personas y cuentas')
    await page.setViewportSize({ width: 1440, height: 840 })
    await expectLabelBesideIcon(people, 'Personas y cuentas')
})

test('centra los iconos con desplazamiento nativo y devuelve el ancho al panel', async ({ page }) => {
    await page.setViewportSize({ width: 1920, height: 969 })
    await loginOfficer(page)
    await page.getByRole('button', { name: 'Contraer barra lateral' }).click()
    const sidebar = page.locator('aside')
    const nav = sidebar.getByRole('navigation', { name: 'Secciones' })
    await expect(sidebar).toHaveCSS('width', '72px')
    const heading = page.getByRole('heading', { name: 'Panel ejecutivo' })
    await expect(heading).toBeVisible()
    const edge = (await sidebar.boundingBox())!.width
    expect.soft((await heading.boundingBox())!.x - edge).toBe(32)
    for (const icon of [sidebar.locator('a[href="/"] img'), nav.getByRole('link').first().locator('svg'), sidebar.locator('a[href="/perfil"]')]) {
        const box = (await icon.boundingBox())!
        expect.soft(Math.abs(box.x + box.width / 2 - edge / 2)).toBeLessThanOrEqual(1)
    }
    if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: test.info().outputPath('resumen-compacto.png') })

    await page.setViewportSize({ width: 1280, height: 720 })
    await nav.getByRole('link').first().hover()
    await page.mouse.wheel(0, 300)
    await expect.poll(() => nav.evaluate(el => el.scrollTop)).toBeGreaterThan(0)
    const links = nav.getByRole('link')
    await links.nth(-2).focus()
    await page.keyboard.press('Tab')
    const last = nav.getByRole('link', { name: 'Asistencia local' })
    await expect(last).toBeFocused()
    await expect(last).toBeInViewport({ ratio: 1 })
    await expectLabelBesideIcon(last, 'Asistencia local')
    await expect(sidebar.getByRole('link', { name: 'Mi perfil' })).toBeInViewport({ ratio: 1 })
    await expect(sidebar.getByRole('button', { name: 'Cerrar sesión' })).toBeInViewport({ ratio: 1 })
    expect(await nav.evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1)
    await nav.evaluate(el => { el.scrollTop = 0 })
    await expect(last.getByText('Asistencia local')).toHaveCSS('opacity', '0')
})

test('contrae la barra en escritorio, mantiene el acceso y recuerda la elección', async ({ page }) => {
    await loginOfficer(page)
    const sidebar = page.locator('aside')
    const collapse = page.getByRole('button', { name: 'Contraer barra lateral' })
    const expand = page.getByRole('button', { name: 'Expandir barra lateral' })
    const start = (await sidebar.boundingBox())!.width
    const width = (await page.locator('main').boundingBox())!.width
    await expect(collapse).toBeVisible()
    await collapse.press('Enter')
    await expect(expand).toHaveAttribute('aria-expanded', 'false')
    expect((await sidebar.boundingBox())!.width).toBeLessThan(start / 2)
    expect((await page.locator('main').boundingBox())!.width).toBeGreaterThan(width)
    await sidebar.getByRole('link', { name: 'Riesgos' }).click()
    await expect(page).toHaveURL(/riesgos/)
    await page.reload()
    await expect(expand).toBeVisible()
    await expect(sidebar.getByRole('link', { name: 'Riesgos' })).toHaveAttribute('aria-current', 'page')
    await expect(sidebar.getByRole('link', { name: /Mi perfil/ })).toBeVisible()
    await expect(sidebar.getByRole('button', { name: 'Cerrar sesión' })).toBeVisible()
    await reviewPage(page)
    if (process.env.WORKSPACE_SNAPSHOTS) {
        await page.screenshot({ path: test.info().outputPath('barra-compacta.png') })
        await page.setViewportSize({ width: 1440, height: 900 })
        await sidebar.getByRole('link', { name: 'Inventario' }).hover()
        await page.screenshot({ path: test.info().outputPath('barra-compacta-1440.png') })
    }
    await page.setViewportSize({ width: 900, height: 800 })
    await page.getByRole('button', { name: 'Abrir menú' }).click()
    await expect(sidebar).toBeVisible()
    expect((await sidebar.boundingBox())!.width).toEqual(start)
    await page.keyboard.press('Escape')
    await page.setViewportSize({ width: 1280, height: 800 })
    await expand.click()
    await page.reload()
    await expect(collapse).toHaveAttribute('aria-expanded', 'true')
})
