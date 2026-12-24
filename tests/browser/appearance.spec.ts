import { views } from './ux-views.mjs'
import { readFile, unlink } from 'node:fs/promises'
import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Locator, type Page } from '@playwright/test'
import { loginOfficer, loginReader, loginWithRecovery } from './auth'

const trigger = (page: Page) => page.getByRole('button', { name: 'Apariencia', exact: true })
const options = (container: Locator) => container.getByRole('radiogroup', { name: 'Apariencia', exact: true })
const choice = (group: Locator, name: string) => group.getByRole('radio', { name, exact: true })
const theme = (page: Page, value: 'light' | 'dark') => expect(page.locator('html')).toHaveAttribute('data-theme', value)

async function reviewDark(page: Page, name: string) {
    await theme(page, 'dark')
    await page.evaluate(() => document.fonts.ready)
    expect.soft(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), name).toBeLessThanOrEqual(1)
    const { violations } = await new AxeBuilder({ page }).withRules(['color-contrast']).analyze()
    expect.soft(violations.flatMap(v => v.nodes.map(node => [node.target, node.failureSummary])), name).toEqual([])
    if (process.env.WORKSPACE_SNAPSHOTS) {
        await page.screenshot({ path: test.info().outputPath(name + '.png'), animations: 'disabled' })
    }
}

test('sincroniza la cabecera y el perfil, respeta el sistema y guarda por cuenta', async ({ page, browser }, info) => {
    test.setTimeout(90_000)
    const device = info.project.name === 'móvil' ? 'mobile' : 'desktop'
    const file = 'storage/framework/testing/browser-identities/appearance-' + device + '.json'
    const { email, password, recovery } = JSON.parse(await readFile(file, 'utf8'))
    await unlink(file)
    const header = options(page.getByRole('banner'))
    const profile = options(page.getByRole('main'))
    const menu = page.getByRole('button', { name: 'Abrir menú' })
    const writes: unknown[] = []
    page.on('request', req => {
        if (req.url().endsWith('/perfil/tema') && req.method() === 'PATCH') writes.push(req.postDataJSON())
    })
    await page.emulateMedia({ colorScheme: 'light' })
    await loginWithRecovery(page, { email, password, recovery: recovery[0] })
    await expect(trigger(page)).toBeInViewport({ ratio: 1 })
    await theme(page, 'light')
    await page.emulateMedia({ colorScheme: 'dark' })
    await theme(page, 'dark')
    await trigger(page).press('Enter')
    await expect(choice(header, 'Sistema')).toBeChecked()
    await reviewDark(page, 'selector')
    await page.keyboard.press('Escape')
    await expect(header).toBeHidden()
    await expect(trigger(page)).toBeFocused()
    expect(writes).toEqual([])

    if (await menu.isVisible()) await menu.click()
    await page.getByRole('link', { name: /Mi perfil/ }).click()
    await expect(choice(profile, 'Sistema')).toBeChecked()
    if (device === 'desktop') await expect(profile).toBeInViewport({ ratio: 1 })
    const name = page.getByLabel('Nombre visible')
    await name.fill('Borrador sin guardar')
    await trigger(page).click()
    await choice(header, 'Claro').press('Space')
    await expect(header).toBeHidden()
    await expect(choice(profile, 'Claro')).toBeChecked()
    await theme(page, 'light')
    await expect(name).toHaveValue('Borrador sin guardar')
    await page.emulateMedia({ colorScheme: 'light' })
    await page.emulateMedia({ colorScheme: 'dark' })
    await theme(page, 'light')
    expect(writes).toEqual([{ theme: 'light' }])

    await page.route('**/perfil/tema', route => route.fulfill({ status: 503, json: {} }), { times: 1 })
    await choice(profile, 'Sistema').click()
    await expect(page.getByRole('alert')).toBeVisible()
    await expect(choice(profile, 'Claro')).toBeChecked()
    await theme(page, 'light')
    await choice(profile, 'Sistema').click()
    await expect(page.getByRole('alert')).toBeHidden()
    await theme(page, 'dark')
    await page.emulateMedia({ colorScheme: 'light' })
    await theme(page, 'light')
    await choice(profile, 'Oscuro').click()
    await theme(page, 'dark')
    await expect(name).toHaveValue('Borrador sin guardar')
    await trigger(page).click()
    await expect(choice(header, 'Oscuro')).toBeChecked()
    await page.keyboard.press('Escape')
    expect(writes).toEqual([{ theme: 'light' }, { theme: 'system' }, { theme: 'system' }, { theme: 'dark' }])

    await page.goBack()
    await expect(page).toHaveURL('/')
    await theme(page, 'dark')
    await page.reload()
    await expect(trigger(page)).toBeVisible()
    await theme(page, 'dark')
    await page.goto('/diseno')
    await expect(page.getByRole('button', { name: 'Modo oscuro', exact: true })).toHaveAttribute('aria-pressed', 'false')
    await page.goto('/bandeja')
    await theme(page, 'dark')
    // El guardado puede fallar después de que el usuario cierre el menú.
    await page.route('**/perfil/tema', async route => {
        await page.keyboard.press('Escape')
        await expect(header).toBeHidden()
        await route.fulfill({ status: 503, json: {} })
    }, { times: 1 })
    await trigger(page).click()
    await choice(header, 'Claro').click()
    await expect(page.getByRole('alert')).toContainText('No se pudo guardar la apariencia')
    await theme(page, 'dark')
    const stale = await page.context().newPage()
    await stale.goto('/')
    await theme(stale, 'dark')
    if (await menu.isVisible()) await menu.click()
    await page.getByRole('button', { name: 'Cerrar sesión' }).click()
    await expect(page).toHaveURL('/login')
    await theme(page, 'light')
    await loginReader(page)
    await theme(page, 'light')
    await trigger(stale).click()
    const result = stale.waitForResponse(r => r.url().endsWith('/perfil/tema'))
    await choice(options(stale.getByRole('banner')), 'Claro').click()
    expect((await result).status()).toBe(409)
    await expect(stale.getByRole('alert')).toContainText(/recarga/i)
    await stale.close()
    await page.reload()
    await trigger(page).click()
    await expect(choice(header, 'Sistema')).toBeChecked()

    const other = await browser.newPage({ colorScheme: 'light' })
    try {
        await loginWithRecovery(other, { email, password, recovery: recovery[1] })
        await theme(other, 'dark')
        await other.goto('/perfil')
        await expect(choice(options(other.getByRole('main')), 'Oscuro')).toBeChecked()
    } finally {
        await other.close()
    }
    expect(await page.pageErrors()).toEqual([])
})

test('mantiene la paleta y el contraste oscuro en todos los destinos', async ({ page }, info) => {
    if (info.project.name === 'móvil') await page.setViewportSize({ width: 360, height: 780 })
    test.setTimeout(180_000)
    await page.emulateMedia({ colorScheme: 'dark' })
    await loginOfficer(page)
    const paths = await page.locator('aside nav a').evaluateAll(links => links.map(link => link.getAttribute('href')!))
    expect(paths).toContain('/mi-trabajo')
    expect(new Set([...paths, '/perfil', '/buscar']).size).toBe(Object.keys(views).length)
    for (const path of [...paths, '/perfil', '/buscar?q=riesgo']) {
        await test.step(path, async () => {
            const response = await page.goto(path)
            expect(response?.status()).toBe(200)
            await expect(page.locator('main h1').first()).toBeVisible()
            await expect(page.getByRole('banner')).toHaveCSS('background-color', 'rgb(19, 36, 48)')
            await reviewDark(page, path.slice(1).replace(/[?=]/g, '-') || 'panel')
            if (path === '/organizacion?tab=raci') {
                await page.getByRole('button', { name: 'Nueva actividad' }).click()
                await expect(page.getByRole('dialog')).toBeVisible()
                await reviewDark(page, 'dialogo-raci')
                await page.keyboard.press('Escape')
            }
        })
    }
    expect(await page.pageErrors()).toEqual([])
})
