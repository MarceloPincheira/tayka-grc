import { test, expect, type Page } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

async function finishTransitions(page: Page) {
    await page.locator('main').evaluate(async element => {
        const transitions = element.getAnimations({ subtree: true }).filter(item => item instanceof CSSTransition)
        await Promise.allSettled(transitions.map(item => item.finished))
    })
}

test('Mi trabajo permite consultar semana y mes y volver a la agenda en móvil', async ({ page }) => {
    await loginOfficer(page)
    await page.getByRole('main').getByRole('link', { name: 'Mi trabajo', exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Mi trabajo', exact: true })).toBeVisible()
    await page.getByRole('button', { name: 'Semana', exact: true }).click()
    await expect(page.locator('time[aria-current="date"]')).toHaveCount(1)
    await page.getByRole('button', { name: 'Semana siguiente' }).click()
    await expect(page.locator('time[aria-current="date"]')).toHaveCount(0)
    await page.getByRole('button', { name: 'Hoy', exact: true }).click()
    await page.getByRole('button', { name: 'Mes', exact: true }).click()
    await expect(page.locator('time[aria-current="date"]')).toHaveCount(1)
    await finishTransitions(page)
    await reviewPage(page)
    await page.setViewportSize({ width: 360, height: 780 })
    await page.emulateMedia({ colorScheme: 'dark' })
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark')
    await finishTransitions(page)
    await reviewPage(page)
    await page.getByRole('button', { name: 'Agenda', exact: true }).click()
    await expect(page.getByRole('link', { name: 'Ver bandeja' })).toBeVisible()
})
