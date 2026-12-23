import { expect, it } from 'vitest'
import { navigation, selectedDestination, inventorySections, findDestinations, pendingRecordUrl, partyField } from '../../resources/js/navigation'

const officer = {
    nav: ['/', '/?view=indicadores', '/bandeja', '/inventario', '/controles', '/evidencias', '/terceros', '/organizacion', '/accesos', '/auditorias'],
    roles: ['oficial'], inventoryTypes: ['assets','services','processes','contracts','integrations'],
}

it('separa las áreas por tarea y las filtra antes de mostrar sus grupos', () => {
    const groups = navigation(officer)
    expect(groups.find(g => g.label === 'Terceros')?.items.map(i => i.label)).toEqual(['Proveedores','Clientes','Contratos','Integraciones','Debida diligencia'])
    expect(groups.find(g => g.label === 'Organización')?.items.map(i => i.label)).toEqual(['Personas y cuentas','Empresas','Áreas y cargos','Asignaciones','Responsabilidades','Accesos'])
    expect(inventorySections('assets', officer.inventoryTypes)).toEqual(['assets','services','processes','dependencias'])
    expect(inventorySections('contracts', ['contracts'])).toEqual(['suppliers','contracts'])
    const restricted = navigation({...officer,roles:[],nav:['/', '/evidencias','/inventario','/accesos'],inventoryTypes:['assets']})
    expect(restricted.every(g => g.items.length)).toBe(true)
    expect(restricted.map(g => g.label)).not.toContain('Terceros')
    expect(restricted.flatMap(g => g.items.map(i => i.label))).toEqual(['Resumen','Mis accesos','Evidencias','Biblioteca','Inventario'])
    const technical = navigation({nav:['/organizacion','/accesos'],roles:['tecnico'],inventoryTypes:[]})
    expect(technical.flatMap(g => g.items.map(i => i.label))).toEqual(['Personas y cuentas','Empresas','Accesos'])
})

it.each([
    ['/inventario?impact=contracts%3A5','/inventario?tab=contracts'],
    ['/inventario?tab=processes','/inventario'],
    ['/organizacion?tab=reasignacion','/organizacion?tab=raci'],
    ['/organizacion?tab=asignaciones&catalog=areas','/organizacion?tab=catalogos'],
    ['/organizacion?persona=7','/organizacion?tab=personas'],
    ['/evidencias?view=documentos','/evidencias?view=lecturas'],
    ['/evidencias?request_id=1&view=lecturas','/evidencias'],
    ['/?company=4&view=indicadores','/?view=indicadores'],
    ['/controles?tab=madurez','/controles'],
])('identifica el destino de %s', (url, target) => {
    expect(selectedDestination(url)).toBe(target)
})

it('encuentra tareas específicas sin sugerir secciones administrativas ocultas', () => {
    const paths = (q: string, access = officer) => findDestinations(access, q).map(item => item.href)
    expect(paths('ráci')).toEqual(['/organizacion?tab=raci'])
    expect(paths('Vacante')).toEqual(['/organizacion?tab=reasignacion'])
    expect(paths('cargos')).toEqual(['/organizacion?tab=catalogos'])
    expect(paths('avisos')).toEqual(['/bandeja'])
    expect(paths('contraseña')).toEqual(['/perfil?tab=seguridad'])
    expect(paths('vacantes', {...officer,roles:['tecnico']})).toEqual([])
    expect(paths('título de registro ajeno')).toEqual([])
})

it('agrupa la revisión en Biblioteca sin perder el enlace de versión ni el buscador', () => {
    const access = { ...officer, nav: [...officer.nav, '/evidencias?view=documentos', '/revision-documental'] }
    const menu = navigation(access).flatMap(group => group.items.map(item => item.href))
    expect(menu).toContain('/evidencias?view=lecturas')
    expect(menu).not.toContain('/revision-documental')
    expect(selectedDestination('/revision-documental?version_id=12', access.nav)).toBe('/evidencias?view=lecturas')
    expect(findDestinations(access, 'revisión documental')).toMatchObject([
        { label: 'Revisión documental', href: '/revision-documental', area: 'Biblioteca' },
    ])
    expect(findDestinations(access, 'anexos')).toMatchObject([{ href: '/evidencias?view=documentos' }])
})

it('respeta el acceso de lectura y conserva una revisión sin biblioteca', () => {
    const reader = { ...officer, roles: [], nav: ['/evidencias'] }
    for (const term of ['revisión documental', 'plantillas', 'anexos']) {
        expect(findDestinations(reader, term)).toEqual([])
    }
    const review = { ...reader, nav: ['/revision-documental'] }
    expect(selectedDestination('/revision-documental', review.nav)).toBe('/revision-documental')
    expect(findDestinations(review, 'revisión documental')).toMatchObject([{ href: '/revision-documental' }])
})

it('construye enlaces de responsabilidades solo para entidades identificables', () => {
    expect(pendingRecordUrl('Acción',7)).toBe('/acciones?id=7')
    expect(pendingRecordUrl('Riesgo',7)).toBe('/riesgos?id=7')
    expect(pendingRecordUrl('Custodia',7)).toBe('/inventario?impact=assets:7')
    expect(pendingRecordUrl('Evidencia',7)).toBe('/evidencias?request_id=7')
    expect(pendingRecordUrl('Control',7)).toBeUndefined()
    expect(pendingRecordUrl('Pregunta',7)).toBeUndefined()
})

it('precarga solo la relación compatible con la tarea de alta', () => {
    expect(partyField('contracts')).toBe('supplier_id')
    expect(partyField('integrations')).toBe('client_id')
    expect(partyField('assets')).toBeUndefined()
})

it('explica la reasignación en la búsqueda y conserva el término anterior', () => {
    for (const text of ['vacantes', 'reasignar', 'sin titular', 'pendientes']) {
        expect(findDestinations(officer, text)).toContainEqual(expect.objectContaining({
            label: 'Reasignar responsabilidades', href: '/organizacion?tab=reasignacion',
        }))
    }
})

it('mantiene el destino Biblioteca al diseñar una plantilla', () => {
    expect(selectedDestination('/evidencias?view=plantillas')).toBe('/evidencias?view=lecturas')
})

it.each([
    ['procesos', '/inventario?tab=processes'], ['servicios', '/inventario?tab=services'],
    ['activos', '/inventario?tab=assets'], ['dependencias', '/inventario?tab=dependencias'],
    ['plantillas', '/evidencias?view=plantillas'], ['documentos', '/evidencias?view=documentos'],
    ['mis lecturas', '/evidencias?view=lecturas'], ['mi perfil', '/perfil'],
    ['calendario', '/mi-trabajo'], ['nomina', '/organizacion?tab=personas'],
    ['capacitaciones', '/capacitacion'],
])('abre la sección precisa al buscar %s', (query, href) => {
    const manager = { ...officer, nav: [...officer.nav, '/mi-trabajo', '/capacitacion', '/evidencias?view=plantillas'] }
    expect(findDestinations(manager, query).map(item => item.href)).toEqual([href])
})

it('no ofrece secciones de gestión ni categorías sin permiso a quien solo consulta activos', () => {
    const reader = { roles: [], nav: ['/', '/inventario', '/evidencias'], inventoryTypes: ['assets'] }
    for (const query of ['plantillas', 'servicios', 'procesos', 'nomina', 'capacitaciones']) {
        expect(findDestinations(reader, query)).toEqual([])
    }
    expect(findDestinations(reader, 'documentos').map(item => item.href)).toEqual(['/evidencias?view=lecturas'])
})

it('ofrece documentos a quien revisa una versión sin atribuirle la administración de plantillas', () => {
    const reviewer = { roles: [], nav: ['/evidencias', '/evidencias?view=documentos'], inventoryTypes: [] }
    expect(findDestinations(reviewer, 'documentos').map(item => item.href)).toEqual(['/evidencias?view=documentos'])
    expect(findDestinations(reviewer, 'plantillas')).toEqual([])
})

it('enlaza las pestañas de Relaciones y eficacia solo para quien puede consultar el módulo', () => {
    const access = { ...officer, nav: [...officer.nav, '/operaciones'] }
    for (const [name, tab] of [['mapa de impacto', 'mapa'], ['revisiones', 'revisiones'], ['correcciones', 'correcciones'],
        ['lecciones', 'lecciones'], ['cuestionarios', 'asistencia']]) {
        expect(findDestinations(access, name).map(item => item.href)).toContain('/operaciones?tab=' + tab)
        expect(findDestinations(officer, name).map(item => item.href)).not.toContain('/operaciones?tab=' + tab)
    }
})
