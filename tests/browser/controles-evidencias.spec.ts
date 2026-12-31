import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { openDestination } from './navigation'

test('elige un control con el teclado y permite excluir empresas y períodos sin repetirlo', async ({ page }) => {
    await loginOfficer(page)
    await page.route('**/evidencias', async route => {
        const response = await route.fetch()
        const json = await response.json()
        const base = { control_id: 15, control_label: 'A.7 · Revisión de accesos', company_id: 1,
            scope_label: 'Filial Uno · Nómina', period_from: '2026-01-01', period_until: '2099-12-31' }
        json.props.decisions = [
            { ...base, id: 31, scope_id: 1 },
            { ...base, id: 32, scope_id: 2, period_from: '2027-01-01' },
            { ...base, id: 33, scope_id: 3, company_id: 2, scope_label: 'Filial Dos · Archivo' },
        ].map(row => ({ ...row, label: row.scope_label + ' · A.7' }))
        await route.fulfill({ response, json })
    }, { times: 1 })
    await openDestination(page, 'Cumplimiento', 'Evidencias')
    await page.getByRole('button', { name: 'Solicitar evidencia', exact: true }).click()
    const dialog = page.getByRole('dialog', { name: 'Solicitar evidencia' })
    const control = dialog.getByRole('checkbox', { name: 'A.7 · Revisión de accesos', exact: true })
    const destinations = () => dialog.locator('input[name="decision_ids[]"]').evaluateAll(inputs => inputs.map(el => (el as HTMLInputElement).value))
    await control.press('Space')
    await expect.poll(destinations).toEqual(['31', '32', '33'])
    await dialog.getByRole('button', { name: /Elegir empresas de A.7/ }).press('Enter')
    const company = dialog.getByRole('checkbox', { name: 'Filial Uno', exact: true })
    await company.press('Space')
    await expect.poll(destinations).toEqual(['33'])
    await expect(control).toBeChecked({ indeterminate: true })
    await dialog.getByRole('checkbox', { name: /Nómina.*01\/01\/2027/ }).press('Space')
    await expect.poll(destinations).toEqual(['33', '32'])
    await expect(company).toBeChecked({ indeterminate: true })
    await expect(dialog.locator('input[name="period_from"]')).toHaveAttribute('min', '2027-01-01')
    await expect(dialog.getByText('A.7 · Revisión de accesos', { exact: true })).toHaveCount(1)
    expect(await dialog.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true)
})

test('un destino de control no disponible conserva el estado de controles sin abrir otra ficha', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/controles?tab=cobertura&decision_id=999999999')
    await expect(page.getByRole('dialog')).toHaveCount(0)
    const alert = page.getByRole('status').filter({ hasText: 'El control del enlace no está disponible' })
    await expect(alert).toBeVisible()
    await alert.getByRole('button', { name: 'Descartar aviso' }).click()
    await expect(page).not.toHaveURL(/decision_id=/)
    await expect(alert).toHaveCount(0)
    await expect(page.getByRole('button', { name: 'Estado de controles', exact: true })).toBeVisible()
})

test('cancelar el descarte conserva el borrador de una solicitud en Evidencias', async ({ page }) => {
    await loginOfficer(page)
    await page.route('**/evidencias', async route => {
        const response = await route.fetch()
        const json = await response.json()
        json.props.decisions = [{ id: 31, control_id: 15, label: 'Filial Norte · Nómina · A.7 · 2026-01-01 / 2099-12-31',
            control_label: 'A.7 · Control de ejemplo', scope_label: 'Filial Norte · Nómina', period_from: '2026-01-01', period_until: '2099-12-31' }]
        await route.fulfill({ response, json })
    }, { times: 1 })
    await openDestination(page, 'Cumplimiento', 'Evidencias')
    await page.getByRole('button', { name: 'Solicitar evidencia', exact: true }).click()
    const dialog = page.getByRole('dialog', { name: 'Solicitar evidencia' })
    await expect(dialog.getByRole('checkbox', { name: 'A.7 · Control de ejemplo', exact: true })).toBeVisible()
    const title = dialog.getByLabel('Evidencia solicitada')
    await title.fill('Respaldo del cierre')
    let prompt = ''
    page.once('dialog', async question => {
        prompt = question.message()
        await question.dismiss()
    })
    await title.press('Escape')
    await expect.poll(() => prompt).toContain('cambios sin guardar')
    await expect(title).toHaveValue('Respaldo del cierre')
    page.once('dialog', question => question.accept())
    await page.keyboard.press('Escape')
    await expect(dialog).toHaveCount(0)
})

test('muestra código y nombre en Programaciones y distingue los alcances repetidos de cada serie', async ({ page }) => {
    await loginOfficer(page)
    await page.route('**/evidencias', async route => {
        const response = await route.fetch()
        const json = await response.json()
        const row = (id: number, control_id: number, control_label: string, scope_label: string, period_from: string) => ({
            id, control_id, control_label, scope_label, period_from, period_until: '2099-12-31',
            label: scope_label + ' · ' + control_label.split(' · ')[0] + ' · ' + period_from + ' / 2099-12-31',
        })
        json.props.decisions = [
            row(31, 1, 'A.7 · Revisión de accesos', 'Filial Norte · Nómina', '2026-01-01'),
            row(32, 1, 'A.7 · Revisión de accesos', 'Filial Norte · Nómina', '2027-01-01'),
            row(33, 1, 'A.7 · Revisión de accesos', 'Filial Sur · Nómina', '2026-01-01'),
            row(34, 2, 'A.9 · Copias de seguridad', 'Filial Centro · Archivo', '2026-01-01'),
        ]
        const base = { owner: 'Oficial de pruebas', interval_days: 30, next_start: '2028-01-01', paused_reason: null }
        json.props.schedules = [
            { ...base, id: 1, title: 'Respaldo mensual', decision_ids: [31, 32, 33, 34, 99] },
            { ...base, id: 2, title: 'Revisión puntual', decision_ids: [31] },
        ]
        await route.fulfill({ response, json })
    }, { times: 1 })
    await openDestination(page, 'Cumplimiento', 'Evidencias')
    await page.getByRole('button', { name: 'Programaciones', exact: true }).click()
    const first = page.locator('details').filter({ hasText: 'Respaldo mensual' })
    await first.locator('summary').click()
    const controls = first.getByRole('listitem')
    await expect(controls).toHaveText([
        'A.7 · Revisión de accesos Filial Norte · Nómina · 01/01/2026 al 31/12/2099',
        'A.7 · Revisión de accesos Filial Norte · Nómina · 01/01/2027 al 31/12/2099',
        'A.7 · Revisión de accesos Filial Sur · Nómina',
        'A.9 · Copias de seguridad',
        'Alcance no disponible',
    ], { useInnerText: true })
    const second = page.locator('details').filter({ hasText: 'Revisión puntual' })
    await second.locator('summary').click()
    await expect(second.getByRole('listitem')).toHaveText('A.7 · Revisión de accesos')
    await page.getByLabel('Buscar programación').fill('Copias de seguridad')
    await expect(first.locator('summary')).toBeVisible()
    await expect(second).toHaveCount(0)
    await page.getByLabel('Buscar programación').fill('Alcance no disponible')
    await expect(first.locator('summary')).toBeVisible()
    await expect(second).toHaveCount(0)
})
