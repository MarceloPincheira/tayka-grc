import { expect, test, type Locator, type Page } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer, loginReader } from './auth'

const desktop = { width: 1440, height: 900 }

function documents(page: Page, title: string) {
    const dialog = page.getByRole('dialog')
    const button = (name: string) => page.getByRole('button', { name, exact: true })
    const field = (name: string) => dialog.locator('[name="' + name + '"]')
    const markdown = dialog.locator('[name=markdown]')
    const visual = dialog.getByRole('textbox', { name: 'Contenido del documento', exact: true })
    const version = (number: number) => 'Ver versión ' + number + ' de ' + title

    async function create(kind: 'policy' | 'procedure' | 'annex') {
        await button('Crear documento').click()
        await field('title').fill(title)
        await field('company_id').selectOption({ label: 'Lectura Norte' })
        await field('kind').selectOption(kind)
        await expect(visual).toBeVisible()
        await expect(dialog.locator('textarea[name=markdown]')).toHaveCount(0)
    }

    async function save(number: number, note: string) {
        await field('source_note').fill(note)
        await field('valid_until').fill('2099-12-31')
        await button('Guardar borrador').click()
        await expect(dialog).toBeHidden()
        await page.getByLabel('Buscar documento').fill(title)
        await button(version(number)).click()
        await expect(dialog).toContainText(note)
    }

    async function publish() {
        await button('Enviar a revisión').click()
        await dialog.locator('select[name=action]').selectOption('approve')
        await button('Registrar decisión').click()
        await button('Publicar versión').click()
        await expect(dialog).toContainText('Vigente · Política')
    }

    return { dialog, button, markdown, visual, field, version, create, save, publish }
}

async function snapshot(page: Page, name: string) {
    const dialog = page.getByRole('dialog')
    await expect(dialog.getByRole('button', { name: 'Cerrar', exact: true })).toBeInViewport()
    const body = dialog.locator('.ds-dialog-body')
    expect(await body.evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1)
    if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: test.info().outputPath(name + '.png') })
}

async function checkPolicy(dialog: Locator, period: 'trimestral' | 'mensual') {
    await expect(dialog.getByRole('heading', { name: 'Revisión ' + period, exact: true })).toBeVisible()
    await expect(dialog.locator('strong').filter({ hasText: 'responsable del área' })).toBeVisible()
    await expect(dialog.getByRole('listitem').filter({ hasText: 'Registrar las excepciones.' })).toBeVisible()
}

test.beforeEach(async ({ page }) => {
    test.setTimeout(90_000)
    page.setDefaultTimeout(10000)
    await loginOfficer(page)
    await page.goto('/evidencias?view=documentos')
})

test('lee una versión desde la lista y vuelve al borrador sin descargar', async ({ page }) => {
    await page.setViewportSize(desktop)
    const title = 'Procedimiento ' + randomUUID().slice(0, 8)
    const { dialog, button, visual, create, save } = documents(page, title)
    const downloads: string[] = []
    page.on('download', file => downloads.push(file.suggestedFilename()))
    await create('procedure')
    await visual.fill('Revisar los permisos antes de autorizar el acceso.')
    await save(1, 'Primera propuesta')
    await page.keyboard.press('Escape')
    const read = button('Leer versión 1 de ' + title)
    await expect(read).toBeVisible()
    await page.route('**/evidencias/versiones/*/vista', route => route.abort(), { times: 1 })
    await read.click()
    await expect(dialog.getByRole('alert')).toBeVisible()
    await button('Reintentar').click()
    await expect(dialog).toHaveAccessibleName(title + ' · v1')
    await expect(dialog).toContainText('Revisar los permisos')
    await expect(dialog.getByRole('link', { name: 'Descargar Markdown' })).toBeVisible()
    await snapshot(page, 'lector')
    await page.keyboard.press('Escape')
    await expect(read).toBeFocused()
    await expect(page.getByLabel('Buscar documento')).toHaveValue(title)
    await button('Nueva versión').click()
    await expect(visual).toContainText('Revisar los permisos')
    await visual.fill('Cambio que aún no he guardado.')
    const original = button('Consultar original · v1')
    await original.click()
    await expect(page.getByRole('dialog', { name: title + ' · v1', exact: true })).toContainText('Revisar los permisos')
    await page.keyboard.press('Escape')
    await expect(original).toBeFocused()
    await expect(visual).toContainText('Cambio que aún no he guardado.')
    expect(downloads).toEqual([])
})

test('conserva la política anterior y solicita otra confirmación al publicar la nueva versión Markdown', async ({ page, browser }) => {
    await page.setViewportSize(desktop)
    const title = 'Política de acceso ' + randomUUID().slice(0, 8)
    const { dialog, button, visual, version, create, save, publish } = documents(page, title)
    const note = 'Redacción inicial para revisión interna.'

    await create('policy')
    await dialog.getByText('Conceder acceso de lectura individual').click()
    await dialog.getByRole('checkbox', { name: 'Revisión por activo', exact: true }).check()
    await visual.click()
    await button('Encabezado').click()
    await expect(visual).toBeFocused()
    await page.keyboard.insertText('Revisión trimestral')
    await page.keyboard.press('Enter')
    await page.keyboard.insertText('El ')
    await button('Negrita').click()
    await page.keyboard.insertText('responsable del área')
    await button('Negrita').click()
    await page.keyboard.insertText(' revisará los permisos del equipo.')
    await page.keyboard.press('Enter')
    await button('Lista').click()
    await page.keyboard.insertText('Verificar las cuentas activas.')
    await page.keyboard.press('Enter')
    await page.keyboard.insertText('Registrar las excepciones.')
    await checkPolicy(dialog, 'trimestral')
    await save(1, note)
    await checkPolicy(dialog, 'trimestral')
    await publish()
    await page.keyboard.press('Escape')
    await button('Nueva versión').click()
    await checkPolicy(visual, 'trimestral')
    await visual.getByRole('heading', { name: 'Revisión trimestral' }).click()
    await page.keyboard.press('End')
    await page.keyboard.press('Control+Shift+ArrowLeft')
    await page.keyboard.insertText('mensual')
    await button('Ver cambios').click()
    await expect(dialog.getByRole('button', {name:'Ocultar cambios'})).toBeVisible()
    await button('Ocultar cambios').click()
    await checkPolicy(visual, 'mensual')
    await snapshot(page, 'editor-markdown')
    await save(2, 'Se acorta el intervalo entre revisiones.')
    await checkPolicy(dialog, 'mensual')
    await page.keyboard.press('Escape')
    await button('Leer versión 1 de ' + title).click()
    await checkPolicy(dialog, 'trimestral')
    await page.keyboard.press('Escape')
    await button(version(2)).click()
    await checkPolicy(dialog, 'mensual')

    const reader = await browser.newPage({ viewport: desktop })
    try {
        await loginReader(reader)
        await reader.goto('/evidencias?view=lecturas')
        const reading = reader.getByRole('article').filter({ hasText: title })
        const viewer = reader.getByRole('dialog')
        const open = reading.getByRole('button', { name: 'Leer documento' })
        const confirm = reading.getByRole('button', { name: 'Confirmar mi lectura' })
        await expect(reader.getByRole('button', { name: 'Documentos', exact: true })).toHaveCount(0)
        await expect(reading).toContainText('v1')
        await open.click()
        await checkPolicy(viewer, 'trimestral')
        await expect(viewer).not.toContainText('Revisión mensual')
        await reader.keyboard.press('Escape')
        await confirm.click()
        await expect(reading).toContainText('Lectura del')

        await publish()
        await dialog.getByText('Historial y vínculos').click()
        await dialog.getByRole('button', { name: version(1), exact: true }).click()
        await checkPolicy(dialog, 'trimestral')
        await expect(dialog).toContainText(note)
        await expect(dialog.getByRole('heading', { name: 'Revisión mensual' })).toHaveCount(0)

        await reader.reload()
        await expect(reading).toContainText('v2')
        await expect(confirm).toBeVisible()
        await open.click()
        await checkPolicy(viewer, 'mensual')
        await expect(viewer).not.toContainText('Revisión trimestral')
        await snapshot(reader, 'lectura-markdown')
        for (const [name, suffix] of [['Word','docx'],['PDF','pdf']]) {
            const download = reader.waitForEvent('download', { timeout: 15000 })
            await viewer.getByRole('button', { name: 'Exportar '+name }).click()
            const copy = await download
            expect(copy.suggestedFilename()).toMatch(new RegExp('-v2[.]'+suffix+'$'))
            expect(await copy.failure()).toBeNull()
        }
    } finally {
        await reader.close()
    }
})

test('importa un procedimiento sin interpretar HTML ni solicitar imágenes remotas', async ({ page }) => {
    const title = 'Procedimiento de archivo ' + randomUUID().slice(0, 8)
    const { dialog, button, markdown, visual, create, save } = documents(page, title)
    const requests: string[] = []
    await page.route('https://imagenes.invalid/**', route => {
        requests.push(route.request().url())
        return route.abort()
    })
    const content = [
        '## Archivo de actas', '',
        '1. Registrar la fecha de cierre.', '',
        '<mark data-prueba="html">Ejemplo de formato</mark>', '',
        '![Diagrama](https://imagenes.invalid/diagrama.png)',
    ].join('\n')
    async function checkProcedure() {
        await expect(dialog.getByRole('heading', { name: 'Archivo de actas', exact: true })).toBeVisible()
        await expect(dialog.getByRole('listitem').filter({ hasText: 'Registrar la fecha de cierre.' })).toBeVisible()
        await expect(dialog.locator('mark, img')).toHaveCount(0)
        expect(requests).toEqual([])
    }

    await create('procedure')
    await visual.click()
    await page.keyboard.insertText('Texto en preparación')
    await dialog.locator('input[type=file][accept*=".md"]').setInputFiles({
        name: 'archivo.md', mimeType: 'text/markdown', buffer: Buffer.from(content),
    })
    await expect(button('Reemplazar contenido')).toBeVisible()
    await expect(markdown).toHaveValue('Texto en preparación')
    await button('Reemplazar contenido').click()
    await expect(markdown).toHaveValue(content)
    await checkProcedure()
    await save(1, 'Importación del procedimiento de archivo.')
    await checkProcedure()
})

test('inserta y amplía una tabla de un anexo, vuelve a editar y bloquea el borrador sustituido', async ({page}) => {
    const title = 'Anexo de revisión ' + randomUUID().slice(0, 8)
    const { dialog, visual, button, field, create, save, version } = documents(page, title)
    await create('annex')
    await field('organization_wide').selectOption('1')
    await button('Tabla').click()
    await dialog.getByRole('combobox', { name: 'Columnas', exact:true }).selectOption('2')
    await dialog.getByRole('combobox', { name: 'Filas de datos', exact:true }).selectOption('1')
    await button('Insertar tabla').click()
    const cells = visual.locator('th,td')
    await expect(cells).toHaveCount(4)
    for (const [i,text] of ['Revisión','Cargo','Accesos | archivo','Dirección'].entries()) {
        await cells.nth(i).click()
        await page.keyboard.insertText(text)
    }
    await button('Añadir fila').click()
    await expect(visual.getByRole('row')).toHaveCount(3)
    await cells.nth(4).click()
    await page.keyboard.insertText('Altas')
    await cells.nth(5).click()
    await page.keyboard.insertText('Operaciones')
    await save(1,'Primera revisión')
    await expect(dialog.locator('th,td')).toHaveText(['Revisión','Cargo','Accesos | archivo','Dirección','Altas','Operaciones'])
    await page.keyboard.press('Escape')
    await button('Nueva versión').click()
    await expect(visual.getByRole('row')).toHaveCount(3)
    await expect(cells.nth(2)).toHaveText('Accesos | archivo')
    await cells.nth(5).click()
    await page.keyboard.press('End')
    await page.keyboard.insertText(' y soporte')
    await save(2,'Cambio de alcance')
    await expect(dialog.locator('td').last()).toHaveText('Operaciones y soporte')
    await dialog.getByText('Historial y vínculos').click()
    await dialog.getByRole('button', { name:version(1) }).click()
    await expect(dialog).toContainText('Sustituida')
    await expect(dialog.getByRole('button', { name: 'Enviar a revisión' })).toHaveCount(0)
    await expect(dialog.locator('td').last()).toHaveText('Operaciones')
})

test('mantiene un diagrama como código al editar otra sección y confirma antes de perder cambios', async ({page}) => {
    const title = 'Revisión de solicitudes ' + randomUUID().slice(0, 8)
    const { visual, dialog, button, create, markdown } = documents(page, title)
    await create('procedure')
    const fence = String.fromCharCode(96).repeat(3)
    const block = fence + 'mermaid\nflowchart LR\n  A --> B\n' + fence
    await button('Ver Markdown').click()
    await markdown.fill('Paso inicial\n\n' + block)
    await button('Edición visual').click()
    await expect(visual.locator('pre code')).toContainText('A --> B')
    await visual.getByText('Paso inicial').click()
    await page.keyboard.press('End')
    await page.keyboard.insertText(' revisado')
    await expect(markdown).toHaveValue(/Paso inicial revisado/)
    expect(await markdown.inputValue()).toContain(block)
    page.once('dialog', confirm => confirm.dismiss())
    await button('Cerrar').click()
    await expect(dialog).toBeVisible()
    await expect(visual).toContainText('Paso inicial revisado')
})

test('pega celdas y conserva sus columnas en la vista de lectura', async ({page}) => {
    const title = 'Responsabilidades ' + randomUUID().slice(0, 8)
    const {visual, dialog, create, save, button} = documents(page, title)
    await create('procedure')
    await visual.click()
    await visual.evaluate(el => {
        const clipboardData = new DataTransfer()
        clipboardData.setData('text/plain', 'Área\tCargo\nOperaciones\tDirección\nSoporte\tJefatura')
        el.dispatchEvent(new ClipboardEvent('paste', {bubbles:true, cancelable:true, clipboardData}))
    })
    await expect(visual.getByRole('row')).toHaveCount(3)
    await visual.locator('td').first().click()
    await button('Añadir columna').click()
    await expect(visual.locator('th')).toHaveCount(3)
    await button('Deshacer').click()
    await expect(visual.locator('th')).toHaveCount(2)
    await button('Rehacer').click()
    await expect(visual.locator('th')).toHaveCount(3)
    await button('Deshacer').click()
    await save(1,'Matriz de funciones')
    await expect(dialog.locator('th,td')).toHaveText(['Área','Cargo','Operaciones','Dirección','Soporte','Jefatura'])
})

test('mantiene el guardado disponible al editar y seleccionar lectores en escritorio', async ({page}) => {
    const {create, visual, button, dialog, field} = documents(page, 'Publicación ' + randomUUID().slice(0,8))
    await create('policy')
    await visual.click()
    await page.keyboard.insertText('Distribución del documento')
    const submit = button('Guardar borrador')
    await expect(submit).toBeInViewport({ratio:1})
    await field('valid_until').fill('2099-12-01')
    await field('reading_days').fill('21')
    await dialog.getByText('Conceder acceso de lectura individual').click()
    const recipient = dialog.getByRole('checkbox', {name:'Revisión por activo', exact:true})
    await recipient.check()
    await dialog.getByLabel('Buscar lectores').fill('Revisión por activo')
    await expect(recipient).toBeChecked()
    await expect(field('valid_until')).toHaveValue('2099-12-01')
    await expect(field('reading_days')).toHaveValue('21')
    await expect(submit).toBeInViewport({ratio:1})
    await page.setViewportSize(desktop)
    await visual.focus()
    await expect(submit).toBeInViewport({ratio:1})
})

test('distingue Biblioteca de Evidencias y conserva los extremos del menú a 1280 × 720', async ({page}) => {
    await page.setViewportSize({ width: 1280, height: 720 })
    const navigation = page.getByRole('navigation', { name: 'Secciones', exact: true })
    const active = navigation.locator('a[aria-current="page"]')
    await expect(active).toHaveText('Biblioteca')
    await navigation.getByRole('link', {name:'Evidencias'}).click()
    await expect(active).toHaveText('Evidencias')
    await navigation.getByRole('link', { name: 'Biblioteca' }).click()
    await expect(page.getByRole('heading', { name: 'Documentos vigentes' })).toBeVisible()
    await expect(page.getByRole('button', { name: 'Mis lecturas' })).toHaveAttribute('aria-current', 'page')
    await expect(active).toHaveText('Biblioteca')
    await expect(navigation.getByRole('link').first()).toBeInViewport({ ratio: 1 })
    await expect(navigation.getByRole('link').last()).toBeInViewport({ ratio: 1 })
})
