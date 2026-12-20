import { expect, test, type Page } from '@playwright/test'
import { readFileSync, renameSync, unlinkSync } from 'node:fs'
import { randomUUID } from 'node:crypto'
import { join } from 'node:path'

/** Un archivo por código de recuperación. El cambio de nombre lo reserva entre procesos. */
function takeCredential(): { email: string, password: string, recovery: string } {
    const root = join(process.cwd(), 'storage/framework/testing/browser-identities')
    // Si un solo worker ejecuta toda la suite puede agotar sus ocho códigos.
    const worker = test.info().parallelIndex
    for (let attempt = 0; attempt < 16 * 8; attempt++) {
        const slot = (worker + Math.floor(attempt / 8)) % 16
        const index = attempt % 8
        const reserved = join(root, randomUUID())
        try {
            renameSync(join(root, slot + '-' + index + '.json'), reserved)
        } catch (error) {
            if ((error as NodeJS.ErrnoException).code === 'ENOENT') continue
            throw error
        }
        const json = readFileSync(reserved, 'utf8')
        unlinkSync(reserved)
        return JSON.parse(json)
    }
    throw new Error('No hay códigos disponibles para este worker. Reinicia test-web para generar nuevas cuentas de prueba.')
}

export async function loginOfficer(page: Page) {
    const credential = takeCredential()
    await page.goto('/login')
    await page.getByLabel('Correo electrónico').fill(credential.email)
    await page.locator('input[type=password]').fill(credential.password)
    await page.getByRole('button', { name: 'Continuar' }).click()
    await page.getByRole('button', { name: 'Usar un código de recuperación' }).click()
    await page.getByLabel('Código de recuperación').fill(credential.recovery)
    await page.getByRole('button', { name: 'Verificar e ingresar' }).click()
    await expect(page).toHaveURL('/')
    await expect(page.getByRole('button', { name: 'Cerrar sesión' })).toBeAttached()
}
