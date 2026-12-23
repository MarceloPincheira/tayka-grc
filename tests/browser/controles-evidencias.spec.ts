import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { openDestination } from './navigation'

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
        json.props.decisions = [{ id: 31, label: 'Control de ejemplo', period_from: '2026-01-01', period_until: '2099-12-31' }]
        await route.fulfill({ response, json })
    }, { times: 1 })
    await openDestination(page, 'Cumplimiento', 'Evidencias')
    await page.getByRole('button', { name: 'Solicitar evidencia', exact: true }).click()
    const dialog = page.getByRole('dialog', { name: 'Solicitar evidencia' })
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
