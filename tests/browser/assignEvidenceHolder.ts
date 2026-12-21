import { expect, type Page } from '@playwright/test'

export async function assignEvidenceHolder(page: Page, company: string) {
    await page.goto('/organizacion?tab=asignaciones')
    await page.getByRole('button', { name: 'Asignar titular', exact: true }).click()
    const form = page.getByRole('dialog', { name: 'Asignar titular', exact: true })
    for (const [name, label] of Object.entries({
        Empresa: company, Área: 'Área de pruebas', Cargo: 'OSI',
        Función: 'Función de pruebas', Persona: 'Titular de pruebas',
    })) {
        await form.getByRole('combobox', { name }).selectOption({ label })
    }
    await form.getByRole('button', { name: 'Guardar asignación' }).click()
    await expect(page.getByText('Titular de pruebas · ' + company, { exact: true })).toBeVisible()
}
