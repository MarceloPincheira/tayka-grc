import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test('separa la conexión activa del envío opcional y de los permisos de administración', async ({ page }, info) => {
    await loginOfficer(page)
    await page.goto('/perfil?tab=conexiones')
    // Solo se simula la proyección de la conexión y la lectura. No se crea una sesión de conector.
    const server = 'https://grc.example.org'
    const connection = {
        id: 31, client: 'chatgpt', destination: server, expires_at: '2032-01-01T00:00:00Z',
        operations: ['read', 'content'], classes: ['internal'], content: true, restricted_content: false, connected: true,
    }
    const writes: string[] = []
    await page.route('**/asistencia-local**', async route => {
        if (route.request().method() !== 'GET') {
            writes.push(route.request().method())
            return route.abort()
        }
        const url = new URL(route.request().url())
        const response = await route.fetch({ url: url.origin + url.pathname })
        const json = await response.json()
        const preview = url.search ? {
            connection: 31, client: 'chatgpt', destination: server, type: 'document', id: 42,
            version: '2', revision: 'abc', classification: 'internal', text: 'Fragmento de prueba',
        } : null
        json.url = url.pathname + url.search
        const pending = { ...connection, id: 32, client: 'codex', connected: false }
        Object.assign(json.props, { preview, connections: [connection, pending], fragments: [{ id: 8, session_id: 31 }] })
        await route.fulfill({ response, json })
    })
    await page.getByRole('link', { name: 'Gestionar o revocar conexiones locales' }).click()
    await expect(page.getByRole('heading', { name: 'Mis conexiones' })).toBeVisible()
    await expect(page.getByText('Activa', { exact: true })).toBeVisible({ timeout: 3000 })
    await expect(page.getByText('Esperando al conector', { exact: true })).toBeVisible()
    await expect(page.getByText(/cinco minutos/)).toBeVisible()
    await expect(page.getByText(/Vuelve a tu aplicación/)).toBeVisible()
    await expect(page.getByText(/Permisos máximos por cuenta y aplicación/)).toBeVisible()
    await expect(page.getByRole('button', { name: 'Cancelar envío' })).toBeVisible()
    const share = page.locator('details').filter({ hasText: 'Compartir un fragmento' })
    await expect(share.locator('summary')).toContainText('Opcional')
    const source = share.getByRole('combobox', { name: 'Tipo de fuente' })
    await expect(source).toBeHidden()
    await reviewPage(page)
    if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath('conexion-activa.png'), fullPage: true })
    await share.locator('summary').click()
    await expect(share.getByText(/Revisar no envía/)).toBeVisible()
    const destination = share.getByRole('combobox', { name: 'Conexión de destino' })
    await expect(destination.getByRole('option', { name: /Codex CLI/ })).toHaveCount(0)
    await destination.selectOption('31')
    const id = share.getByRole('spinbutton')
    const review = share.getByRole('button', { name: 'Revisar fragmento' })
    await expect(id).toHaveAccessibleDescription(/archivo.*Incorporar SGSI/)
    await id.fill('7')
    await expect(destination).toHaveAccessibleDescription(/clasificación restringida/)
    await expect(review).toBeDisabled()
    await source.selectOption('training')
    await expect(id).toHaveValue('')
    await id.fill('8')
    await expect(share.getByRole('status')).toContainText('clasificación restringida')
    await expect(review).toBeDisabled()
    await source.selectOption('document')
    await expect(share.getByRole('status')).toHaveCount(0)
    await expect(id).toHaveValue('')
    await expect(id).toHaveAccessibleDescription(/versión vigente/)
    await expect(review).toBeDisabled()
    await id.fill('42')
    if (process.env.WORKSPACE_SNAPSHOTS) await share.screenshot({ path: info.outputPath('compartir-fragmento.png') })
    await page.setViewportSize({ width: 360, height: 800 })
    await reviewPage(page)
    await review.click()
    await expect(page.getByRole('heading', { name: 'Revisar envío a ChatGPT Desktop' })).toBeVisible()
    expect(Object.fromEntries(new URL(page.url()).searchParams)).toEqual({ connection: '31', type: 'document', id: '42' })
    const authorize = page.getByRole('button', { name: 'Autorizar envío' })
    await page.getByLabel('Copia solo el fragmento').fill('Fragmento de prueba')
    await expect(authorize).toBeDisabled()
    await page.getByLabel('Autorizo un envío').check()
    await expect(authorize).toBeEnabled()
    expect(writes).toEqual([])
})

test('consulta permisos del conector e inventaría un documento sin usar IA', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/asistencia-local')
    await expect(page.getByText(/proveedor del modelo/).first()).toBeVisible()
    await page.goto('/incorporacion')
    await page.getByLabel('Empresa del lote').selectOption({ index: 1 })
    await page
        .getByLabel('Archivos o ZIP')
        .setInputFiles({
            name: 'revision.txt',
            mimeType: 'text/plain',
            buffer: Buffer.from('Código: DOC-77\nVersión: 2\nFecha: 2026-10-11'),
        })
    await page.getByRole('button', { name: 'Crear lote' }).click()
    await expect(page.getByText('revision.txt').first()).toBeVisible()
    await page.getByRole('button', { name: 'Consultar fuente' }).first().click()
    await expect(page.getByText(/2026-10-11/).first()).toBeVisible()
    const optional = page.getByRole('link', { name: /Revisar envío opcional del archivo/ })
    const source = (await optional.innerText()).match(/#(\d+)/)![1]
    await expect(optional).toHaveAttribute('href', '/asistencia-local?type=source&id=' + source + '#compartir')
    await expect(optional).toHaveAttribute('target', '_blank')
    const [local] = await Promise.all([page.waitForEvent('popup'), optional.click()])
    await expect(local.locator('#compartir')).toContainText('Archivo de incorporación #' + source)
    await expect(local.locator('#compartir').getByRole('spinbutton')).toHaveCount(0)
    await expect(local.getByRole('button', { name: 'Autorizar envío' })).toHaveCount(0)
    await local.close()
    await expect(optional).toBeVisible()
})
