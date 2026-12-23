import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'
import { reviewPage } from './reviewPage'

test('consulta el control por secciones, protege el borrador y vuelve al filtro', async ({ page }, info) => {
    test.setTimeout(60_000)
    await loginOfficer(page)
    await page.goto('/controles?tab=aplicabilidad')
    // Proyección sintética para probar la ficha sin depender de altas concurrentes ni guardar cambios.
    await page.route('**/controles?**', async route => {
        const response = await route.fetch()
        const json = await response.json()
        const period = { period_from: '2026-01-01', period_until: '2099-12-31' }
        const assessment = {
            id: 51, created_at: '2026-02-01', implemented: true, measure: 'Revisar permisos',
            edition: '2022', owner: 'Responsable de seguridad', owner_position_id: 5,
            current_level: 0, projected_level: null, target_level: 2, justification: 'Faltan revisiones',
            version_id: 42, document_version_id: 66, document_previewable: false,
        }
        const control = { id: 10, code: 'FC-10', name: 'Revisión de permisos' }
        const cell = {
            ...period, ...assessment, ...control, control_id: control.id, company_id: 6, company: 'Sur de prueba',
            service: 'Portal', country: 'CL', framework: 'annex', guidance: 'Limitar el acceso',
            applicable: true, justification: 'Acceso a registros', verified: true, review_on: '2099-04-05',
            editable: true, requestable: true, topics: [], history: [assessment],
            evidence_summary: { approved: 1, required: 3 }, risks: [{ id: 70, name: 'Acceso sin autorización' }],
            open_requests: [
                { id: 61, title: 'Lista de titulares', status: 'review', due_on: '2099-06-01' },
                { id: 62, title: 'Registro de bajas', status: 'observed', due_on: '2099-06-02' },
            ],
            documents: [{ ...period, id: 42, title: 'Revisión mensual', number: 3, available_today: true }],
        }
        const readonly = {
            ...cell, id: 11, service: 'Archivo', editable: false, requestable: false, owner: null,
            owner_position_id: null, implemented: false, verified: false, measure: null, history: [], documents: [],
            evidence_summary: { approved: 0, required: 1 }, risks: [],
            open_requests: [{ id: 63, title: 'Inventario del archivo', status: 'open', due_on: '2099-06-01' }],
        }
        const items = [cell, readonly].flatMap(entry => entry.open_requests.map(request => ({
            ...request, ...period, schedule_id: request.id, decision_id: entry.id,
            company_id: entry.company_id, company: entry.company, service: entry.service, code: entry.code,
            owner_position_id: entry.owner_position_id, owner: entry.owner,
            original_due_on: request.due_on, late: false, can_assign: false,
            can_submit: false, can_follow: false, can_review: false, versions: [], events: [],
            control_url: null, control_name: entry.name, is_mine: false,
        })))
        Object.assign(json.props, {
            evidenceWork: { items, decisions: [{ id: cell.id, label: cell.name, ...period }], staffed: {}, positions: [] },
            policies: [{ id: 66, number: 2, title: 'Política de archivo' }],
            manage: false, can_committee: false, can_risk: false, measureOptions: [],
            measures: [{
                id: 7, name: 'Custodia de expedientes', owner: assessment.owner, owner_position_id: null,
                procedure: 'Comprobar la recepción', steps: ['Verificar el registro de ingreso'],
                editable: false, interval_days: 10, first_due_on: '2026-02-02',
                applications: [{ decision_id: readonly.id, linked_on: null, next_due_on: '2026-02-02', runs: [] }],
            }],
            matrix: [{ ...control, cells: [cell, readonly] }], obligations: [], staffed: {}, positions: [{ id: 5, name: assessment.owner }],
        })
        await route.fulfill({ response, json })
    }, { times: 2 })
    const filters = page.getByRole('button', { name: 'Filtros', exact: true })
    await filters.click()
    await page.getByRole('button', { name: 'Filtrar', exact: true }).click()
    const origin = page.getByRole('button', { name: /Ver detalle de FC-10/ })
    await expect(origin).toBeVisible()
    const search = page.getByLabel('Buscar por código o nombre')
    await search.fill('FC-10')
    await origin.press('Enter')
    const dialog = page.getByRole('dialog', { name: /FC-10/ })
    await dialog.getByRole('button', { name: /Portal/ }).click()
    const tab = (name: string) => dialog.getByRole('tab', { name })
    const assess = dialog.getByRole('button', { name: 'Reevaluar madurez' })
    const summary = dialog.getByRole('region', { name: 'Madurez del control' })
    await expect(tab('Resumen')).toHaveAttribute('aria-selected', 'true')
    await expect(dialog.locator('form')).toHaveCount(0)
    const requests = dialog.getByRole('region', { name: 'Solicitudes abiertas' })
    await expect(requests.getByRole('button', { name: /Lista de titulares/ })).toBeVisible()
    await expect(requests.getByRole('button', { name: /Registro de bajas/ })).toBeVisible()
    await expect(requests).toContainText('En revisión')
    await expect(requests).toContainText('Observada')
    await expect(requests).not.toContainText('Inventario del archivo')
    await expect(requests.getByRole('button', { name: 'Solicitar otra evidencia' })).toBeVisible()
    for (const text of ['Aplica', 'Implementado', 'Respaldo verificado', 'Responsable de seguridad', '05/04/2099']) {
        await expect(dialog.getByText(text, { exact: true })).toBeVisible()
    }
    if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath('ficha.png') })
    await tab('Resumen').press('ArrowRight')
    await expect(tab('Implementación')).toBeFocused()
    await expect(summary.locator('dd')).toHaveText(['0 de 5', '2 de 5', '2'])
    await expect(summary).toContainText('Faltan revisiones')
    await expect(summary).not.toContainText('Proyectado')
    await expect(summary).toContainText('01/02/2026')
    if (info.project.name === 'escritorio') {
        for (const [width, height] of [[1280, 720], [1440, 900]]) {
            await page.setViewportSize({ width, height })
            const box = (await dialog.boundingBox())!
            expect(box.x).toBeGreaterThan(0)
            expect(box.x + box.width).toBeCloseTo(width, 0)
            await expect(assess).toBeInViewport({ ratio: 1 })
            await expect(summary).toBeInViewport({ ratio: 1 })
        }
    }
    await reviewPage(page)
    await tab('Implementación').press('ArrowRight')
    await expect(tab('Evidencias')).toBeFocused()
    await expect(dialog.getByRole('link', { name: /Revisión mensual/ })).toHaveAttribute('href', '/evidencias/versiones/42')
    await tab('Documentos').click()
    await expect(dialog.getByRole('link', { name: 'Política de archivo · v2' })).toHaveAttribute('href', '/evidencias/versiones/66')
    await tab('Riesgos').click()
    await expect(dialog.getByRole('link', { name: 'Acceso sin autorización' })).toHaveAttribute('href', '/riesgos?id=70')
    await tab('Historial').click()
    await expect(dialog.getByRole('tabpanel')).toContainText('Faltan revisiones')
    await expect(dialog.getByRole('tabpanel')).toContainText('Revisar permisos')
    await tab('Resumen').click()
    await dialog.getByText('Justificación de aplicabilidad', { exact: true }).click()
    await expect(dialog.getByRole('tabpanel')).toContainText('Acceso a registros')
    await expect(dialog.getByText('Limitar el acceso')).not.toBeVisible()
    await tab('Resumen').click()
    await assess.click()
    await expect(tab('Resumen')).toBeHidden()
    await expect(dialog).toContainText('matriz de Madurez')
    await expect(dialog.locator('[name=measure]')).toHaveCount(0)
    await expect(dialog).toContainText('Sin medidas vinculadas')
    await expect(dialog).not.toContainText('Custodia de expedientes')
    await expect(dialog.getByRole('button', { name: 'Guardar evaluación' })).toBeInViewport({ ratio: 1 })
    if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath('formulario.png') })
    const field = dialog.getByLabel('Nivel actual')
    await expect(field.getByRole('option')).toHaveText([
        'Selecciona un nivel', '0 · Incompleto', '1 · Ejecutado', '2 · Gestionado',
        '3 · Establecido', '4 · Predecible', '5 · Innovador',
    ])
    await field.selectOption('1')
    await expect(dialog).toContainText('Se realizan las actividades y se consigue el resultado previsto.')
    page.once('dialog', question => question.dismiss())
    await page.keyboard.press('Escape')
    await expect(field).toHaveValue('1')
    let warning = ''
    page.once('dialog', async question => {
        warning = question.message()
        await question.accept()
    })
    await dialog.getByRole('button', { name: 'Cancelar' }).click()
    expect(warning).toContain('cambios sin guardar')
    await expect(assess).toBeFocused()
    await assess.click()
    await expect(field).toHaveValue('0')
    await page.keyboard.press('Escape')
    await expect(dialog.getByRole('button', { name: /Portal/ })).toBeFocused()
    await dialog.getByRole('button', { name: /Archivo/ }).click()
    await tab('Implementación').click()
    await expect(summary).toContainText('Sin evaluar')
    await expect(summary.locator('dd')).toHaveCount(0)
    await expect(dialog).toContainText('Custodia de expedientes')
    await expect(dialog.getByRole('button', { name: /Nueva evaluación|Reevaluar madurez|Asignar cargo|Agregar medida|Vincular medida|Editar medida|Registrar prueba/ })).toHaveCount(0)
    await tab('Evidencias').click()
    await expect(requests.getByRole('button', { name: /Inventario del archivo/ })).toBeVisible()
    await expect(requests).toContainText('Pendiente')
    await expect(requests).not.toContainText('Lista de titulares')
    await expect(dialog.getByRole('button', { name: /Solicitar.*evidencia/ })).toHaveCount(0)
    await tab('Riesgos').click()
    await expect(dialog.getByRole('link')).toHaveCount(0)
    await tab('Documentos').click()
    await expect(dialog.getByRole('link')).toHaveCount(0)
    await page.keyboard.press('Escape')
    await dialog.getByRole('button', { name: 'Cerrar' }).click()
    await expect(origin).toBeFocused()
    await expect(search).toHaveValue('FC-10')

    // Durante una consulta lenta el resultado anterior no debe abrir un borrador de otro corte.
    const response = Promise.withResolvers<void>()
    await page.route('**/controles?**', async route => {
        await response.promise
        await route.fallback()
    }, { times: 1 })
    await filters.click()
    await page.getByLabel('Fecha de consulta').fill('2026-02-01')
    await page.getByRole('button', { name: 'Filtrar', exact: true }).click()
    const progress = page.getByRole('status').filter({ hasText: 'Consultando' })
    try {
        await expect(progress).toBeVisible()
        await expect.soft(origin).toBeDisabled()
        await expect(search).toBeEditable()
    } finally {
        response.resolve()
    }
    await expect(progress).toBeHidden()
    await origin.click()
    await dialog.getByRole('button', { name: /Portal/ }).click()
    await expect(dialog).toContainText('Consulta al 01/02/2026')
    await tab('Implementación').click()
    await expect(dialog.getByRole('button', { name: /Agregar medida|Vincular medida|Registrar prueba/ })).toHaveCount(0)
    await assess.click()
    await field.selectOption('2')
    warning = ''
    page.once('dialog', async question => {
        warning = question.message()
        await question.dismiss()
    })
    await dialog.getByRole('link', { name: 'Gestionar asignaciones' }).click()
    expect(warning).toContain('cambios sin guardar')
    await expect(field).toHaveValue('2')
})
