import { expect, it } from 'vitest'

it('reserva el primer nivel de cada módulo para las páginas públicas de Inertia', () => {
    const files = import.meta.glob(['../../resources/js/Pages/*.vue', '../../resources/js/Pages/*/*.vue'])
    const pages = Object.keys(files).map(file => file.split('/Pages/')[1].replace(/\.vue$/, ''))

    expect(pages.sort()).toEqual([
        'Assistance/Import', 'Assistance/Local',
        'Compliance/Controls', 'Compliance/Evidence',
        'DesignSystem',
        'Diligence/Index',
        'Exchange/Index',
        'Extension/Changes', 'Extension/Continuity', 'Extension/Privacy', 'Extension/Training',
        'Identity/Access', 'Identity/Challenge', 'Identity/Login', 'Identity/McpConsent',
        'Identity/Mfa', 'Identity/Organization', 'Identity/Profile',
        'Review/Direction', 'Review/Documents',
        'Risk/Committee', 'Risk/Cycle', 'Risk/Cycles', 'Risk/Index',
        'Workspace/Audit', 'Workspace/Communication', 'Workspace/Home',
        'Workspace/Inbox', 'Workspace/Inventory', 'Workspace/MyWork', 'Workspace/Operations', 'Workspace/Search',
    ])
})
