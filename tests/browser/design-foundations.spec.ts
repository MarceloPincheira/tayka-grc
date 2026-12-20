import { expect, test } from '@playwright/test'

test('compara un texto en la escala, restaura los ejemplos y alterna las cifras tabulares', async ({ page }) => {
    await page.goto('/diseno#tipografia')
    const scale = page.getByRole('region', { name: 'Escala tipográfica' })
    const input = scale.getByRole('textbox', { name: 'Texto de prueba' })
    const reset = scale.getByRole('button', { name: 'Restablecer' })
    const sample = 'Revisión de accesos'
    await expect(reset).toBeDisabled()
    await input.fill(sample)
    const previews = scale.getByText(sample, { exact: true })
    await expect(previews).toHaveCount(7)
    await expect(previews.first()).toHaveCSS('font-size', '32px')
    await expect(previews.first()).toHaveCSS('font-family', /Manrope/)
    await expect(previews.last()).toHaveCSS('font-family', /Inter/)
    await input.fill('A'.repeat(100))
    await expect(scale.getByText('A'.repeat(100), { exact: true })).toHaveCount(7)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    await reset.click()
    await expect(input).toHaveValue('')
    await expect(scale.getByText('Matriz de riesgos')).toBeVisible()

    const cell = page.getByRole('cell', { name: '111' })
    await expect(cell).toHaveCSS('font-variant-numeric', 'tabular-nums')
    await page.getByRole('checkbox', { name: 'Alinear los dígitos' }).press('Space')
    await expect(cell).toHaveCSS('font-variant-numeric', 'proportional-nums')
})

test('aplica la separación elegida por teclado y muestra las medidas de paneles y diálogos', async ({ page }) => {
    await page.goto('/diseno#espaciado')
    const example = page.getByRole('list', { name: 'Ejemplo de separación' })
    await expect(example).toHaveCSS('row-gap', '16px')
    await page.getByRole('radio', { name: '16 px' }).press('ArrowRight')
    await expect(page.getByRole('radio', { name: '20 px' })).toBeChecked()
    await expect(example).toHaveCSS('row-gap', '20px')
    await page.getByRole('radio', { name: '64 px' }).check()
    await expect(example).toHaveCSS('row-gap', '64px')
    await expect(page.getByText('14 px', { exact: true })).toHaveCSS('border-radius', '14px')
    const dialog = page.getByRole('listitem').filter({ hasText: 'shadow-xl' })
    await expect(dialog).toContainText('20 / 25 / −5 px')
    await expect(dialog.locator('[aria-hidden="true"]')).toHaveCSS('box-shadow', /20px 25px -5px/)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
})

test('filtra iconos por función o nombre, ajusta el tamaño y copia el nombre de Vue', async ({ page }) => {
    await page.addInitScript(() => {
        let clipboard = ''
        Object.defineProperty(navigator, 'clipboard', {
            value: {
                writeText: async (text: string) => { clipboard = text },
                readText: async () => clipboard,
            },
        })
    })
    await page.goto('/diseno#iconos')
    const search = page.getByRole('searchbox', { name: 'Buscar iconos' })
    const icons = page.getByRole('list', { name: 'Iconos de Lucide' })
    await expect(icons.getByRole('button')).toHaveCount(30)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    await search.fill('  AUDITORIA ')
    await expect(icons.getByRole('button')).toHaveCount(1)
    const audit = icons.getByRole('button', { name: 'Copiar ClipboardCheck' })
    await expect(audit).toContainText('Auditoría')
    await page.getByRole('radio', { name: '20 px' }).press('ArrowRight')
    await expect(audit.locator('svg[width="24"]')).toHaveCount(1)
    await audit.press('Enter')
    await expect(audit).toContainText('Copiado')
    expect(await page.evaluate(() => navigator.clipboard.readText())).toBe('ClipboardCheck')
    await search.fill('shieldcheck')
    await expect(icons.getByRole('button', { name: 'Copiar ShieldCheck' })).toBeVisible()
    await search.fill('sin resultados')
    await expect(page.getByText('Sin coincidencias')).toBeVisible()
    await page.getByRole('button', { name: 'Limpiar búsqueda' }).click()
    await expect(search).toBeFocused()
    await expect(icons.getByRole('button')).toHaveCount(30)
})

test('conserva el nombre del icono y avisa si el navegador impide la copia', async ({ page }) => {
    await page.addInitScript(() => {
        Object.defineProperty(navigator, 'clipboard', {
            value: { writeText: async () => { throw new DOMException('Acceso denegado', 'NotAllowedError') } },
        })
    })
    await page.goto('/diseno#iconos')
    const icon = page.getByRole('button', { name: 'Copiar ShieldCheck' })
    await icon.click()
    await expect(icon).toContainText('Error al copiar')
    await expect(page.getByRole('alert')).toContainText('No se pudo copiar ShieldCheck')
    await expect(icon.getByText('ShieldCheck')).toBeVisible()
})
