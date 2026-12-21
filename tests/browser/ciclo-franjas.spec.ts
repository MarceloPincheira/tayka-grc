import { randomUUID } from 'node:crypto'
import { test, expect, type Dialog, type Page } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage, switchDialogToDark } from './reviewPage'

function actions(page: Page) {
    const button = (name: string) => page.getByRole('button', { name, exact: true })
    const dialog = page.getByRole('dialog')
    const cancel = async (discard: boolean, action = () => button('Cancelar').click()) => {
        const confirmation = page.waitForEvent('dialog').then(async prompt => {
            const message = prompt.message()
            if (discard) await prompt.accept()
            else await prompt.dismiss()
            expect(prompt.type()).toBe('confirm')
            expect(message).toMatch(/cancelar.*descartar/i)
        })
        await Promise.all([confirmation, action()])
        await expect(dialog).toHaveCount(discard ? 0 : 1)
    }
    const capture = async (name: string) => {
        if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: test.info().outputPath(name + '.png') })
    }
    const save = async (label: string, path: string) => {
        let resume!: () => void
        const pending = new Promise<void>(resolve => { resume = resolve })
        await page.route(path, async route => {
            await pending
            await route.continue()
        }, { times: 1 })
        const prompts: string[] = []
        const check = async (d: Dialog) => {
            prompts.push(d.message())
            await d.dismiss()
        }
        page.on('dialog', check)
        try {
            await button(label).click()
            await expect(button('Cancelar')).toBeDisabled()
            await page.keyboard.press('Escape')
            await expect(dialog).toBeVisible()
        } finally {
            resume()
        }
        await expect(dialog).toHaveCount(0)
        page.off('dialog', check)
        expect(prompts).toEqual([])
    }
    return { button, dialog, cancel, capture, save }
}

test.beforeEach(async ({ page }) => {
    test.setTimeout(90000)
    page.setDefaultTimeout(7000)
    await page.setViewportSize({ width: 1536, height: 960 })
    await loginOfficer(page)
    await page.goto('/evidencias?view=plantillas')
})

test('cancelar permite seguir editando o descartar sin enviar el formulario', async ({page}) => {
    const { button, dialog, cancel } = actions(page)
    const saves: string[] = []
    page.on('request', req => {
        if (req.method() === 'POST' && /evidencias\/(plantillas|documentos)/.test(req.url())) saves.push(req.url())
    })
    await button('Editar Procedimiento').click()
    const input = dialog.getByLabel('Nombre de la plantilla')
    await input.fill('Cambio local')
    await expect(button('Cancelar')).toBeVisible()
    await cancel(false)
    await expect(input).toHaveValue('Cambio local')
    await cancel(false, () => button('Cerrar').click())
    await cancel(true, () => page.keyboard.press('Escape'))
    await button('Editar Procedimiento').click()
    await expect(input).toHaveValue('Procedimiento')
    await cancel(true)
    await button('Usar Procedimiento').click()
    await dialog.locator('[name=title]').fill('Borrador sin guardar')
    await cancel(false)
    await expect(dialog.locator('[name=title]')).toHaveValue('Borrador sin guardar')
    await cancel(false, () => page.mouse.click(8, 8))
    await cancel(true)
    expect(saves).toEqual([])
})

test('personaliza las franjas en la hoja y conserva intacto el diseño de la plantilla', async ({page}) => {
    const { button, dialog, cancel, capture, save } = actions(page)
    const suffix = process.env.WORKSPACE_SNAPSHOTS ? '' : ' ' + randomUUID().slice(0, 6)
    const name = 'Procedimiento de acceso' + suffix
    const title = 'Acceso a instalaciones' + suffix
    await button('Duplicar Procedimiento').click()
    await dialog.getByLabel('Nombre de la plantilla').fill(name)
    await button('Editar encabezado').click()
    const header = dialog.getByLabel('Texto del encabezado')
    await header.fill('Seguridad de la información · {{documento.codigo}}')
    await button('Centrar encabezado').click()
    await dialog.getByLabel('Tamaño del encabezado (pt)').selectOption('12')
    await reviewPage(page)
    await capture('encabezado')
    await button('Terminar de editar el encabezado').click()
    await button('Editar pie de página').click()
    const footer = dialog.getByLabel('Texto del pie de página')
    await footer.fill('Copia interna · Página {{pagina.actual}} de ')
    await dialog.getByLabel('Insertar campo en el pie de página').selectOption('pagina.total')
    await expect(footer).toHaveValue('Copia interna · Página {{pagina.actual}} de {{pagina.total}}')
    await button('Alinear pie de página a la derecha').click()
    await button('Terminar de editar el pie de página').click()
    await save('Guardar plantilla', '/evidencias/plantillas')
    await button('Usar '+name).click()
    await dialog.locator('[name=title]').fill(title)
    await dialog.locator('[name=company_id]').selectOption({ label: 'Lectura Norte' })
    await dialog.locator('[name=valid_until]').fill('2099-12-31')
    await button('Editar encabezado').click()
    await expect(header).toHaveValue('Seguridad de la información · {{documento.codigo}}')
    await header.fill('Acceso restringido')
    await button('Terminar de editar el encabezado').click()
    const model = dialog.getByRole('combobox',{ name:'Plantilla', exact:true })
    const original = await model.inputValue()
    await model.selectOption('0')
    await expect(button('Editar encabezado')).toHaveCount(0)
    await expect(dialog.locator('[name=page_sections]')).toHaveCount(0)
    await model.selectOption(original)
    await expect(dialog.getByText('Acceso restringido',{exact:true})).toBeVisible()
    await button('Editar pie de página').click()
    await footer.fill('Solo para supervisión')
    await button('Cursiva del pie de página').click()
    await footer.evaluate(el => el.scrollIntoView({block:'center'}))
    await capture('pie')
    await save('Guardar borrador', '/evidencias/documentos')
    await page.getByLabel('Buscar documento').fill(title)
    await button('Ver versión 1 de '+title).click()
    await expect(dialog.getByText('Acceso restringido', {exact:true})).toHaveCSS('text-align','center')
    await expect(dialog.getByText('Solo para supervisión',{exact:true})).toHaveCSS('font-style','italic')
    await expect(button('Editar encabezado')).toHaveCount(0)
    await page.keyboard.press('Escape')
    const record = page.getByRole('listitem').filter({has:page.getByRole('heading',{name:title,exact:true})})
    await record.getByRole('button',{name:'Nueva versión',exact:true}).click()
    await button('Editar encabezado').click()
    await expect(header).toHaveValue('Acceso restringido')
    await button('Restaurar encabezado').click()
    await expect(header).toHaveValue('Seguridad de la información · {{documento.codigo}}')
    await header.fill('')
    await cancel(false)
    await expect(header).toHaveValue('')
    await header.fill('Acceso restringido')
    await page.setViewportSize({width:390,height:844})
    await switchDialogToDark(page, dialog)
    await header.evaluate(el => el.scrollIntoView({block:'center'}))
    await expect(button('Cancelar')).toBeInViewport()
    expect(await dialog.locator('.ds-dialog-body').evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1)
    await reviewPage(page)
    await capture('movil')
    await cancel(true)
    await button('Plantillas').click()
    await button('Ver plantilla '+name).click()
    await expect(dialog).toContainText('Seguridad de la información')
    await expect(dialog).toContainText('Copia interna')
    await expect(button('Cancelar')).toHaveCount(0)
})
