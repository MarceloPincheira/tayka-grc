import { expect, type Page } from '@playwright/test'

// Leer el identificador autorizado de la organización de ejemplo sin depender del orden de inserción.
export async function openCompanyView(page: Page, scope: 'Norte' | 'Sur', key = 'company') {
    const url = new URL(page.url())
    await page.goto('/comunicaciones')
    const company = page.getByRole('main').getByRole('combobox', { name: 'Empresa', exact: true })
    const option = company.locator('option').filter({ hasText: '[Ejemplo] Nexo ' + scope })
    const value = await option.getAttribute('value')
    expect(value).toMatch(/^\d+$/)
    url.searchParams.set(key, value!)
    await page.goto(url.toString())
}
