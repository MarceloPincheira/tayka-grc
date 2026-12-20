import { expect, test } from '@playwright/test'

test.beforeEach(async ({ page }) => {
    await page.goto('/diseno#patrones')
    await expect(page.getByRole('heading', { name: 'Revisión trimestral de accesos' })).toBeVisible()
})

test('la revisión por versión conserva las aprobaciones y no envía decisiones al servidor', async ({ page }) => {
    const writes: string[] = []
    page.on('request', request => {
        if (!['GET', 'HEAD', 'OPTIONS'].includes(request.method())) writes.push(request.url())
    })
    const progress = page.getByRole('progressbar', { name: 'Evidencias aprobadas' })
    const detail = page.getByRole('dialog')
    const matrix = page.getByRole('button', { name: 'Ver detalle de Matriz de permisos' })
    const report = page.getByRole('button', { name: 'Ver detalle de Acta de revisión de accesos' })
    const reason = detail.getByRole('textbox', { name: 'Justificación de la decisión' })

    await expect(progress).toHaveAttribute('aria-valuenow', '80')
    await matrix.focus()
    await page.keyboard.press('Enter')
    await expect(detail).toHaveAccessibleName('Matriz de permisos')
    await page.keyboard.press('Escape')
    await expect(matrix).toBeFocused()

    await matrix.click()
    await reason.fill('   ')
    await detail.getByRole('button', { name: 'Observar' }).click()
    await expect(detail.getByRole('alert')).toBeVisible()
    await expect(reason).toBeFocused()
    await reason.fill('Falta identificar al responsable de la cuenta de respaldo.')
    await page.keyboard.press('Tab')
    await expect(detail.getByRole('button', { name: 'Observar' })).toBeFocused()
    await page.keyboard.press('Enter')
    await expect(matrix).toBeFocused()
    await expect(page.getByRole('listitem').filter({ has: matrix }).getByText('Observada', { exact: true })).toBeVisible()
    await expect(progress).toHaveAttribute('aria-valuenow', '80')

    await report.click()
    await reason.fill('La firma corresponde a la jefatura de Operaciones.')
    await detail.getByRole('button', { name: 'Aprobar' }).click()
    await expect(progress).toHaveAttribute('aria-valuenow', '90')
    await expect(page.getByText('Pendiente', { exact: true })).toBeVisible()
    await matrix.click()
    await expect(detail).toContainText('Falta identificar al responsable')
    await expect(reason).toHaveCount(0)
    await detail.getByRole('button', { name: 'Cerrar detalle' }).click()

    await page.getByRole('button', { name: 'Restablecer ejemplo' }).click()
    await expect(progress).toHaveAttribute('aria-valuenow', '80')
    await expect(page.getByRole('region', { name: 'Revisión trimestral de accesos' }).getByText('En revisión', { exact: true })).toHaveCount(2)
    expect(writes).toEqual([])
})

test('verificar el control exige las dos correcciones y conserva la implementación', async ({ page }) => {
    const request = page.getByRole('region', { name: 'Revisión trimestral de accesos' })
    const detail = page.getByRole('dialog')
    const implementation = request.getByRole('definition').first()
    await expect(implementation).toHaveText('100 %')
    for (const name of ['Matriz de permisos', 'Acta de revisión de accesos']) {
        await expect(request.getByText('Pendiente', { exact: true })).toBeVisible()
        await request.getByRole('button', { name: 'Ver detalle de ' + name }).click()
        await expect(detail).toHaveAccessibleName(name)
        await detail.getByRole('textbox').fill('La nueva versión subsana la observación.')
        await detail.getByRole('button', { name: 'Aprobar' }).click()
        await expect(implementation).toHaveText('100 %')
    }
    await expect(request.getByText('Verificada', { exact: true })).toBeVisible()
    await expect(request.getByRole('progressbar')).toHaveAttribute('aria-valuenow', '100')
    await page.reload()
    await expect(request.getByRole('progressbar')).toHaveAttribute('aria-valuenow', '80')
    await expect(request.getByText('Pendiente', { exact: true })).toBeVisible()
})
