import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test('el menú vincula cada grupo con su tarea y conserva la selección al recargar', async ({ page }) => {
    await loginOfficer(page)
    const nav = page.getByRole('navigation', { name: 'Secciones', exact: true })
    const main = page.getByRole('main')
    for (const [group, link, heading] of [
        ['Terceros','Contratos','Terceros'],
        ['Organización','Responsabilidades','Responsabilidades'],
        ['Gobierno','Indicadores','Indicadores y objetivos'],
        ['Cumplimiento','Biblioteca','Biblioteca documental'],
        ['Cumplimiento','Evidencias','Evidencias'],
        ['Activos y riesgos','Inventario','Inventario'],
    ]) {
        const toggle = nav.getByRole('button', { name:group, exact:true })
        await expect(toggle).toBeVisible()
        if (await toggle.getAttribute('aria-expanded') === 'false') await toggle.press('Enter')
        const item = nav.getByRole('link', { name:link, exact:true })
        await item.click()
        await expect(main.getByRole('heading', { name:heading, exact:true }).first()).toBeVisible()
        await page.reload()
        await expect(nav.locator('[aria-current=page]')).toHaveText(link)
        await expect(item).toBeInViewport()
        await expect(nav.getByRole('link',{name:'Excel'})).toBeInViewport({ratio:1})
        if (link === 'Biblioteca') await expect(main.getByRole('button',{name:'Seguimiento',exact:true})).toHaveCount(0)
        if (link === 'Evidencias') await expect(main.getByRole('button',{name:'Mis lecturas'})).toHaveCount(0)
        if (link === 'Inventario') await expect(main.getByRole('button',{name:'Proveedores'})).toHaveCount(0)
        if (link === 'Contratos') await expect(main.getByRole('button',{name:'Activos'})).toHaveCount(0)
        if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: test.info().outputPath(link+'.png') })
        // Comprueba el espacio disponible con un grupo abierto por vez.
        await toggle.click()
        await expect(toggle).toHaveAttribute('aria-expanded', 'false')
    }
    await page.setViewportSize({width:1440,height:900})
    await reviewPage(page)
})

test('separación de lecturas y solicitudes en enlaces directos', async ({ page }) => {
    await loginOfficer(page)
    await page.goto('/evidencias?view=documentos')
    await expect(page.getByRole('main').getByRole('button', { name:'Seguimiento',exact:true })).toHaveCount(0)
    await expect(page.locator('aside [aria-current=page]')).toHaveText('Biblioteca')
    await page.goto('/inventario?tab=contracts')
    await expect(page.locator('aside [aria-current=page]')).toHaveText('Contratos')
})

test('la ubicación de trabajo y la búsqueda orientan al usuario hacia su tarea', async ({ page }) => {
    await loginOfficer(page)
    for (const [url, area] of [
        ['/bandeja','Bandeja'],['/comunicaciones','Comunicaciones'],['/bitacora','Gobierno'],
        ['/intercambio','Excel'],['/terceros','Terceros'],['/perfil','Mi perfil'],
    ]) {
        await page.goto(url)
        await expect(page.getByLabel('Ubicación actual')).toContainText(area)
    }
    await page.goto('/buscar?q=cargos')
    await page.getByRole('main').getByRole('link', {name:/Áreas y cargos/}).click()
    await expect(page).toHaveURL(/tab=catalogos/)
    await page.goto('/buscar?q=contraseña')
    await page.getByRole('main').getByRole('link', { name: /Seguridad de la cuenta/ }).click()
    await expect(page.getByRole('heading', { name:'Contraseña', exact:true })).toBeVisible()
    await expect(page.getByRole('dialog')).toHaveCount(0)
})
