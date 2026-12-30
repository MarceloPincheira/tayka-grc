import { expect, test } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

test('revisa el alcance del grupo y protege la cobertura durante una ampliación', async ({ page }, info) => {
    test.setTimeout(90_000)
    const code = randomUUID().slice(0, 8)
    const group = 'Grupo de prueba ' + code
    const first = 'Sociedad norte ' + code
    const second = 'Sociedad sur ' + code
    const statement = 'Operación y soporte de la plataforma de pagos.'
    const declaration = page.getByRole('region', { name: 'Declaración de alcance' })
    const certification = page.getByRole('region', { name: 'Certificación del grupo' })
    const declared = declaration.getByRole('list', { name: 'Sociedades declaradas' })
    const covered = certification.getByRole('list', { name: 'Sociedades cubiertas por el certificado' })
    const dialog = page.getByRole('dialog')
    const groupName = dialog.getByLabel('Nombre del grupo')
    const submit = dialog.getByRole('button', { name: 'Guardar declaración' })
    const request = certification.getByRole('button', { name: 'Registrar solicitud de certificación' })
    const company = (name: string) => dialog.getByRole('checkbox', { name: name + ' · CL', exact: true })

    async function registerCompany(name: string) {
        await page.goto('/organizacion?tab=empresas')
        await page.getByRole('button', { name: 'Registrar empresa', exact: true }).click()
        await page.getByLabel('Razón social').fill(name)
        await page.getByLabel('País').fill('CL')
        await page.getByRole('button', { name: 'Guardar empresa' }).click()
        await expect(page.getByText(name, { exact: true })).toBeVisible()
    }

    async function recordCertificate(reference: string) {
        await certification.getByRole('button', { name: 'Registrar certificado' }).click()
        await dialog.getByLabel('Referencia del certificado').fill(reference)
        await dialog.getByLabel('Organismo certificador').fill('Entidad certificadora de prueba')
        const date = dialog.getByLabel('Fecha de emisión')
        await date.fill((await date.getAttribute('max'))!)
        await dialog.getByLabel('Válido hasta').fill('2099-06-30')
        await dialog.getByRole('button', { name: 'Guardar certificado' }).click()
        await expect(dialog).toBeHidden()
        await expect(certification).toContainText(reference)
        await expect(certification).toContainText('Certificado vigente')
    }

    await loginOfficer(page)
    await registerCompany(first)
    await page.goto('/controles')
    await page.getByRole('button', { name: 'Alcance del grupo' }).click()
    await expect(page).toHaveURL('/controles?tab=grupo')
    await declaration.getByRole('button', { name: /^(Crear declaración|Nueva versión)$/ }).click()
    await expect(dialog).toBeVisible()
    if (await dialog.getByRole('heading', { name: 'Crear declaración de alcance' }).isVisible()) {
        await expect(company(first)).toBeChecked()
    }
    await groupName.fill(group)
    await dialog.getByLabel('Alcance del SGSI').fill(statement)
    if (info.project.name === 'móvil') {
        // Ambos proyectos comparten grupo. Comprobar cancelación en móvil y confirmar en escritorio.
        const posts: string[] = []
        page.on('request', request => {
            if (request.method() === 'POST') posts.push(new URL(request.url()).pathname)
        })
        await company(first).check()
        await expect(dialog).toBeVisible()
        expect(await dialog.evaluate(d => d.scrollWidth - d.clientWidth)).toBeLessThanOrEqual(1)
        expect(await dialog.locator('.ds-dialog-body').evaluate(body => body.scrollWidth - body.clientWidth)).toBeLessThanOrEqual(1)
        await dialog.getByRole('button', { name: 'Cerrar', exact: true }).click()
        await expect(dialog).toBeHidden()
        await expect(declaration).not.toContainText(group)
        expect(posts).toEqual([])
        return
    }
    await dialog.getByRole('button', { name: 'Quitar selección' }).click()
    await expect(submit).toBeDisabled()
    await company(first).check()
    await submit.click()
    await expect(declaration.getByRole('heading', { name: group, exact: true })).toBeVisible()
    await expect(declared.getByRole('listitem')).toHaveText([first + ' · CL'])
    await expect(certification).toContainText('El envío al organismo certificador se realiza fuera de la aplicación')
    await request.click()
    await expect(certification).toContainText('Solicitud registrada')
    await recordCertificate('Inicial-' + code)
    await expect(covered.getByRole('listitem')).toHaveText([first + ' · CL'])

    await registerCompany(second)
    await page.getByRole('button', { name: 'Configurar SGSI' }).click()
    const corporateName = await groupName.inputValue()
    await dialog.getByRole('button', { name: 'Cancelar' }).click()
    await expect(dialog).toBeHidden()
    const nextGroup = corporateName || group
    await page.goto('/controles?tab=grupo')
    await declaration.getByText('Ver sociedades sin incluir').click()
    await expect(declaration.getByText(second + ' · CL', { exact: true })).toBeVisible()
    await declaration.getByRole('button', { name: 'Nueva versión' }).click()
    await expect(groupName).toHaveValue(nextGroup)
    await expect(dialog.getByLabel('Alcance del SGSI')).toHaveValue(statement)
    await expect(company(first)).toBeChecked()
    await expect(company(second)).not.toBeChecked()
    await company(second).check()
    await submit.click()
    await expect(declared.getByRole('listitem')).toHaveText([first + ' · CL', second + ' · CL'])
    await expect(declaration.getByRole('heading', { name: nextGroup, exact: true })).toBeVisible()
    await expect(certification).toContainText(group)
    await expect(covered.getByRole('listitem')).toHaveText([first + ' · CL'])
    await request.click()
    await expect(certification).toContainText('Solicitud registrada')
    await expect(covered.getByRole('listitem')).toHaveText([first + ' · CL'])
    await recordCertificate('Ampliado-' + code)
    await expect(certification).toContainText(nextGroup)
    await expect(covered.getByRole('listitem')).toHaveText([first + ' · CL', second + ' · CL'])
    const history = page.getByRole('region', { name: 'Historial de alcance' })
    const previous = history.locator('details').filter({ hasText: 'Inicial-' + code })
    await expect(previous.locator('summary')).toContainText(group)
    await previous.locator('summary').click()
    await expect(previous.getByRole('listitem')).toHaveText([first + ' · CL'])

    const service = 'Pagos grupales ' + code
    await page.getByRole('button', { name: 'Marcos y alcances' }).click()
    await page.getByRole('button', { name: 'Crear alcance', exact: true }).click()
    await expect(dialog.locator('select[name=company_id] option:checked')).toContainText(nextGroup)
    await expect(dialog).toContainText(first + ', ' + second)
    const field = (name: string) => dialog.locator('[name="' + name + '"]')
    await field('service').fill(service)
    await field('period_until').fill('2099-06-30')
    await field('processes').fill('Pagos electrónicos')
    await field('stakeholders').fill('Clientes')
    await field('needs').fill('Acceso continuo')
    await dialog.getByRole('button', { name: 'Guardar alcance' }).click()
    await expect(dialog).toBeHidden()
    await page.getByRole('button', { name: 'Aplicabilidad', exact: true }).click()
    await page.getByRole('button', { name: 'Registrar aplicabilidad', exact: true }).click()
    const scope = field('scope_id').locator('option').filter({ hasText: service })
    await expect(scope).toHaveCount(1)
    await field('scope_id').selectOption({ value: (await scope.getAttribute('value'))! })
    await expect(dialog).toContainText(first + ', ' + second)
    await field('edition_id').selectOption({ label: 'A.5.1 · Política de prueba · NCh-ISO/IEC 27001:2023' })
    await field('owner_position_id').selectOption({ label: 'OSI' })
    await field('review_on').fill('2099-06-01')
    await field('justification').fill('Proteger las operaciones de todo el grupo')
    await dialog.getByRole('button', { name: 'Guardar decisión' }).click()
    await expect(dialog).toBeHidden()
    await page.getByRole('button', { name: /Ver detalle de A.5.1/ }).click()
    for (const name of [first, second]) await expect(dialog.getByRole('button', { name: new RegExp(name + '.*' + service) })).toBeVisible()
})
