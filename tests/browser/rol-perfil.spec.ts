import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('Mi perfil muestra el rol propio en todas las pestañas sin incluirlo en la edición', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/perfil?user_id=999999&role=tecnico')
    const main = page.getByRole('main')
    const roles = main.getByRole('list', { name: 'Rol en la plataforma', exact: true })
    await expect(roles.getByRole('listitem')).toHaveText(['Oficial de seguridad'], { timeout: 2000 })
    await expect(roles.locator('input, button, select, textarea')).toHaveCount(0)
    for (const name of ['Seguridad', 'Conexiones', 'Datos y foto']) {
        await main.getByRole('navigation').getByRole('button', { name }).click()
        await expect(roles).toBeVisible()
    }
    await main.getByLabel('Nombre visible').fill('Nombre de prueba')
    await expect(roles).toHaveText('Oficial de seguridad')
    await main.getByRole('button', { name: 'Descartar cambios' }).click()
})

for (const multiple of [true, false]) {
    test(multiple ? 'los roles se leen completos con texto ampliado' : 'la cuenta sin rol no hereda nombres de otros accesos', async ({ page }, info) => {
        if (info.project.name === 'móvil') await page.setViewportSize({ width: 320, height: 680 })
        await page.addInitScript(() => localStorage.setItem('tayka-grc.accessibility.v1', JSON.stringify({ text: true, contrast: true })))
        await loginOfficer(page)
        // Variantes de presentación con datos sintéticos, sin cambiar los roles de la cuenta.
        await page.route('**/perfil', async route => {
            const response = await route.fetch()
            const json = await response.json()
            json.props.auth.roles = multiple ? ['tecnico', 'comite'] : []
            await route.fulfill({ response, json })
        }, { times: 1 })
        const menu = page.getByRole('button', { name: 'Abrir menú' })
        if (await menu.isVisible()) await menu.click()
        await page.getByRole('link', { name: /Mi perfil/ }).click()
        const header = page.locator('main header').first()
        if (multiple) {
            const roles = header.getByRole('list', { name: 'Roles en la plataforma' })
            await expect(roles.getByRole('listitem')).toHaveText(['Administración técnica', 'Integrante del comité'], { timeout: 2000 })
            expect(await roles.getByRole('listitem').evaluateAll(items => items.every(el => el.scrollWidth <= el.clientWidth + 1))).toBe(true)
        } else {
            await expect(header.getByText('Sin rol asignado')).toBeVisible({ timeout: 2000 })
        }
        expect(await header.evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true)
    })
}
