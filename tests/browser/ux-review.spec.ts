import { test, expect } from '@playwright/test'
import { views } from './ux-views.mjs'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

// bin/review-ux prepara su propia base y un oficial con contenido de ejemplo.
if (process.env.WORKSPACE_UX === '1') {
    test('mantiene la navegación de Biblioteca centrada en los documentos', async ({ page }, info) => {
        test.skip(info.project.name !== 'escritorio')
        await loginOfficer(page)
        await page.goto('/evidencias?view=documentos')
        const tabs = page.getByRole('navigation', { name: 'Vistas de biblioteca' })
        const documents = tabs.getByRole('button', { name: 'Documentos', exact: true })
        const heading = page.getByRole('heading', { name: 'Políticas, procedimientos y anexos' })
        for (const width of [1440, 375]) {
            await page.setViewportSize({ width, height: 900 })
            await expect(heading).toBeVisible({ timeout: 3000 })
            await expect(page.getByText(/Al evaluar un control.*publicada y vigente/)).toBeVisible()
            await expect(documents).toHaveAttribute('aria-current', 'page')
            await expect(page.getByRole('link', { name: 'Revisión documental', exact: true })).toHaveCount(0)
            await reviewPage(page)
            await page.screenshot({ path: info.outputPath('documentos-' + width + '.png') })
            await expect(tabs.getByRole('button', { name: 'Revisión documental' })).toHaveCount(0)
        }
    })

    test('conserva el borrador y la tabla del editor visual al cambiar de tema', async ({ page }, info) => {
        test.skip(info.project.name !== 'escritorio')
        await page.setViewportSize({ width: 1440, height: 900 })
        await loginOfficer(page)
        await page.goto('/evidencias?view=documentos')
        await page.getByRole('button', { name: 'Crear documento' }).click()
        const dialog = page.getByRole('dialog')
        await dialog.locator('[name=kind]').selectOption('annex')
        const visual = dialog.getByRole('textbox', { name: 'Contenido del documento' })
        await expect(visual).toBeVisible()
        await dialog.getByRole('button', { name: 'Tabla', exact: true }).click()
        await dialog.getByRole('button', { name: 'Insertar tabla' }).click()
        const cell = visual.locator('th').first()
        await cell.click()
        await page.keyboard.insertText('Responsable')
        await page.emulateMedia({ colorScheme: 'dark' })
        await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark')
        await expect(cell).toHaveText('Responsable')
        await reviewPage(page)
        await page.screenshot({ path: info.outputPath('editor-oscuro.png') })
        await page.emulateMedia({ colorScheme: 'light' })
        await expect(cell).toHaveText('Responsable')
    })

    test('permite leer el procedimiento vigente y su borrador en la biblioteca de ejemplo', async ({ page }, info) => {
        test.skip(info.project.name !== 'escritorio')
        await page.setViewportSize({ width: 1440, height: 900 })
        await loginOfficer(page)
        await page.goto('/evidencias?view=documentos')
        const row = page.getByRole('listitem').filter({ hasText: 'Recuperación del portal · Nexo Sur' })
        const dialog = page.getByRole('dialog')
        await expect(row).toContainText('Borrador')
        await reviewPage(page)
        await page.screenshot({ path: info.outputPath('versiones.png') })
        await row.getByRole('button', { name: /Leer versión 1/ }).click()
        await expect(dialog.locator('pre')).toContainText('Versión 1 ·')
        await expect(dialog.getByRole('link', { name: 'Descargar original' })).toBeVisible()
        await reviewPage(page)
        await page.screenshot({ path: info.outputPath('visor.png') })
        await page.keyboard.press('Escape')
        await row.getByRole('button', { name: /Ver versión 2/ }).click()
        await expect(dialog.locator('pre')).toContainText('Versión 2 ·')
        await expect(dialog.locator('pre')).not.toContainText('Versión 1 ·')
    })

    test('recupera la madurez del alcance al abrir el control y su formulario', async ({ page }, info) => {
        test.skip(info.project.name !== 'escritorio')
        await loginOfficer(page)
        await page.goto('/controles?tab=aplicabilidad')
        // El recorrido de GAP registra otra evaluación hoy. Consulta el corte original de los ejemplos.
        await page.getByRole('button', { name: 'Filtros', exact: true }).click()
        const date = page.getByLabel('Fecha de consulta')
        const yesterday = new Date(await date.inputValue())
        yesterday.setUTCDate(yesterday.getUTCDate() - 1)
        const cutoff = yesterday.toISOString().slice(0, 10)
        await date.fill(cutoff)
        await page.getByRole('button', { name: 'Filtrar', exact: true }).click()
        await expect(page).toHaveURL(url => url.searchParams.get('date') === cutoff)
        const dialog = page.getByRole('dialog', { name: /NX-ACC/ })
        const summary = dialog.getByRole('region', { name: 'Madurez del control' })
        const evidence = dialog.locator('select[name=version_id]')
        const document = dialog.locator('select[name=document_version_id]')
        const openForm = () => dialog.getByRole('button', { name: 'Reevaluar madurez' }).click()
        const decisions = page.getByRole('region', { name: 'Decisiones de aplicabilidad consolidadas' })
        const control = decisions.getByRole('row').filter({ hasText: 'NX-ACC' })
        await expect(control).toContainText('2 de 2 empresas')
        await control.getByRole('button', { name: /Ver detalle de NX-ACC/ }).click()
        const detail = dialog.getByText('Detalle por empresa y servicio', { exact: true })
        await expect(detail).toBeVisible()
        await dialog.getByRole('button', { name: /Nexo Norte.*Portal de operaciones/ }).click()
        await expect(dialog).toContainText('Nexo Norte')
        await expect(dialog).toContainText('Consulta al ' + cutoff.split('-').reverse().join('/'))
        await dialog.getByRole('tab', { name: 'Implementación' }).click()
        await expect(dialog.getByRole('button', { name: /Agregar medida|Vincular medida|Editar medida|Registrar prueba/ })).toHaveCount(0)
        await expect(summary).toBeInViewport({ ratio: 1 })
        await expect(summary).toContainText('Cada permiso elevado cuenta con una justificación vigente.')
        await expect(summary.locator('dd')).toHaveText(['4 de 5', '5 de 5', '1'])
        const files = await dialog.locator('a[href^="/evidencias/versiones/"], [data-preview-version]').evaluateAll(
            links => links.map(link => link.getAttribute('data-preview-version') ?? link.getAttribute('href')?.split('/').pop()))
        if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath('madurez.png') })
        const policy = dialog.locator('[data-preview-version]')
        await policy.click()
        const reader = page.getByRole('dialog', { name: /Política de acceso al portal.*Nexo Norte · v2/ })
        await expect(reader.locator('pre')).toContainText('Datos ficticios para revisión local.')
        await expect(reader.getByRole('button', { name: 'Exportar PDF' })).toHaveCount(0)
        await page.keyboard.press('Escape')
        await expect(policy).toBeFocused()
        await openForm()
        await expect(dialog.getByLabel('Nivel actual')).toHaveValue('4')
        await expect(dialog.getByLabel('Nivel objetivo')).toHaveValue('5')
        await expect(dialog.locator('[name=justification]')).toHaveValue('Cada permiso elevado cuenta con una justificación vigente.')
        for (const select of [document, evidence]) {
            await expect(select).toHaveValue(/^\d+$/)
            const version = await select.inputValue()
            expect(files).toContain(version)
        }
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await page.setViewportSize({ width: 1440, height: 1000 })
            await dialog.locator('form').scrollIntoViewIfNeeded()
            await page.screenshot({ path: info.outputPath('evaluacion.png'), animations: 'disabled' })
        }
        const north = await evidence.inputValue()
        await dialog.getByLabel('Nivel actual').selectOption('1')
        page.once('dialog', question => question.accept())
        await page.keyboard.press('Escape')
        await expect(detail).toBeVisible()
        await dialog.getByRole('button', { name: 'Cerrar', exact: true }).click()
        await expect(dialog).toBeHidden()
        await page.getByRole('button', { name: 'Madurez', exact: true }).click()
        const levels = page.getByRole('region', { name: 'Niveles de madurez por control' })
        await levels.getByRole('row').filter({ hasText: 'NX-ACC' }).getByRole('button', { name: 'Ver alcances · 2' }).click()
        await levels.getByRole('button', { name: /NX-ACC.*Nexo Sur.*Portal de operaciones/ }).click()
        await expect(dialog).toContainText('Nexo Sur')
        await openForm()
        await expect(dialog.getByLabel('Nivel actual')).toHaveValue('4')
        await expect(evidence).not.toHaveValue(north)
        await expect(evidence.locator('option:checked')).toContainText('Nexo Sur')
    })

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
