import { test, expect } from '@playwright/test'
import { loginRbac, type RbacProfile } from './auth'

const sessions: [RbacProfile, string, string][] = [
    ['P01', '/accesos?seccion=perfiles', 'Responsable de controles'],
    ['P02', '/?view=indicadores', 'Indicadores'],
    ['P03', '/controles', 'Controles'],
    ['P04', '/riesgos', 'Matriz de riesgos'],
    ['P05', '/acciones', 'Plan de tratamiento'],
    ['P06', '/auditorias', 'Expediente de consulta de prueba'],
    ['custom', '/controles', 'Controles'],
    ['tecnico', '/organizacion', 'Personas y cuentas'],
]

for (const [profile, path, title] of sessions) {
    test('verifica acceso efectivo y límites del perfil ' + profile, async ({page}) => {
        const errors: string[] = []
        page.on('pageerror', error => errors.push(error.message))
        await loginRbac(page, profile)
        const response = await page.goto(path)
        expect(response?.status()).toEqual(200)
        await expect(page.locator('main')).toContainText(title, {ignoreCase:true})
        if (profile === 'P06') {
            await expect(page.getByRole('button', { name:/Registrar hallazgo|Programar auditoría/ })).toHaveCount(0)
        }
        if (profile === 'P02') {
            await expect(page.getByRole('button', { name:'Nuevo indicador' })).toHaveCount(0)
        }
        if (profile !== 'P01') {
            const denied = await page.request.get('/bitacora', { headers:{ Accept:'application/json' } })
            expect(denied.status()).toBe(403)
            await page.goto('/accesos')
            await expect(page.locator('main')).toContainText('Mis accesos')
            await expect(page.getByRole('button', {name:/Nuevo perfil|Solicitar acceso/})).toHaveCount(0)
        }
        expect(errors).toEqual([])
    })
}
