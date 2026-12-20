import { expect, type Page } from '@playwright/test'
import AxeBuilder from '@axe-core/playwright'

export async function reviewPage(page: Page, accessibility = true) {
    await page.evaluate(() => document.fonts.ready)
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)
    expect.soft(overflow, page.url()).toBeLessThanOrEqual(1)
    if (!accessibility) return
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze()
    const failures = results.violations.map(v => [v.id, ...v.nodes.map(n => n.target.join(' '))])
    expect.soft(failures, page.url()).toEqual([])
}
