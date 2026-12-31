import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test('adjunta un PDF mixto, encuentra su segunda página y revalida la evidencia privada', async ({ page }, info) => {
    test.skip(!process.env.TAYKA_TEST_OCR, 'Requiere el archivo sintético del entorno de pruebas de OCR')
    test.setTimeout(65000)
    const source = JSON.parse(readFileSync('storage/framework/testing/browser-identities/ocr-' + info.project.name + '.json', 'utf8'))
    await loginOfficer(page)
    await page.goto('/evidencias?request_id=' + source.id)
    const dialog = page.getByRole('dialog')
    await expect(dialog).toContainText('Comprobación de copias ' + source.zone)
    await dialog.locator('input[type=file]').setInputFiles({
        name: 'copias.pdf', mimeType: 'application/pdf', buffer: Buffer.from(source.pdf, 'base64'),
    })
    await dialog.locator('[name=valid_until]').fill(source.until)
    await dialog.getByRole('button', { name: 'Presentar evidencia' }).click()
    await expect(dialog.getByText('Consultar texto de la evidencia').first()).toBeVisible({ timeout: 20000 })
    await page.goto('/perfil')
    const q = 'respaldo diario ' + source.zone
    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC' })
    await search.fill(q)
    const hit = page.getByRole('navigation', { name: 'Secciones sugeridas' }).getByRole('link').filter({ hasText: 'PR-OCR-' + source.zone })
    await expect(hit).toContainText('Página 2')
    await expect(hit).toContainText('OCR')
    await search.press('Enter')
    const result = page.getByRole('article').filter({ hasText: 'PR-OCR-' + source.zone }).getByRole('link')
    await expect(result).toContainText('Página 2')
    await page.getByRole('button', { name: 'Consultas de evidencias' }).click()
    await page.getByRole('button', { name: 'Guardar consulta actual' }).click()
    await page.getByRole('region', { name: q, exact: true }).getByRole('button', { name: 'Revalidar' }).click()
    await expect(page.getByText(/Sin cambios \([1-9]/).first()).toBeVisible()
    await result.click()
    await expect(page.getByText('Página 2 de 2')).toBeVisible()
    await expect(page.getByRole('link', { name: 'Abrir original' })).toHaveAttribute('href', /original#page=2$/)
    await expect(page.getByText(q.toUpperCase(), { exact: true })).toBeVisible()
    await reviewPage(page)
    await page.getByRole('button', { name: 'Marcar lectura como revisada' }).click()
    await expect(page.getByText('Lectura revisada', { exact: true })).toBeVisible()
    await page.getByRole('link', { name: 'Anterior' }).click()
    await expect(page.getByText('Registro digital de pruebas')).toBeVisible()
    await page.getByRole('button', { name: 'Reprocesar' }).click()
    await expect(page.getByRole('button', { name: 'Marcar lectura como revisada' })).toBeVisible({ timeout: 20000 })
    await page.goto('/buscar?q=' + encodeURIComponent(q))
    await page.getByRole('button', { name: 'Consultas de evidencias' }).click()
    await page.getByRole('region', { name: q, exact: true }).getByRole('button', { name: 'Revalidar' }).click()
    await expect(page.getByText('Modificadas (1)').first()).toBeVisible()
})
