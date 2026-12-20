import { test, expect } from '@playwright/test'
import { createHmac, randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

/** Simula la aplicación del teléfono con el perfil TOTP de Fortify. */
function currentOtp(base32: string) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'
    const bits = Array.from(base32, letter => alphabet.indexOf(letter).toString(2).padStart(5, '0')).join('')
    const key = Buffer.from((bits.match(/.{8}/g) ?? []).map(byte => parseInt(byte, 2)))
    const time = Buffer.alloc(8)
    time.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)))
    const hmac = createHmac('sha1', key).update(time).digest()
    const number = hmac.readUInt32BE(hmac[19] & 15) & 0x7fffffff
    return (number % 1000000).toString().padStart(6, '0')
}

test('rechaza credenciales incorrectas sin abrir el panel', async ({ page }) => {
    await page.goto('/')
    await expect(page).toHaveURL(/login/)
    await page.getByLabel('Correo electrónico').fill('inexistente@example.invalid')
    await page.locator('input[type=password]').fill('credencial inválida')
    await page.getByRole('button', { name: 'Continuar' }).click()
    await expect(page.getByRole('alert')).toBeVisible()
    await expect(page).toHaveURL(/login/)
    await expect(page.locator('input[type=password]')).toHaveValue('')
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
})

test('crea una cuenta, confirma TOTP y accede con un código de recuperación', async ({ page }) => {
    const person = 'Ana ' + randomUUID().slice(0, 8)
    const email = randomUUID() + '@tayka.invalid'
    const initialPassword = randomUUID()
    const personalPassword = randomUUID()
    await loginOfficer(page)
    await page.goto('/organizacion')
    const create = page.getByRole('button', { name: 'Crear ficha' })
    await expect(page.getByRole('heading', { name: 'Organización', exact: true })).toBeVisible()
    if (await create.isVisible()) await create.click()
    await page.getByLabel('Nombre completo').fill(person)
    await page.getByRole('button', { name: 'Guardar ficha' }).click()
    await page.getByLabel('Buscar por nombre').fill(person)
    await page.getByRole('button', { name: 'Crear cuenta' }).click()
    await page.getByLabel('Correo de acceso').fill(email)
    await page.locator('input[type=password]').fill(initialPassword)
    await page.getByRole('button', { name: 'Guardar cuenta' }).click()
    await expect(page.getByText('TOTP pendiente')).toBeVisible()
    async function relogin(password: string) {
        const menu = page.getByRole('button', { name: 'Abrir menú' })
        if (await menu.isVisible()) await menu.click()
        await page.getByRole('button', { name: 'Cerrar sesión' }).click()
        await page.getByLabel('Correo electrónico').fill(email)
        await page.locator('input[type=password]').fill(password)
        await page.getByRole('button', { name: 'Continuar' }).click()
    }
    await relogin(initialPassword)
    await page.getByRole('button', { name: 'Mostrar código QR' }).click()
    await expect(page.getByLabel('Nueva contraseña personal')).toBeFocused()
    await page.getByLabel('Nueva contraseña personal').fill(personalPassword)
    await page.getByLabel('Repetir contraseña').fill(personalPassword)
    await page.getByText('Introducir la clave manualmente').click()
    await page.getByLabel('Código de verificación').fill(currentOtp(await page.locator('code').innerText()))
    await page.getByRole('button', { name: 'Confirmar código' }).click()
    await expect(page.getByRole('listitem')).toHaveCount(8)
    const recovery = await page.getByRole('listitem').first().innerText()
    await page.getByRole('button', { name: 'Ya los guardé. Continuar' }).click()
    await expect(page).toHaveURL('/')
    await relogin(personalPassword)
    await page.getByRole('button', { name: 'Usar un código de recuperación' }).click()
    await expect(page.getByLabel('Código de recuperación')).toBeFocused()
    await page.getByLabel('Código de recuperación').fill(recovery)
    await page.getByRole('button', { name: 'Verificar e ingresar' }).click()
    await expect(page).toHaveURL('/')
})
