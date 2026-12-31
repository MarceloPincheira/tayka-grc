import { expect, test, type Locator } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

const document = {
    ref: 'documents:42:1', label: 'Documento', status: 'Borrador',
    name: 'Plan de pruebas ' + 'Norte'.repeat(16), company: 'Unidad de prueba',
    url: '/evidencias?view=documentos&version_id=42',
    snippet: [
        { text: '<b>Ejercicio</b> de ', match: false }, { text: 'recuperación', match: true },
        { text: ' regional (', match: false }, { text: 'DRP', match: true }, { text: ').', match: false },
    ],
}

const relatedDocument = {
    ...document, ref: 'documents:43:1', name: 'Reanudación operativa', status: 'Publicado',
    url: '/evidencias?view=documentos&version_id=43', semantic: true,
    snippet: [{ text: 'Restablecer los servicios tras la interrupción.', match: false }],
}
const relatedAsset = {
    ref: 'assets:7:1', name: 'Servidor de contingencia', company: 'Unidad de prueba',
    label: 'Activo', url: '/inventario?impact=assets:7', semantic: true,
}

async function verifySemanticResults(container: Locator) {
    const links = container.getByRole('link', { name: /Por significado/ })
    await expect(links).toHaveCount(2)
    await expect(links.first()).toHaveAttribute('href', relatedDocument.url)
    await expect(links.first()).toContainText(relatedDocument.status)
    await expect(links.first()).toContainText(relatedDocument.snippet[0]!.text)
    await expect(links.last()).toHaveAttribute('href', relatedAsset.url)
    await expect(links.last()).toContainText(relatedAsset.name)
    await expect(links.locator('mark')).toHaveCount(0)
    for (const link of await links.all()) {
        expect(await link.evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1)
    }
}

async function verifyDocument(link: Locator) {
    await expect(link).toHaveAttribute('href', document.url)
    await expect(link).toContainText(document.name)
    await expect(link).toContainText(document.status)
    await expect(link).toContainText('<b>Ejercicio</b> de recuperación regional (DRP).')
    await expect(link.locator('b')).toHaveCount(0)
    await expect(link.locator('mark')).toHaveText(['recuperación', 'DRP'])
    expect(await link.evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1)
}

test('distingue coincidencias literales y por significado en sugerencias y resultados', async ({ page }, info) => {
    await loginOfficer(page)
    if (info.project.name === 'móvil') await page.setViewportSize({ width: 320, height: 440 })
    const results = [document, relatedDocument, relatedAsset]
    await page.route('**/buscar/sugerencias', route => route.fulfill({ json: { results } }))
    await page.route(/\/buscar\?/, async route => {
        const response = await route.fetch()
        const json = await response.json()
        json.props.results = results
        json.props.pagination.total = results.length
        await route.fulfill({ response, json })
    })

    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC' })
    await search.fill('recuperación ante desastres')
    const panel = page.getByRole('navigation', { name: 'Secciones sugeridas' })
    const suggestion = panel.getByRole('link', { name: /Plan de pruebas/ })
    await verifyDocument(suggestion)
    await verifySemanticResults(panel)
    await search.press('ArrowDown')
    await expect(suggestion).toBeFocused()
    await suggestion.press('ArrowDown')
    const related = panel.getByRole('link', { name: /Reanudación operativa/ })
    await expect(related).toBeFocused()
    await expect(related).toBeInViewport()
    await reviewPage(page)
    await related.press('Escape')
    await expect(search).toBeFocused()
    await search.press('Enter')
    const result = page.getByRole('article').filter({ hasText: document.name })
    await verifyDocument(result.getByRole('link'))
    await verifySemanticResults(page.getByRole('article'))
    await expect(result.getByRole('button', { name: 'Añadir a favoritos' })).toBeVisible()
    await expect(result.getByText('Historial')).toHaveCount(0)
    await reviewPage(page)
})

test('encuentra el texto del archivo y abre la versión correcta desde el buscador', async ({ page }, info) => {
    const title = 'Protocolo de ensayos ' + crypto.randomUUID().slice(0, 8)
    await loginOfficer(page)
    await page.goto('/evidencias?view=documentos')
    await page.getByRole('button', { name: 'Crear documento', exact: true }).click()
    const dialog = page.getByRole('dialog')
    await dialog.locator('[name=title]').fill(title)
    await dialog.locator('[name=company_id]').selectOption({ label: 'Lectura Norte' })
    await dialog.locator('[name=kind]').selectOption('procedure')
    await dialog.getByRole('textbox', { name: 'Contenido del documento', exact: true }).fill('Respaldo y DRP del laboratorio.')
    await dialog.getByRole('button', { name: 'Guardar borrador' }).click()
    await expect(dialog).toBeHidden()

    await page.goto('/perfil')
    if (info.project.name === 'móvil') await page.setViewportSize({ width: 390, height: 440 })
    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC' })
    await search.fill('recuperación ante desastres')
    const link = page.getByRole('navigation', { name: 'Secciones sugeridas' }).getByRole('link').filter({ hasText: title })
    await expect(link.locator('mark')).toHaveText('DRP')
    const id = new URL(await link.evaluate(el => (el as HTMLAnchorElement).href)).searchParams.get('version_id')
    expect(id).toMatch(/^\d+$/)
    await link.click()
    await expect(page).toHaveURL(url => url.pathname === '/evidencias'
        && url.searchParams.get('view') === 'documentos' && url.searchParams.get('version_id') === id)
    await expect(dialog).toContainText(title + ' · v1')
})

test('relaciona una pregunta con un pasaje mediante el modelo local', async ({ page }) => {
    test.skip(!process.env.TAYKA_TEST_SEMANTIC, 'Requiere el servicio de inferencia en la red de prueba')
    const title = 'Simulacro ' + crypto.randomUUID().slice(0, 8)
    await loginOfficer(page)
    await page.goto('/evidencias?view=documentos')
    await page.getByRole('button', { name: 'Crear documento', exact: true }).click()
    const dialog = page.getByRole('dialog')
    await dialog.locator('[name=title]').fill(title)
    await dialog.locator('[name=company_id]').selectOption({ label: 'Lectura Norte' })
    await dialog.locator('[name=kind]').selectOption('procedure')
    const passage = 'Recuperación de los servicios tras una catástrofe'
    await dialog.getByRole('textbox', { name: 'Contenido del documento', exact: true }).fill(passage)
    await dialog.getByRole('button', { name: 'Guardar borrador' }).click()
    await expect(dialog).toBeHidden()
    await page.goto('/perfil')
    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC' })
    await search.fill('Cómo restaurar las operaciones después de un desastre')
    const link = page.getByRole('navigation', { name: 'Secciones sugeridas' }).getByRole('link').filter({ hasText: title })
    await expect(link).toContainText('Por significado')
    await expect(link).toContainText(passage)
    await search.press('Enter')
    const result = page.getByRole('article').filter({ hasText: title }).getByRole('link')
    await expect(result).toContainText('Por significado')
    await result.click()
    await expect(dialog).toContainText(title + ' · v1')
})
