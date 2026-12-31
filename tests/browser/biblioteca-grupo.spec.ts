import { expect, test, type Page } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'
import { openDestination } from './navigation'
import { reviewPage } from './reviewPage'

const group = 'Grupo del Faro'
const published = 'Grupo de la Bahía'
const title = 'Política de trazabilidad'

async function openGroupLibrary(page: Page) {
    await loginOfficer(page)
    // Solo proyecta datos en este navegador. Las demás pruebas conservan el modo por empresa.
    await page.route('**/evidencias/versiones/998001/huellas', route => route.fulfill({
        json: { id: 998001, number: 1, mime: 'application/pdf', sha256: 'b'.repeat(64), history: [], issues: [] },
    }))
    await page.route('**/evidencias?view=lecturas', async route => {
        const response = await route.fetch()
        const json = await response.json()
        json.props.auth.sgsiGroup = group
        const version = {
            id: 998001, document_id: 998, number: 1, title, kind: 'policy', status: 'published',
            current: true, company_id: 7, sgsi_group_name: published, mime: 'application/pdf',
            created_at: '2026-01-01', valid_from: '2026-01-01', valid_until: null,
            can_manage: true, can_update: true, previewable: false, organization_wide: false,
        }
        Object.assign(json.props, {
            versions: [version], readings: [version], documentUses: {}, pending: {}, history: {}, readers: {},
            companies: [{ id: 7, name: 'Taller Azul' }, { id: 8, name: 'Taller Verde' }],
        })
        await route.fulfill({ response, json })
    }, { times: 1 })
    await openDestination(page, 'Cumplimiento', 'Biblioteca')
}

test('el alta de grupo identifica al SGSI sin pedir empresa ni ampliar el acceso', async ({ page }) => {
    await openGroupLibrary(page)
    await page.getByRole('button', { name: 'Documentos', exact: true }).click()
    await page.getByRole('button', { name: 'Crear documento', exact: true }).click()
    const form = page.getByRole('dialog', { name: 'Crear documento' })
    await expect(form).toContainText(group)
    await expect(form.locator('[name=company_id]')).toHaveCount(0)
    await expect(form.getByLabel('Acceso al publicar')).toHaveValue('0')
    expect(await form.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true)
})

test('la versión conserva el nombre publicado y la siguiente mantiene la empresa de origen', async ({ page }) => {
    await openGroupLibrary(page)
    const reading = page.getByRole('article').filter({ hasText: title })
    await expect(reading).toContainText(published)
    await page.getByRole('button', { name: 'Documentos', exact: true }).click()
    await page.getByLabel('Buscar documento').fill(published)
    const file = page.getByRole('listitem').filter({ hasText: title })
    await expect(file).toContainText(published)
    await expect(file).not.toContainText('Taller Azul')
    await file.getByRole('button', { name: 'Ver versión 1 de ' + title }).click()
    const dialog = page.getByRole('dialog')
    await expect(dialog.getByText(published, { exact: true })).toBeVisible()
    await page.keyboard.press('Escape')
    await file.getByRole('button', { name: 'Nueva versión' }).click()
    await expect(dialog).toContainText(group)
    await expect(dialog.locator('select[name=company_id]')).toHaveCount(0)
    await expect(dialog.locator('input[name=company_id]')).toHaveValue('7')
})

// Cambia el modo de toda la instalación. Ejecutar en una base aislada con un solo worker.
if (process.env.SGSI_GROUP_TEST === '1') {
    test('configura el SGSI en Empresas y conserva la identidad de cada versión en Biblioteca y Revisión', async ({ page }, info) => {
        test.setTimeout(75000)
        const name = 'Protocolo de archivo ' + randomUUID().slice(0, 6)
        const dialog = page.getByRole('dialog')
        const item = page.getByRole('listitem').filter({ hasText: name })
        const company = dialog.locator('[name=company_id]')
        const search = page.getByLabel('Buscar documento')
        let originalCompany = ''
        const configure = async (identity?: string) => {
            await page.goto('/organizacion?tab=empresas')
            await page.getByRole('button', { name: 'Configurar SGSI' }).click()
            if (identity) {
                await dialog.getByRole('checkbox', { name: 'Usar un grupo empresarial' }).check()
                await dialog.getByLabel('Nombre del grupo').fill(identity)
                await dialog.getByRole('radio', { name: 'Una empresa custodia los documentos del grupo' }).check()
                const registrar = dialog.getByRole('combobox', { name: '¿Qué empresa administrará los nuevos documentos del grupo?', exact: true })
                await registrar.selectOption({ label: originalCompany ? 'Lectura Sur' : 'Lectura Norte' })
                originalCompany ||= await registrar.inputValue()
            } else {
                await dialog.getByRole('radio', { name: 'Elegir la empresa en cada documento' }).check()
            }
            await dialog.getByRole('button', { name: 'Guardar configuración' }).click()
            await expect(dialog).toBeHidden()
            await page.goto('/evidencias?view=documentos')
        }

        await loginOfficer(page)
        for (const [i, identity] of [published, group].entries()) {
            await configure(identity)
            if (i === 0) {
                await page.getByRole('button', { name: 'Crear documento' }).click()
                await expect(company).toHaveCount(0)
                await dialog.locator('[name=title]').fill(name)
                await dialog.locator('[name=kind]').selectOption('procedure')
                await dialog.getByRole('combobox', { name: 'Plantilla', exact: true }).selectOption({ index: 1 })
            } else {
                await search.fill(name)
                await expect(item).toContainText(published)
                await item.getByRole('button', { name: 'Nueva versión' }).click()
                await expect(company).toHaveAttribute('type', 'hidden')
                await expect(company).toHaveValue(originalCompany)
            }
            await expect(dialog).toContainText(identity)
            await dialog.getByRole('button', { name: 'Editar encabezado', exact: true }).click()
            const header = dialog.getByLabel('Texto del encabezado')
            if (i === 0) await header.fill('Manual interno')
            else await expect(header).toHaveValue('Manual interno')
            await dialog.getByRole('button', { name: 'Terminar de editar el encabezado' }).click()
            if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath('borrador-' + (i + 1) + '.png') })
            await dialog.getByRole('textbox', { name: 'Contenido del documento', exact: true }).fill('Conservación de registros ' + (i + 1))
            await reviewPage(page)
            await dialog.getByRole('button', { name: 'Guardar borrador' }).click()
            await expect(dialog).toBeHidden()
            await search.fill(name)
            await expect(item).toContainText(identity)
        }
        await configure()
        await page.getByRole('button', { name: 'Crear documento' }).click()
        await expect(dialog.locator('select[name=company_id]')).toBeVisible()
        await page.keyboard.press('Escape')
        await search.fill(name)
        await item.getByRole('button', { name: /Historial/ }).click()
        const rows = dialog.getByRole('list', { name: 'Versiones del documento' }).getByRole('listitem')
        await expect(rows).toHaveCount(2)
        await expect(rows.first()).toContainText(group)
        await expect(rows.last()).toContainText(published)
        await expect(dialog).toContainText('Conservación de registros 2')
        await expect(dialog).not.toContainText('Lectura Norte')
        const paper = dialog.locator('.template-paper')
        await expect(paper).toContainText('Manual interno')
        await expect(paper).toContainText(group)
        expect((await paper.innerText()).split(group)).toHaveLength(2)
        await paper.getByText(group).first().scrollIntoViewIfNeeded()
        if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath('grupo-historial.png') })
        await rows.last().getByRole('button', { name: 'Ver versión 1 de ' + name }).click()
        await expect(dialog).toContainText('Conservación de registros 1')
        await expect(dialog.getByText(published, { exact: true })).toBeVisible()
        const version = new URL(page.url()).searchParams.get('version_id')
        await page.goto('/revision-documental?version_id=' + version)
        await expect(page).toHaveURL(url => url.pathname === '/evidencias'
            && url.searchParams.get('view') === 'documentos' && url.searchParams.get('version_id') === version
            && url.searchParams.get('panel') === 'aprobaciones')
        await expect(dialog.getByRole('heading', { name: name + ' · v1' })).toBeVisible()
        await expect(dialog.getByText(published, { exact: true })).toBeVisible()
        const rule = dialog.getByRole('form', { name: 'Regla de aprobación' })
        await expect(rule).toContainText('Lectura Norte')
        await expect(rule).toContainText('Procedimiento')
        await expect(rule).not.toContainText('Lectura Sur')
        await expect(rule.getByRole('button', { name: 'Guardar regla' })).toBeVisible()
        expect(await rule.evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true)
    })
}
