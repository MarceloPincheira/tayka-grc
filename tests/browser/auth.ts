import { expect, test, type Page } from '@playwright/test'
import { readFileSync, renameSync, unlinkSync } from 'node:fs'
import { createHmac, randomUUID } from 'node:crypto'
import { join } from 'node:path'

/** Simula la aplicación del teléfono con el perfil TOTP de Fortify. */
export function currentOtp(base32: string) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'
    const bits = Array.from(base32, letter => alphabet.indexOf(letter).toString(2).padStart(5, '0')).join('')
    const key = Buffer.from((bits.match(/.{8}/g) ?? []).map(byte => parseInt(byte, 2)))
    const time = Buffer.alloc(8)
    time.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)))
    const hmac = createHmac('sha1', key).update(time).digest()
    const number = hmac.readUInt32BE(hmac[19] & 15) & 0x7fffffff
    return (number % 1000000).toString().padStart(6, '0')
}

export type RbacProfile = 'P01' | 'P02' | 'P03' | 'P04' | 'P05' | 'P06' | 'tecnico' | 'custom'

/** Un archivo por código de recuperación. El cambio de nombre lo reserva entre procesos. */
function takeCredential(profile: 'officer' | 'reader' | 'member' | 'reviewer' | 'holder' | 'metadata' | Exclude<RbacProfile, 'P01'>): { email: string, password: string, recovery: string } {
    const root = join(process.cwd(), 'storage/framework/testing/browser-identities')
    const slots: (string | number)[] = profile === 'officer'
        ? JSON.parse(readFileSync(join(root, 'officers.json'), 'utf8'))
        : [profile === 'reviewer' ? 14 : profile === 'holder' ? 15 : profile]
    const worker = test.info().parallelIndex
    for (let attempt = 0; attempt < slots.length * 8; attempt++) {
        const slot = slots[(worker + Math.floor(attempt / 8)) % slots.length]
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

export const loginOfficer = (page: Page) => loginWithRecovery(page, takeCredential('officer'))
export const loginHolder = (page: Page) => loginWithRecovery(page, takeCredential('holder'))
export const loginReviewer = (page: Page) => loginWithRecovery(page, takeCredential('reviewer'))
export const loginReader = (page: Page) => loginWithRecovery(page, takeCredential('reader'))
export const loginMember = (page: Page) => loginWithRecovery(page, takeCredential('member'))
export const loginEventReader = (page: Page) => loginWithRecovery(page, takeCredential('metadata'))

export function loginRbac(page: Page, profile: RbacProfile) {
    if (profile === 'P01') return loginOfficer(page)
    return loginWithRecovery(page, takeCredential(profile), profile === 'P06' ? '/auditorias' : '/')
}

export async function loginWithRecovery(page: Page, credential: { email: string, password: string, recovery: string }, destination = '/') {
    await page.goto('/login')
    await page.getByLabel('Correo electrónico').fill(credential.email)
    await page.locator('input[type=password]').fill(credential.password)
    await page.getByRole('button', { name: 'Continuar' }).click()
    await page.getByRole('button', { name: 'Usar un código de recuperación' }).click()
    await page.getByLabel('Código de recuperación').fill(credential.recovery)
    await page.getByRole('button', { name: 'Verificar e ingresar' }).click()
    await expect(page).toHaveURL(destination, { timeout: 15_000 })
    await expect(page.getByRole('button', { name: 'Cerrar sesión', includeHidden: true })).toBeAttached()
}
