import { readFile } from 'node:fs/promises'
import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'

const toggle = (page: Page) => page.getByRole('button', { name: 'Modo oscuro', exact: true })

async function checkDarkView(page: Page, name: string) {
    await page.evaluate(() => document.fonts.ready)
    await expect(page.locator('html')).toHaveAttribute('data-design-theme', 'dark')
    expect.soft(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), name).toBe(0)
    const { violations } = await new AxeBuilder({ page }).withRules(['color-contrast']).analyze()
    expect.soft(violations.flatMap(v => v.nodes.map(n => [n.target, n.failureSummary])), name).toEqual([])
    if (process.env.WORKSPACE_SNAPSHOTS && ['inicio', 'riesgos', 'colores', 'dialogo'].includes(name)) {
        await page.screenshot({
            path: test.info().outputPath('oscuro-' + name + '.png'),
            fullPage: name !== 'dialogo',
            animations: 'disabled',
        })
    }
}

test.afterEach(async ({ page }) => {
    expect(await page.pageErrors()).toEqual([])
})

test('mantiene accesibles el selector, la sección y el pie de la guía', async ({ page }, testInfo) => {
    await page.goto('/diseno?tema=oscuro#patrones')
    await expect(toggle(page)).toBeVisible()
    await page.evaluate(() => document.fonts.ready)
    const version = page.getByRole('navigation').getByText('En revisión', { exact: true })
    if (testInfo.project.name === 'móvil') {
        await page.setViewportSize({ width: 375, height: 800 })
        await expect(toggle(page)).toBeInViewport({ ratio: 1 })
        await page.getByRole('button', { name: 'Abrir menú' }).click()
        await expect(page.getByRole('link', { name: 'Revisión de evidencias' })).toHaveAttribute('aria-current', 'page')
        await expect(version).toBeInViewport({ ratio: 1 })
        return
    }
    const section = page.getByRole('banner').getByText('Revisión de evidencias', { exact: true }).filter({ visible: true })
    for (const width of [1280, 1024, 1440]) {
        await page.setViewportSize({ width, height: 720 })
        await expect.soft(version).toBeInViewport({ ratio: 1, timeout: 1200 })
        await expect(section).toBeVisible()
        expect.soft(await section.evaluate(el => el.scrollWidth - el.clientWidth), String(width)).toBe(0)
    }
})

test('alterna por teclado sin perder el foco, el desplazamiento ni la solicitud de ejemplo', async ({ page }) => {
    await page.emulateMedia({ colorScheme: 'dark' })
    await page.goto('/diseno?v=2#formularios')
    const button = toggle(page)
    const evidence = page.getByRole('textbox', { name: 'Evidencia solicitada' })
    await expect(button).toHaveAttribute('aria-pressed', 'false')
    await evidence.fill('Informe de accesos')
    await button.focus()
    await page.evaluate(() => window.scrollTo(0, 12))
    const top = await page.evaluate(() => window.scrollY)
    expect(top).toBeGreaterThan(0)
    await page.keyboard.press('Space')
    await expect(button).toHaveAttribute('aria-pressed', 'true')
    await expect(button).toBeFocused()
    await expect(button).not.toHaveCSS('outline-style', 'none')
    await expect(evidence).toHaveValue('Informe de accesos')
    expect(await page.evaluate(() => window.scrollY)).toBe(top)
    await expect(page).toHaveURL(url => url.hash === '#formularios'
        && url.searchParams.get('tema') === 'oscuro' && url.searchParams.get('v') === '2')
    await expect(page.getByRole('banner')).not.toHaveCSS('background-color', 'rgb(255, 255, 255)')

    await page.keyboard.press('Enter')
    await expect(button).toHaveAttribute('aria-pressed', 'false')
    await expect(button).toBeFocused()
    await expect(page.locator('html')).not.toHaveAttribute('data-design-theme')
    await expect(page).toHaveURL('/diseno?v=2#formularios')
    await expect(evidence).toHaveValue('Informe de accesos')
})

test('mantiene el enlace oscuro al cambiar de sección y limita la vista previa a la guía', async ({ page }) => {
    await page.emulateMedia({ colorScheme: 'dark' })
    await page.goto('/diseno?tema=oscuro&v=2#botones')
    await expect(toggle(page)).toHaveAttribute('aria-pressed', 'true')
    await page.getByRole('button', { name: 'Buscar en la guía' }).click()
    const search = page.getByRole('searchbox', { name: 'Buscar sección' })
    await search.fill('Tablas')
    await search.press('Enter')
    await expect(page.getByRole('heading', { level: 1, name: 'Tablas' })).toBeFocused()
    await expect(page).toHaveURL(url => url.hash === '#tablas' && url.searchParams.get('tema') === 'oscuro')
    await expect(toggle(page)).toHaveAttribute('aria-pressed', 'true')
    await toggle(page).click()
    await expect(page).toHaveURL('/diseno?v=2#tablas')
    await toggle(page).click()
    await expect(page.locator('html')).toHaveAttribute('data-design-theme', 'dark')
    await page.goto('/login?tema=oscuro')
    await expect(page.getByRole('heading', { name: 'Iniciar sesión' })).toBeVisible()
    await expect(page.locator('html')).not.toHaveAttribute('data-design-theme')
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark')
    await expect(page.getByRole('main')).toHaveCSS('background-color', 'rgb(19, 36, 48)')
    await expect(toggle(page)).toHaveCount(0)
    await page.goto('/diseno')
    await expect(toggle(page)).toHaveAttribute('aria-pressed', 'false')
})

test('conserva el tema elegido al seguir enlaces de sección desde ambos temas iniciales', async ({ page }) => {
    for (const initialDark of [false, true]) {
        await page.goto('/diseno?v=2' + (initialDark ? '&tema=oscuro' : '') + '#botones')
        await toggle(page).click()
        await expect(toggle(page)).toHaveAttribute('aria-pressed', String(!initialDark))
        const menu = page.getByRole('button', { name: 'Abrir menú' })
        if (await menu.isVisible()) await menu.click()
        await page.getByRole('navigation').getByRole('link', { name: 'Tablas' }).click()
        await expect(page.getByRole('heading', { level: 1, name: 'Tablas' })).toBeFocused()
        await expect.soft(page).toHaveURL('/diseno?v=2' + (initialDark ? '' : '&tema=oscuro') + '#tablas')
        await expect.soft(toggle(page)).toHaveAttribute('aria-pressed', String(!initialDark))
    }
})

test('actualiza la muestra y la descarga de colores al cambiar de tema', async ({ page }) => {
    await page.goto('/diseno?tema=oscuro#colores')
    const download = async (filename: string) => {
        const pending = page.waitForEvent('download')
        await page.getByRole('button', { name: 'Descargar tokens' }).click()
        const file = await pending
        expect(file.suggestedFilename()).toBe(filename)
        return JSON.parse(await readFile(await file.path(), 'utf8'))
    }
    await expect(page.getByRole('button', { name: 'Copiar brand Verde Tayka GRC #4DD9C1', exact: true })).toBeVisible()
    const dark = await download('tayka-grc-tokens-oscuro.json')
    expect(dark).toMatchObject({ theme: 'dark', colors: { brand: '#4DD9C1', track: '#0D1B26' } })
    await toggle(page).click()
    await expect(page.getByRole('button', { name: 'Copiar brand Verde Tayka GRC #08796B', exact: true })).toBeVisible()
    const light = await download('tayka-grc-tokens.json')
    expect(light).toMatchObject({ colors: { brand: '#08796B' }, typography: dark.typography, spacing: dark.spacing })
    expect(light).not.toHaveProperty('theme')
})

test('redibuja el gráfico y conserva el control elegido y la tabla equivalente', async ({ page }) => {
    await page.goto('/diseno#graficos')
    await page.getByRole('button', { name: 'Copias de seguridad' }).press('Enter')
    const name = 'Cobertura mensual de Copias de seguridad'
    const chart = page.getByRole('img', { name })
    const pixels = () => chart.evaluate((canvas: HTMLCanvasElement) => canvas.toDataURL())
    const light = await pixels()
    await expect(toggle(page)).toBeVisible()
    await toggle(page).click()
    await expect.poll(pixels).not.toBe(light)
    await expect(page.getByRole('table', { name }).getByRole('row').last().getByRole('cell'))
        .toHaveText([/5 de 5\s*100 %/, /4 de 5\s*80 %/])
})

test('comprueba contraste y ancho de todas las secciones y el diálogo en oscuro', async ({ page }) => {
    test.slow()
    await page.goto('/diseno?tema=oscuro#inicio')
    await expect(toggle(page)).toHaveAttribute('aria-pressed', 'true')
    const sections = [
        'inicio', 'colores', 'tipografia', 'espaciado', 'iconos', 'botones', 'formularios',
        'estados', 'tablas', 'dialogos', 'graficos', 'riesgos', 'patrones',
    ]
    for (const section of sections) {
        if (section !== 'inicio') {
            const menu = page.getByRole('button', { name: 'Abrir menú' })
            if (await menu.isVisible()) await menu.click()
            const link = page.getByRole('navigation').locator('a[href="#' + section + '"]')
            const name = (await link.innerText()).trim()
            await link.click()
            await expect(page.getByRole('heading', { level: 1, name, exact: true })).toBeVisible()
        }
        await expect(page.locator('main section').first()).toBeVisible()
        await checkDarkView(page, section)
        if (section === 'dialogos') {
            const trigger = page.getByRole('button', { name: 'Eliminar borrador' })
            await trigger.click()
            const dialog = page.getByRole('dialog', { name: '¿Eliminar el borrador?' })
            await expect(dialog.getByRole('button', { name: 'Cancelar' })).toBeFocused()
            await expect(dialog).not.toHaveCSS('background-color', 'rgb(255, 255, 255)')
            await checkDarkView(page, 'dialogo')
            await page.keyboard.press('Escape')
            await expect(trigger).toBeFocused()
        }
    }
})
