import { openDestination } from './navigation'
import { expect, test, type Locator, type Page } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

async function openControls(page: Page, empty: ('scopes' | 'matrix' | 'companies' | 'positions' | 'staffed')[]) {
    // Aísla solo la primera visita de los registros de otros workers. Los guardados y sus respuestas son reales.
    await page.route('**/controles', async route => {
        const response = await route.fetch()
        const json = await response.json()
        for (const key of empty) json.props[key] = []
        await route.fulfill({ response, json })
    }, { times: 1 })
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    const menu = page.getByRole('button', { name: 'Abrir menú' })
    if (await menu.isVisible()) await menu.click()
    await openDestination(page, 'Cumplimiento', 'Controles')
    await expect(page).toHaveURL('/controles')
}

async function saveScope(page: Page, service: string, from: string) {
    const dialog = page.getByRole('dialog', { name: 'Crear alcance del SGSI' })
    const field = (name: string) => dialog.locator('[name="' + name + '"]')
    await field('company_id').selectOption({ label: 'Lectura Norte' })
    await field('service').fill(service)
    await field('period_from').fill(from)
    await field('period_until').fill('2099-06-30')
    await field('processes').fill('Atención de solicitudes')
    await field('stakeholders').fill('Equipo de atención')
    await field('needs').fill('Continuidad del servicio')
    await dialog.getByRole('button', { name: 'Guardar alcance' }).click()
}

async function createScope(page: Page, service: string) {
    await page.goto('/controles')
    await page.getByRole('button', { name: 'Marcos y alcances' }).click()
    await page.getByRole('button', { name: 'Crear alcance' }).click()
    await saveScope(page, service, '2021-01-01')
    await expect(page.getByRole('dialog')).toBeHidden()
}

async function fillDecision(dialog: Locator, position: string) {
    const field = (name: string) => dialog.locator('[name="' + name + '"]')
    await field('edition_id').selectOption({ label: 'A.5.1 · Política de prueba · NCh-ISO/IEC 27001:2023' })
    await expect(field('owner_position_id')).not.toContainText('Oficial de pruebas')
    await field('owner_position_id').selectOption({ label: position })
    await expect(dialog).toContainText('Sin titular vigente en esta empresa')
    await field('review_on').fill('2099-06-25')
    await field('justification').fill('Proteger las solicitudes del portal')
}

test('crea el primer alcance desde Aplicabilidad y lo selecciona antes de confirmar la decisión', async ({ page }) => {
    test.setTimeout(90_000)
    const code = randomUUID().slice(0, 8)
    const service = 'Portal ' + code
    const otherService = 'Consultas ' + code
    const posts: string[] = []
    await loginOfficer(page)
    await openControls(page, ['scopes', 'matrix'])
    page.on('request', request => {
        if (request.method() === 'POST') posts.push(new URL(request.url()).pathname)
    })
    const button = (name: string) => page.getByRole('button', { name, exact: true })
    await button('Aplicabilidad').click()
    await button('Registrar aplicabilidad').click()
    const scope = page.getByRole('dialog', { name: 'Crear alcance del SGSI' })
    await expect(scope).toContainText('Para registrar la aplicabilidad, crea el primer alcance del SGSI')
    await expect(scope.locator('select[name=scope_id]')).toHaveCount(0)

    // Otro alcance con fecha posterior aparecerá antes en el selector cuando se actualicen los datos.
    const other = await page.context().newPage()
    await createScope(other, otherService)
    await other.close()

    await saveScope(page, service, '2020-01-01')
    const decision = page.getByRole('dialog', { name: 'Registrar aplicabilidad' })
    const selected = decision.locator('select[name=scope_id]')
    await expect(selected.locator('option:checked')).toHaveText('Lectura Norte · ' + service + ' · 2020-01-01 al 2099-06-30')
    await expect(selected).toContainText(otherService)
    await fillDecision(decision, 'OSI')
    expect(posts).toEqual(['/controles/alcances'])
    await decision.getByRole('button', { name: 'Guardar decisión' }).click()
    await expect(decision).toBeHidden()
    expect(posts).toEqual(['/controles/alcances', '/controles/decisiones'])
    await button('Aplicabilidad').click()
    const row = page.getByRole('row').filter({ hasText: 'A.5.1' })
    await row.getByRole('button', { name: /Ver detalle de A.5.1/ }).click()
    const overview = page.getByRole('dialog')
    await overview.getByText('Detalle por empresa y servicio').click()
    await overview.getByRole('button', { name: new RegExp(service) }).click()
    await page.getByRole('dialog').getByRole('tab', { name: 'Vínculos' }).click()
    await expect(page.getByRole('dialog')).toContainText('Proteger las solicitudes del portal')
})

test('crea el primer cargo desde Aplicabilidad y espera la confirmación para guardar la decisión', async ({ page }) => {
    test.setTimeout(90_000)
    const code = randomUUID().slice(0, 8)
    const service = 'Solicitudes ' + code
    const position = 'Dirección de tecnología ' + code
    await loginOfficer(page)
    await createScope(page, service)
    await page.goto('/')
    await openControls(page, ['positions', 'staffed'])
    const posts: string[] = []
    page.on('request', request => {
        if (request.method() === 'POST') posts.push(new URL(request.url()).pathname)
    })
    await page.getByRole('button', { name: 'Aplicabilidad', exact: true }).click()
    await page.getByRole('button', { name: 'Registrar aplicabilidad', exact: true }).click()
    const catalog = page.getByRole('dialog', { name: 'Cargo responsable' })
    await expect(catalog).toContainText('registra el primer cargo responsable')
    await expect(catalog.locator('select[name=owner_position_id]')).toHaveCount(0)
    await catalog.getByLabel('Nombre del cargo').fill(position)
    await catalog.getByRole('button', { name: 'Guardar cargo' }).click()

    const decision = page.getByRole('dialog', { name: 'Registrar aplicabilidad' })
    await decision.locator('select[name=scope_id]').selectOption({ label: 'Lectura Norte · ' + service + ' · 2021-01-01 al 2099-06-30' })
    await fillDecision(decision, position)
    expect(posts).toEqual(['/organizacion/catalogos'])
    await decision.getByRole('button', { name: 'Guardar decisión' }).click()
    await expect(decision).toBeHidden()
    expect(posts).toEqual(['/organizacion/catalogos', '/controles/decisiones'])
    await page.getByRole('row').filter({ hasText: 'A.5.1' }).getByRole('button', { name: /Ver detalle de A.5.1/ }).click()
    const overview = page.getByRole('dialog')
    await overview.getByText('Detalle por empresa y servicio').click()
    await overview.getByRole('button', { name: new RegExp(service) }).click()
    await expect(page.getByRole('dialog')).toContainText(position)
})

test('sin empresas, Crear alcance ofrece ir al registro de empresas', async ({ page }) => {
    await loginOfficer(page)
    await openControls(page, ['scopes', 'matrix', 'companies'])
    await page.getByRole('button', { name: 'Marcos y alcances' }).click()
    await page.getByRole('button', { name: 'Crear alcance' }).click()
    const dialog = page.getByRole('dialog', { name: 'Crear alcance del SGSI' })
    await expect(dialog.getByRole('link')).toHaveAttribute('href', '/organizacion?tab=empresas')
    await expect(dialog.locator('select[name=company_id]')).toHaveCount(0)
    await expect(dialog.getByRole('button', { name: 'Guardar alcance' })).toHaveCount(0)
    await dialog.getByRole('link').click()
    await expect(page).toHaveURL('/organizacion?tab=empresas')
    await page.getByRole('button', { name: 'Registrar empresa', exact: true }).click()
    await expect(page.getByLabel('Razón social')).toBeVisible()
})
