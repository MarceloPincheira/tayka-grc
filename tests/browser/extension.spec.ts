import { randomUUID } from 'node:crypto'
import { readFile } from 'node:fs/promises'
import { test, expect } from '@playwright/test'
import { loginOfficer } from './auth'
import { assignEvidenceHolder } from './assignEvidenceHolder'
import { reviewPage } from './reviewPage'

test('registra un BIA, acredita asistencia, autoriza un cambio y revisa una finalidad', async ({ page }) => {
    test.setTimeout(120_000)
    const code = randomUUID().slice(0,8)
    const company = 'Horizonte ' + code
    const process = 'Turnos ' + code
    const button = (name:string)=>page.getByRole('button',{name,exact:true})
    const field = (name:string)=>page.locator('main [name="'+name+'"]:visible')
    const create = async (path:string, action:string, name:string) => {
        await page.goto(path)
        await button(action).click()
        await field('company_id').selectOption({label:company})
        await field('owner_position_id').selectOption({label:'OSI'})
        await field('name').fill(name)
    }
    const saved = async (submit:string, name:string) => {
        await button(submit).click()
        await expect(page.getByRole('heading',{name,exact:true})).toBeVisible()
    }

    await loginOfficer(page)
    await page.goto('/organizacion?tab=empresas')
    await button('Registrar empresa').click()
    await page.getByLabel('Razón social').fill(company)
    await page.getByLabel('País').fill('CL')
    await button('Guardar empresa').click()
    await expect(page.getByText(company, { exact: true })).toBeVisible()
    await assignEvidenceHolder(page,company)
    await page.goto('/inventario?tab=processes')
    await button('Nuevo registro').click()
    const dialog = page.getByRole('dialog',{name:'Nuevo proceso'})
    await dialog.getByLabel('Empresa').selectOption({label:company})
    await dialog.getByLabel('Nombre').fill(process)
    await dialog.getByLabel('Propietario (cargo)').selectOption({label:'OSI'})
    await dialog.getByLabel('Custodio (cargo)').selectOption({label:'CFO'})
    await dialog.getByRole('button',{name:'Guardar registro'}).click()
    await expect(dialog).toBeHidden()

    const bia='Interrupción '+code
    await create('/continuidad','Crear análisis',bia)
    await field('process_id').selectOption({label:process})
    await field('maximum').fill('120')
    await field('rto').fill('75')
    await field('rpo').fill('10')
    await field('impacts[0][minutes]').fill('60')
    await field('impacts[0][impact]').fill('Retrasos en la entrega')
    await saved('Guardar análisis',bia)
    await expect(page.getByText('75 min',{exact:true})).toBeVisible()

    const training='Prácticas '+code
    await create('/capacitacion','Crear campaña',training)
    await field('objective').fill('Aprender el protocolo')
    await field('starts_on').fill('2025-06-01')
    await field('due_on').fill('2026-06-01')
    await button('Continuar').click()
    await field('material').fill('Solicita autorización antes de empezar.')
    await button('Continuar').click()
    await saved('Publicar campaña',training)
    await page.locator('main summary').filter({hasText:'Titular de pruebas'}).click()
    await field('evidence').setInputFiles({name:'asistencia.txt',mimeType:'text/plain',buffer:Buffer.from('Participó en el ejercicio.')})
    await button('Registrar asistencia').click()
    await expect(page.locator('main summary').filter({hasText:'Titular de pruebas'})).toContainText('Aprobada')
    const participant = page.locator('main details').filter({ hasText: 'Titular de pruebas' })
    if (!(await participant.evaluate(detail => detail.hasAttribute('open')))) await participant.locator('summary').click()
    const certificate = participant.getByRole('link', { name: /Descargar certificado PDF/ })
    await expect(certificate).toContainText(/CAP-\d+-\d+/)
    const ready = page.waitForEvent('download')
    await certificate.getByText(/CAP-\d+-\d+/).click()
    const download = await ready
    expect(download.suggestedFilename()).toMatch(/^certificado-CAP-\d+-\d+\.pdf$/)
    const pdf = await readFile(await download.path())
    expect(pdf.subarray(0, 5).toString()).toBe('%PDF-')
    await expect(participant.getByRole('link', { name: /Archivo de asistencia · TXT/ })).toHaveAttribute('href', /\/asistencia$/)
    await participant.getByText('Validar certificado', { exact: true }).click()
    await expect(participant.locator('code')).toHaveText(/^[a-f0-9]{64}$/)
    const picker = participant.getByLabel('Seleccionar PDF para validar')
    await picker.setInputFiles({ name: 'copia.pdf', mimeType: 'application/pdf', buffer: pdf })
    await expect(participant.getByText('El PDF coincide con una emisión de este certificado.')).toBeVisible()
    await reviewPage(page)
    await picker.setInputFiles({ name: 'modificado.pdf', mimeType: 'application/pdf', buffer: Buffer.concat([pdf, Buffer.from('cambio')]) })
    await expect(participant.getByText(/El PDF no coincide/)).toBeVisible()
    await expect(participant.getByText('El PDF coincide con una emisión de este certificado.')).toHaveCount(0)

    const change='Reorganización '+code
    await create('/cambios','Solicitar cambio',change)
    await field('kind').selectOption('organizacional')
    for (const key of ['reason','scope','objective','risks','impacts','measures','criteria']) {
        await field(key).fill('Prueba del plan de turnos')
    }
    await page.getByRole('checkbox',{name:process,exact:true}).check()
    for (const plan of ['execution','rollback']) {
        await field(plan+'[0][step]').fill('Probar cobertura')
        await field(plan+'[0][date]').fill('2027-01-02')
        await field(plan+'[0][position_id]').selectOption({label:'OSI'})
    }
    await saved('Enviar a autorización',change)
    await field('decision').selectOption('aprobar')
    await field('reason').fill('Riesgo aceptable')
    await button('Confirmar decisión').click()
    await expect(page.getByText(/Registrar ejecución · Paso 1/)).toBeVisible()

    const name='Directorio de pruebas '+code
    await create('/privacidad','Registrar tratamiento',name)
    await field('subjects').fill('Integrantes')
    await field('category_list').fill('Teléfono')
    await field('purposes[0][purpose]').fill('Coordinar turnos')
    await field('purposes[0][basis]').fill('Contrato')
    await saved('Guardar tratamiento',name)
    await expect(page.getByText('Pendiente de evaluación',{exact:true})).toBeVisible()
    await page.setViewportSize({width:360,height:780})
    await expect(page.getByText('Coordinar turnos',{exact:true})).toBeVisible()
    await reviewPage(page)
    await page.locator('main summary').filter({ hasText: 'Abrir expediente restringido' }).click()
    await field('reference').fill('EXP-' + code)
    await field('right').fill('Acceso')
    await field('received_on').fill('2025-01-10')
    await field('due_on').fill('2025-02-10')
    await field('owner_position_id').selectOption({ label: 'OSI' })
    const treatmentId = new URL(page.url()).searchParams.get('id')
    await button('Registrar solicitud').click()
    await expect(page).toHaveURL(url => url.pathname === '/privacidad'
        && url.searchParams.get('id') === treatmentId && /^\d+$/.test(url.searchParams.get('case') ?? ''))
    const request = page.locator('main article[aria-current=true]').filter({ hasText: 'EXP-' + code })
    await expect(request).toHaveAttribute('id', 'solicitud-' + new URL(page.url()).searchParams.get('case'))
    await expect(request).toBeFocused()
    await page.reload()
    await expect(request).toBeFocused()
})

test('ofrece volver al inicio del listado sin confundir una página vacía con el primer uso', async ({ page }) => {
    await loginOfficer(page)
    for (const path of ['/cambios', '/continuidad', '/privacidad']) {
        await page.goto(path + '?page=999')
        const main = page.locator('main')
        await expect(main.getByText('Esta página no tiene registros.')).toBeVisible()
        await expect(main.getByText(/agregar el primero/)).toHaveCount(0)
        await main.getByRole('link', { name: 'Volver a la primera página' }).click()
        await expect(page).toHaveURL(path + '?page=1')
    }
})
