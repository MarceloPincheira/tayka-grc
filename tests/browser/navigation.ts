import { expect, type Page } from '@playwright/test'

export async function openDestination(page: Page, group: string, destination: string) {
    const nav = page.getByRole('navigation', { name: 'Secciones', exact: true })
    if (!await nav.isVisible()) await page.getByRole('button', { name: 'Abrir menú' }).click()
    const toggle = nav.getByRole('button', { name: group, exact: true })
    if (await toggle.getAttribute('aria-expanded') === 'false') await toggle.press('Enter')
    const link = nav.getByRole('link', { name: destination, exact: true })
    const path = await link.getAttribute('href')
    await link.press('Enter')
    await expect(page).toHaveURL(path!)
}
