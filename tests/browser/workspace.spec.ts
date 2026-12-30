import { openDestination } from './navigation'
import { expect, test, type Locator } from '@playwright/test'
import { reviewPage } from './reviewPage'
import { randomUUID } from 'node:crypto'
import { loginOfficer } from './auth'

async function expectResponsibilities(matrix: Locator, row: Locator, roles: Record<string, string[]>) {
    for (const [position, letters] of Object.entries(roles)) {
        const header = matrix.getByRole('columnheader', { name: position, exact: true })
        await expect(header).toBeVisible()
        const column = await header.evaluate((cell: HTMLTableCellElement) => cell.cellIndex + 1)
        const badges = row.locator(`td:nth-child(${column}) span[title]`)
        await expect(badges).toHaveText(letters)
    }
}

test('registra un sistema, consulta su impacto y verifica las vistas del oficial', async ({ page }, info) => {
    test.setTimeout(process.env.WORKSPACE_A11Y ? 240_000 : 100_000)
    const code = randomUUID().slice(0, 8)
    const company = 'Servicios ' + code
    const asset = 'Sistema ' + code
    const errors: string[] = []
    page.on('pageerror', error => errors.push(page.url() + ' ' + error.message + ' ' + error.stack?.slice(0, 180)))
    await loginOfficer(page)
    await page.goto('/organizacion?tab=empresas')
    await page.getByRole('button', { name: 'Registrar empresa', exact: true }).click()
    await page.getByLabel('Razón social').fill(company)
    await page.getByLabel('País').fill('CL')
    await page.getByRole('button', { name: 'Guardar empresa' }).click()
    await expect(page.getByText(company, { exact: true })).toBeVisible()

    await page.goto('/inventario')
    await page.getByRole('button', { name: 'Nuevo registro' }).click()
    const form = page.getByRole('dialog')
    await form.getByLabel('Empresa').selectOption({ label: company })
    await form.getByLabel('Nombre').fill(asset)
    const owner = form.getByLabel('Propietario (cargo)')
    await expect(owner).not.toContainText('Oficial de pruebas')
    await owner.selectOption({ label: 'OSI' })
    await expect(form.getByText(/Sin titular vigente en esta empresa/)).toBeVisible()
    await form.getByLabel('Custodio (cargo)').selectOption({ label: 'CTO' })
    await form.getByLabel('Tipo').selectOption({ label: 'Sistema' })
    await form.getByLabel('Sensibilidad').selectOption('Restringida')
    await form.getByLabel('Criticidad').selectOption('Alta')
    await form.getByRole('button', { name: 'Guardar registro' }).click()
    const record = page.locator('details').filter({ has: page.getByText(asset, { exact: true }) })
    const find = page.getByRole('searchbox', { name: 'Buscar en Activos' })
    await find.fill('no-coincide-' + code)
    await expect(record).toHaveCount(0)
    await find.fill('osi')
    await page.getByLabel('Filtrar por empresa').selectOption({ label: company })
    await expect(record.locator(':scope > summary')).toContainText('OSI')
    await page.getByRole('button', { name: 'Limpiar filtros' }).click()
    await record.locator(':scope > summary').click()
    const ownerDetail = record.locator('dl > div').filter({ hasText: 'Propietario (cargo)' })
    await expect(ownerDetail).toContainText('OSI')
    await expect(record.locator('dl > div').filter({ hasText: 'Custodio (cargo)' })).toContainText('CTO')
    await record.getByRole('button', { name: /Cambiar propietario/ }).click()
    const replacement = page.getByRole('dialog').getByLabel('Nuevo cargo')
    await expect(replacement).not.toContainText('OSI')
    await replacement.selectOption({ label: 'CFO' })
    await page.getByRole('dialog').getByRole('button', { name: 'Confirmar reasignación' }).click()
    await expect(ownerDetail).toContainText('CFO')
    const search = page.getByRole('searchbox', { name: 'Buscar en Tayka GRC', exact: true })
    await search.fill(code)
    await search.press('Enter')
    const result = page.getByRole('link', { name: new RegExp(asset) })
    await expect(result).toContainText(company)
    await result.click()
    await expect(page.getByRole('heading', { name: /Impacto y relaciones/ })).toContainText(asset)
    await expect(page.getByText('Propietario · CFO · Custodio · CTO', { exact: true })).toBeVisible()

    await page.goto('/organizacion?tab=raci')
    const matrix = page.getByRole('table', { name: 'Matriz RACI' })
    const activity = 'Revisión ' + code
    const rows = matrix.getByRole('row').filter({ hasText: activity })
    const editor = page.getByRole('dialog')
    const save = editor.getByRole('button', { name: 'Guardar responsabilidades' })
    await page.getByRole('button', { name: 'Nueva actividad' }).click()
    await editor.getByLabel('Elemento').selectOption({ label: asset + ' · ' + company })
    await editor.getByRole('textbox', { name: 'Actividad' }).fill(activity)
    for (const [name, label] of [['R · Ejecuta', 'OSI'], ['A · Responde', 'CFO'], ['C · Se consulta', 'CTO'], ['I · Se informa', 'CFO']]) {
        const role = editor.getByRole('combobox', { name })
        await expect(role).not.toContainText('Titular de pruebas')
        await role.selectOption({ label })
    }
    await save.click()
    await expect(editor).toBeHidden()
    await expect(rows.getByRole('rowheader')).toContainText(activity)
    await expect(rows).toContainText(asset)
    const original = { OSI: ['R'], CFO: ['A', 'I'], CTO: ['C'] }
    await expectResponsibilities(matrix, rows, original)
    expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1)

    const region = page.getByRole('region', { name: 'Responsabilidades por cargo' })
    if (info.project.name === 'móvil') {
        const first = rows.getByRole('rowheader')
        const left = (await first.boundingBox())!.x
        await region.focus()
        await region.press('ArrowRight')
        await expect.poll(() => region.evaluate(node => node.scrollLeft)).toBeGreaterThan(0)
        await region.evaluate(node => { node.scrollLeft = node.scrollWidth })
        expect((await first.boundingBox())!.x).toBe(left)
        const headers = matrix.locator('thead button')
        await headers.last().focus()
        const last = (await headers.count()) - 1
        const backward = Array.from({ length: last - 1 }, (_, i) => ({ key: 'Shift+Tab', index: last - 1 - i }))
        const forward = Array.from({ length: last - 1 }, (_, i) => ({ key: 'Tab', index: i + 2 }))
        for (const { key, index } of [...backward, ...forward]) {
            await page.keyboard.press(key)
            await expect(headers.nth(index)).toBeFocused()
            await expect.poll(() => headers.nth(index).evaluate(button => {
                const fixed = button.closest('tr')!.cells[0]
                const viewport = button.closest('[role="region"]')!.getBoundingClientRect()
                const box = button.getBoundingClientRect()
                return Math.min(box.left - fixed.getBoundingClientRect().right, viewport.right - box.right)
            })).toBeGreaterThanOrEqual(0)
        }
    }
    if (process.env.WORKSPACE_A11Y) await reviewPage(page)
    const change = page.getByRole('button', { name: /Cambiar responsables/ })
    await rows.getByRole('button', { name: /Cambiar responsables/ }).click()
    await expect(editor.getByLabel('Inventario')).toBeDisabled()
    await expect(editor.getByLabel('Elemento')).toBeDisabled()
    await expect(editor.getByRole('textbox', { name: 'Actividad' })).not.toBeEditable()
    const informed = editor.getByRole('combobox', { name: 'I · Se informa' })
    await expect(informed.locator('option:checked')).toHaveText('CFO')
    await informed.selectOption({ label: 'CTO' })
    await save.click()
    await expect(editor).toBeHidden()
    await expect(rows).toHaveCount(1)
    const revised = { OSI: ['R'], CFO: ['A'], CTO: ['C', 'I'] }
    await expectResponsibilities(matrix, rows, revised)

    const filter = page.getByLabel('Buscar por actividad, elemento o cargo')
    await filter.fill('Sin coincidencia ' + code)
    await expect(rows).toHaveCount(0)
    for (const term of ['CFO', asset, activity]) {
        await filter.fill(term)
        await expect(rows).toHaveCount(1)
    }
    const history = page.getByRole('checkbox', { name: 'Incluir historial' })
    await history.check()
    await expect(rows).toHaveCount(2)
    await expectResponsibilities(matrix, rows.filter({ has: change }), revised)
    await expectResponsibilities(matrix, rows.filter({ hasNot: change }), original)
    await history.uncheck()
    await expect(rows).toHaveCount(1)

    await page.getByRole('button', { name: /Reasignar responsabilidades/ }).click()
    await expect(page.getByRole('heading', { name: 'Cargos sin titular' })).toBeVisible()
    const pending = page.getByRole('searchbox', { name: 'Buscar pendientes' })
    await pending.fill(company)
    const vacancy = page.locator('main li').filter({ hasText: company }).filter({ hasText: 'OSI' })
    const assign = vacancy.getByRole('button', { name: /Asignar titular/ })
    await assign.press('Enter')
    const assignment = page.getByRole('dialog', { name: 'Asignar titular', exact: true })
    const selection = (name: string) => assignment.getByRole('combobox', { name, exact: true })
    await expect(selection('Empresa').locator('option:checked')).toHaveText(company)
    await expect(selection('Cargo').locator('option:checked')).toHaveText('OSI')
    await expect(selection('Área')).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(assign).toBeFocused()
    await expect(pending).toHaveValue(company)
    await assign.click()
    for (const [name, label] of Object.entries({ Área: 'Área de pruebas', Función: 'Función de pruebas', Persona: 'Titular de pruebas' })) {
        await selection(name).selectOption({ label })
    }
    await assignment.getByRole('button', { name: 'Guardar asignación' }).click()
    await expect(assignment).toHaveCount(0)
    await expect(vacancy).toHaveCount(0)
    await expect(pending).toHaveValue(company)
    await page.getByRole('button', { name: 'Matriz RACI', exact: true }).click()
    await expect(filter).toHaveValue(activity)
    await expect(rows).toHaveCount(1)

    await page.goto('/')
    await expect(page.getByRole('button', { name: /Riesgos/ })).toBeInViewport()
    const indicators = page.getByRole('button', { name: /Indicadores/ })
    await indicators.click()
    await expect(page.getByRole('heading', { name: 'Indicadores y objetivos' })).toBeVisible()
    await page.getByRole('button', { name: /Filtros del panel/ }).click()
    await page.getByLabel('Empresa').first().selectOption({ label: company })
    await page.getByRole('button', { name: 'Aplicar', exact: true }).click()
    await expect(page).toHaveURL(/company=\d+/)
    await expect(page.getByRole('button', { name: /Filtros del panel/ })).toContainText(company)
    await expect(page.getByRole('heading', { name: 'Indicadores y objetivos' })).toBeVisible()
    await page.getByRole('button', { name: 'Volver al resumen' }).click()
    await expect(page.getByRole('heading', { name: 'Panel ejecutivo' })).toBeVisible()
    const paths = await page.locator('aside nav a').evaluateAll(links => links.map(link => link.getAttribute('href')!))
    expect(paths).toContain('/mi-trabajo')
    expect(paths).toHaveLength(34)
    expect(paths).not.toContain('/revision-documental')
    expect(paths).not.toContain('/operaciones')
    const destinations = paths.map(path => path.split('?')[0])
    expect(destinations).toEqual(expect.arrayContaining([
        '/asistencia-local', '/incorporacion', '/revision-direccion',
        '/continuidad', '/capacitacion', '/cambios', '/privacidad',
    ]))
    expect(new Set(paths).size).toBe(paths.length)
    expect(paths).toEqual(expect.arrayContaining(['/evidencias', '/evidencias?view=lecturas']))
    for (const path of paths) {
        const response = await page.goto(path)
        expect(response?.status(), path).toBe(200)
        await expect(page.locator('main h1').first(), path).toBeVisible()
        if (path === '/evidencias?view=lecturas') {
            await expect(page.locator('aside nav a[aria-current="page"]')).toHaveText('Biblioteca')
            await expect(page.getByRole('heading', { name: 'Documentos vigentes' })).toBeVisible()
            await expect(page.getByRole('button', { name: 'Documentos', exact: true })).toBeVisible()
        }
        await reviewPage(page, Boolean(process.env.WORKSPACE_A11Y))
        if (process.env.WORKSPACE_SNAPSHOTS) {
            await page.screenshot({ path: info.outputPath((path.slice(1) || 'panel') + '.png') })
        }
    }
    expect(errors).toEqual([])
})

test('si el catálogo de cargos está vacío, el oficial puede abrir Organización desde el alta de un activo', async ({ page }) => {
    await loginOfficer(page)
    await page.route('**/inventario', async route => {
        const response = await route.fetch()
        const json = await response.json()
        json.props.positions = []
        await route.fulfill({ response, json })
    }, { times: 1 })
    const menu = page.getByRole('button', { name: 'Abrir menú' })
    if (await menu.isVisible()) await menu.click()
    await openDestination(page, 'Activos y riesgos', 'Inventario')
    await page.getByRole('button', { name: 'Nuevo registro' }).click()
    const form = page.getByRole('dialog')
    await expect(form.getByText('El catálogo de cargos está vacío.')).toBeVisible()
    await expect(form.getByLabel(/Propietario|Custodio/)).toHaveCount(0)
    await expect(form.getByRole('button', { name: 'Guardar registro' })).toBeDisabled()
    await form.getByRole('link', { name: 'Crear cargo en Organización' }).click()
    await expect(page).toHaveURL(url => url.pathname === '/organizacion' &&
        url.searchParams.get('tab') === 'catalogos' && url.searchParams.get('catalog') === 'positions')
    await expect(page.getByRole('button', { name: 'Cargos', exact: true })).toHaveAttribute('aria-pressed', 'true')
    await expect(page.getByRole('button', { name: 'Nuevo cargo' })).toBeVisible()
})
