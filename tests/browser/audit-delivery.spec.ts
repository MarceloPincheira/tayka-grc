import { randomUUID } from 'node:crypto'
import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('repite una entrega confirmada con sus ocultaciones y exclusiones sin generar ni enviar otro paquete', async ({ page }) => {
    test.setTimeout(120_000)
    page.setDefaultTimeout(10_000)
    const id = randomUUID().slice(0, 8)
    const company = 'Servicios ' + id
    const recipient = 'Banco ' + id
    const title = 'Revisión anual ' + id
    const copy = 'Revisión siguiente ' + id
    const term = 'Interno-' + id
    const button = (name: string) => page.getByRole('button', { name, exact: true })
    const field = (name: string) => page.locator('main [name="' + name + '"]:visible')
    const deliveries = page.locator('#entregas')
    const errors: string[] = []
    page.on('pageerror', error => errors.push(error.message))

    await loginOfficer(page)
    const officer = await page.locator('#menu-principal').getByText(/^Oficial de pruebas \d+$/).textContent()
    await page.goto('/organizacion')
    await button('Empresas').click()
    await page.getByLabel('Razón social').fill(company)
    await page.getByLabel('País').fill('CL')
    await button('Guardar empresa').click()
    await expect(page.getByText(company, { exact: true })).toBeVisible()

    await page.goto('/terceros')
    await button('Crear cuestionario').click()
    await field('title').fill(title)
    await field('company_id').selectOption({ label: company })
    await field('recipient').fill(recipient)
    await field('scope').fill('Accesos de proveedores')
    await field('period_from').fill('2026-01-01')
    await field('period_until').fill('2026-12-31')
    await field('questions').fill('AC01 | ¿Quién revisa los permisos?\nAC02 | ¿Dónde se guarda el registro interno?')
    await button('Crear borrador').click()
    await expect(page.getByRole('heading', { name: title })).toBeVisible()
    const original = page.url()
    for (const [code, answer] of [['AC01', 'Equipo ' + term], ['AC02', 'Archivo reservado']]) {
        const question = page.getByRole('article').filter({ hasText: code })
        await question.getByLabel('Respuesta', { exact: true }).fill(answer)
        await question.getByRole('button', { name: 'Confirmar respuesta' }).click()
        await expect(question.getByText('Respondida', { exact: true })).toBeVisible()
    }
    await button('Confirmar revisión y bloquear respuestas').click()
    await deliveries.getByRole('textbox', { name: 'Nombre del perfil' }).fill('Extracto ' + id)
    await deliveries.getByRole('checkbox', { name: 'Pregunta', exact: true }).check()
    await deliveries.getByRole('checkbox', { name: 'Respuesta', exact: true }).check()
    await deliveries.getByRole('checkbox', { name: /AC02/ }).check()
    await field('redactions').fill(term)
    await button('Guardar perfil').click()
    await field('profile_id').selectOption({ index: 1 })
    await expect(deliveries.getByText('Requisitos excluidos · AC02')).toBeVisible()
    const sender = field('sender_id').locator('option').filter({ hasText: officer + ' · #' })
    await field('sender_id').selectOption({ label: (await sender.textContent())! })
    await button('Autorizar y generar ZIP').click()
    const pending = deliveries.getByText('Envío pendiente', { exact: true })
    await expect(pending).toBeVisible()
    await button('Preparar nueva versión').click()
    await expect(field('title')).toBeVisible()
    await expect(field('package_id')).toHaveCount(0)
    await button('Cancelar').click()

    const downloaded = page.waitForEvent('download')
    await deliveries.getByRole('link', { name: 'Descargar ZIP' }).click()
    const zip = await downloaded
    expect(await zip.failure()).toBeNull()
    const packageId = /^entrega-(\d+)\.zip$/.exec(zip.suggestedFilename())?.[1]
    expect(packageId).toBeTruthy()
    await page.reload()
    await expect(pending).toBeVisible()
    await deliveries.getByText('Confirmar entrega realizada').click()
    // La hora mínima es la descarga registrada por el servidor en UTC.
    const sentAt = field('sent_at')
    await expect(sentAt).toHaveAttribute('min', /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/)
    await sentAt.fill((await sentAt.getAttribute('min'))!.replace(/:00$/, ''))
    await field('confirmed').check()
    await button('Registrar envío').click()
    await expect(deliveries.getByText(/^Envío confirmado/)).toBeVisible()

    await button('Preparar nueva versión').click()
    const source = page.getByRole('combobox', { name: /Origen del borrador/ })
    await expect(source.locator('option:checked')).toHaveText('Cuestionario completo')
    await source.selectOption(packageId!)
    await expect(source.locator('option:checked')).toContainText('Última entrega #' + packageId)
    await expect(field('questions')).toHaveCount(0)
    const scope = page.getByRole('textbox', { name: 'Alcance', exact: true })
    await expect(scope).toHaveValue('Accesos de proveedores')
    await expect(scope).not.toBeEditable()
    await expect(field('recipient')).toHaveValue(recipient)
    await field('title').fill(copy)
    await field('period_from').fill('2027-01-01')
    await field('period_until').fill('2027-12-31')
    const posts: string[] = []
    page.on('request', request => {
        const path = new URL(request.url()).pathname
        if (request.method() === 'POST' && path.startsWith('/terceros')) posts.push(path)
    })
    await button('Crear borrador').click()
    await expect(page.getByRole('heading', { name: copy })).toBeVisible()
    await page.reload()
    await expect(page.getByRole('heading', { name: 'Respuestas confirmadas · 0 de 1' })).toBeVisible()
    await expect(page.getByText('Borrador', { exact: true })).toBeVisible()
    await expect(page.getByText('AC01', { exact: true })).toBeVisible()
    await expect(field('answer')).toHaveValue('Equipo [oculto]')
    await expect(page.locator('main')).not.toContainText(/AC02|Archivo reservado|Interno-/)
    await expect(deliveries).toHaveCount(0)
    await page.getByRole('link', { name: /Ver versión anterior/ }).click()
    await expect(page).toHaveURL(original)
    await expect(deliveries.getByRole('article')).toHaveCount(1)
    await expect(deliveries.getByText(/^Envío confirmado/)).toBeVisible()
    expect(posts).toEqual(['/terceros'])
    expect(errors).toEqual([])
})
