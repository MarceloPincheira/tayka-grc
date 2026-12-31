import { expect, it } from 'vitest'
import {
    assignmentOptions, assignmentPayload, companyScope, compatibleScopes, configurable, dependencies,
    emptyRequest, permissionDiff, previewGroups, recordType, scopesText, type Operations, type Profile,
} from '../../resources/js/Pages/Identity/Access/access'

const common = { area: 'Documentos', resource: 'Evidencias', type: 'Configurable', scopes: 'GER', condition: '', requires: [] } as const
const catalog: Operations = {
    'evidence.view': { ...common, label: 'Consultar solicitud', requires: [] },
    'evidence.file': { ...common, label: 'Ver respaldo', requires: ['evidence.view'] },
    'evidence.approve': { ...common, label: 'Aprobar u observar', requires: ['evidence.file', 'evidence.view'] },
    'evidence.rules': { ...common, label: 'Definir segregación', requires: [], type: 'Reservado' },
    'self.access': { ...common, label: 'Mis accesos', requires: [], type: 'Contextual' },
    'control.view': { ...common, label: 'Consultar controles', requires: [] },
    'control.create': { ...common, label: 'Crear control', requires: ['control.view'], scopes: 'GE' },
    'frameworks.view': { ...common, label: 'Consultar marcos', requires: [], scopes: 'G' },
}

it('distingue la autorización global de una empresa concreta incluso si falta su nombre', () => {
    const companies = [{ id: 8, name: 'Empresa de prueba' }]
    expect(companyScope(companies, null)).toBe('Todas las empresas')
    expect(companyScope(companies, 8)).toBe('Empresa de prueba')
    expect(companyScope(companies, 9)).toBe('#9')
})

it('admite solo operaciones configurables y busca por término normalizado o código', () => {
    expect(configurable(catalog, '  eVidENCIA  observar ')).toEqual(['evidence.approve'])
    expect(configurable(catalog, 'evidence.view')).toEqual(['evidence.view'])
    expect(configurable(catalog, '')).not.toContain('evidence.rules')
    expect(configurable(catalog, '')).not.toContain('self.access')
})

it('informa requisitos transitivos sin concederlos ni duplicarlos', () => {
    const selected = ['evidence.approve']
    expect(dependencies(catalog, selected).sort()).toEqual(['evidence.file', 'evidence.view'])
    expect(selected).toEqual(['evidence.approve'])
    expect(dependencies(catalog, [...selected,'evidence.view'])).toEqual(['evidence.file'])
})

it('ofrece un registro solo para operaciones de una misma raíz y evita ampliar la selección vacía', () => {
    expect(compatibleScopes(catalog, [])).toBe('')
    expect(compatibleScopes(catalog, ['unknown'])).toBe('')
    expect(compatibleScopes(catalog, ['evidence.view','evidence.file'])).toBe('GER')
    expect(compatibleScopes(catalog, ['evidence.view','control.view'])).toBe('GE')
    expect(compatibleScopes(catalog, ['control.create','control.view'])).toBe('GE')
    expect(compatibleScopes(catalog, ['frameworks.view','control.view'])).toBe('G')
    expect(recordType('direction.view')).toBe('audits')
    expect(recordType('privacy_cases.view')).toBe('privacy')
})

it('excluye borradores, retirados, versiones cerradas y perfiles protegidos del selector funcional', () => {
    const item = { id: 1, code: 'P03', name: 'Controles', retired: false, versions: [
        { id: 1, status: 'closed' }, { id: 2, status: 'published' }, { id: 3, status: 'draft' },
    ] } as Profile
    const options = assignmentOptions([item, { ...item, code: 'P01' }, { ...item, code: 'P06' }, { ...item, retired: true }])
    expect(options.map(v => v.id)).toEqual([2])
})

it('no preselecciona cuenta, rol, permiso, alcance ni duración', () => {
    expect(emptyRequest()).toMatchObject({ user_id: null, resource: '', scope_kind: '', group_confirmed: false,
        company_id: null, profile_version_id: null, permission_code: '', indefinite: false, ends_at: '' })
})

it('evita residuos de otras selecciones y conserva la terna para un registro o una auditoría', () => {
    const base = { ...emptyRequest(), user_id: 12, company_id: 2, resource: 'permission', permission_code: 'evidence.view',
        resource_id: '42', scope_kind: 'R', group_confirmed: true, profile_version_id: 6, starts_at: '2026-01-01T00:00' }
    expect(assignmentPayload(base, 'evidence')).toMatchObject({ company_id: 2, resource_id: 42,
        scope_type: 'evidence', group_confirmed: false, profile_version_id: null })
    expect(assignmentPayload({ ...base, scope_kind: 'G' }, 'evidence')).toMatchObject({
        company_id: null, resource_id: null, scope_type: null, group_confirmed: true,
    })
    expect(assignmentPayload({ ...base, resource: 'auditor', indefinite: true }, 'audits')).toMatchObject({
        permission_code: null, scope_type: 'audits', resource_id: 42, indefinite: false,
    })
})

it('distingue diferencias de versiones y conserva todas las condiciones de la simulación', () => {
    expect(permissionDiff(['a','b'], ['b','c'])).toEqual({ added: ['c'], removed: ['a'] })
    expect(previewGroups({ new: ['a'], repeated: ['b'], conditional: ['a','b'], blocked: ['z'] })
        .map(group => group.permissions)).toEqual([['a'],['b'],['a','b'],['z']])
})

it('identifica el permiso global por su alcance sin presentar el grupo como empresa', () => {
    expect(scopesText('GER')).toBe('Todas las empresas · Empresa · Registro')
})
