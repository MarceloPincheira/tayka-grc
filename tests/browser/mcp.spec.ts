import { createHash, randomBytes, randomUUID } from 'node:crypto'
import { readFile } from 'node:fs/promises'
import { expect, test } from '@playwright/test'
import { currentOtp, loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test.use({ trace: 'off', screenshot: 'off', video: 'off' })

test('abre las conexiones personales sin conservar contraseñas al cambiar de pestaña', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/perfil?tab=seguridad')
    const current = page.locator('#current-password')
    await current.fill(randomUUID())
    const tab = page.getByRole('button', { name: 'Conexiones', exact: true })
    await tab.press('Enter')
    await expect(page).toHaveURL('/perfil?tab=conexiones')
    await expect(tab).toHaveAttribute('aria-current', 'page')
    await expect(page.getByRole('heading', { name: 'Conexiones de IA' })).toBeVisible()
    await expect(current).toHaveCount(0)
    await page.getByRole('button', { name: 'Seguridad', exact: true }).click()
    await expect(current).toHaveValue('')
})

test('retoma el consentimiento tras TOTP, permite rechazarlo y revoca una conexión autorizada', async ({ page, request }, info) => {
    test.setTimeout(90_000)
    const directory = 'storage/framework/testing/browser-identities/'
    const device = info.project.name === 'móvil' ? 'mobile' : 'desktop'
    const { email, password, secret } = JSON.parse(await readFile(directory + 'mcp-' + device + '.json', 'utf8'))
    const { client_id, client_secret, redirect_uri, resource } = JSON.parse(await readFile(directory + 'mcp.json', 'utf8'))
    const target = new URL(redirect_uri)
    const button = (name: string) => page.getByRole('button', { name, exact: true })
    const authorize = button('Autorizar conexión')
    const empty = page.getByText('No tienes conexiones activas.')

    // Detener la redirección en el servidor local. El código solo se canjea desde el cliente de prueba.
    await page.route('https://**/*', route => route.abort())
    const callbacks: URL[] = []
    await page.route('/oauth/authorize', async route => {
        if (route.request().method() !== 'POST') return route.continue()
        expect(route.request().isNavigationRequest()).toBe(true)
        const fields = new URLSearchParams(route.request().postData() ?? '')
        expect([...fields.keys()].sort()).toEqual(['_token', 'decision', 'nonce'])
        const response = await route.fetch({ maxRedirects: 0 })
        expect([302, 303]).toContain(response.status())
        callbacks.push(new URL(response.headers().location))
        await route.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body: '<main>Decisión recibida</main>' })
    })
    async function connect() {
        const state = randomUUID()
        const verifier = randomBytes(32).toString('base64url')
        const params = new URLSearchParams({
            client_id, redirect_uri, resource, response_type: 'code', scope: 'mcp:use', state,
            code_challenge_method: 'S256', code_challenge: createHash('sha256').update(verifier).digest('base64url'),
        })
        await page.goto('/oauth/authorize?' + params)
        return { state, verifier }
    }
    async function decide(name: string, state: string) {
        await button(name).press('Enter')
        await expect(page.getByText('Decisión recibida')).toBeVisible()
        expect(callbacks.length).toBe(1)
        const redirect = callbacks.pop()!
        expect(redirect.origin).toBe(target.origin)
        expect(redirect.pathname).toBe(target.pathname)
        expect(Boolean(redirect.hash || redirect.username || redirect.password)).toBe(false)
        expect(redirect.searchParams.get('state')).toBe(state)
        return redirect.searchParams
    }

    await page.emulateMedia({ colorScheme: 'dark' })
    const first = await connect()
    await expect(page).toHaveURL('/login')
    await page.getByLabel('Correo electrónico').fill(email)
    await page.locator('input[type=password]').fill(password)
    await button('Continuar').click()
    await expect(page).toHaveURL('/two-factor-challenge')
    await expect(authorize).toHaveCount(0)
    await page.getByLabel('Código de verificación').fill(currentOtp(secret))
    await button('Verificar e ingresar').click()
    const main = page.getByRole('main')
    await expect(main.getByRole('heading', { name: 'Conectar ChatGPT' })).toBeVisible()
    await expect(main).toContainText(email)
    await expect(main).toContainText(target.host)
    await expect(main).toContainText('Solo lectura')
    await expect(main).toContainText('Controles')
    await expect(main).toContainText(/conservar/i)
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark')
    await reviewPage(page)
    const denied = await decide('Cancelar', first.state)
    expect(denied.get('error')).toBe('access_denied')
    expect(denied.has('code')).toBe(false)
    await page.goto('/perfil?tab=conexiones')
    await expect(empty).toBeVisible()

    const next = await connect()
    await expect(authorize).toBeEnabled()
    const granted = await decide('Autorizar conexión', next.state)
    expect(granted.has('code')).toBe(true)
    const token = await request.post('/oauth/token', {
        maxRedirects: 0,
        form: {
            grant_type: 'authorization_code', client_id, client_secret, redirect_uri, resource,
            code_verifier: next.verifier, code: granted.get('code')!,
        },
    })
    expect(token.status()).toBe(200)
    const { access_token, refresh_token } = await token.json()
    expect(Boolean(access_token && refresh_token)).toBe(true)
    const tools = () => request.post('/mcp', {
        maxRedirects: 0,
        headers: { Authorization: 'Bearer ' + access_token, Accept: 'application/json, text/event-stream' },
        data: { jsonrpc: '2.0', id: 1, method: 'tools/list', params: {} },
    })
    const available = await tools()
    expect(available.status()).toBe(200)
    expect((await available.json()).result.tools.map((tool: { name: string }) => tool.name)).toContain('consultar_controles')
    await page.goto('/perfil?tab=conexiones')
    const revoke = button('Revocar acceso de ChatGPT')
    await expect(revoke).toBeVisible()
    const persisted = await page.evaluate(() => JSON.stringify([location.href, history.state, localStorage, sessionStorage, document.body.innerHTML]))
    expect([client_secret, access_token, refresh_token, granted.get('code')].some(value => value && persisted.includes(value))).toBe(false)
    await reviewPage(page)
    await revoke.click()
    const dialog = page.getByRole('dialog', { name: /Revocar.*ChatGPT/ })
    await expect(dialog.getByRole('button', { name: 'Cancelar' })).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(revoke).toBeFocused()
    await revoke.click()
    await dialog.getByRole('button', { name: 'Confirmar revocación' }).click()
    await expect(dialog).toBeHidden()
    await expect(empty).toBeVisible()
    await page.reload()
    await expect(empty).toBeVisible()
    expect((await tools()).status()).toBe(401)
    expect(await page.pageErrors()).toEqual([])
})
