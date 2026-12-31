import type { Locator } from '@playwright/test'

export async function choose(dialog: Locator, field: string, ...names: string[]) {
    await dialog.getByRole('button', { name: field }).click()
    for (const name of names) {
        await dialog.getByRole('checkbox', { name, exact: true }).check()
    }
    await dialog.getByRole('heading').first().click()
}

export async function specific(dialog: Locator, ...names: string[]) {
    await dialog.getByRole('radio', { name: 'Cargos específicos' }).check()
    await choose(dialog, 'Cargos a los que se informa', ...names)
}
