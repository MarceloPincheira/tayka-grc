export const classifications = {
    '': 'Sin clasificar',
    public: 'Pública',
    internal: 'Interna',
    confidential: 'Confidencial',
    restricted: 'Restringida',
} as const

export type Classification = keyof typeof classifications
export type VersionRow = {
    sha256?: string
    number: number
    author: string
    approver: string
    approved_on: string
    classification: string
    published: boolean
}

export function versionApprovalDate(value: string) {
    return /^\d{2}\/\d{2}\/\d{4}$/.test(value) ? value.split('/').reverse().join('-') : null
}

export function draftVersionRows(number: number, author: string, classification: Classification, previous: VersionRow[] = []): VersionRow[] {
    const draft = {
        number, author, approver: 'Pendiente', approved_on: 'Pendiente',
        classification: classifications[classification], published: false,
    }
    const published = previous.filter(row => row.published && row.number < number)
    return [draft, ...published.sort((a, b) => b.number - a.number)]
}

export const referenceVersionRows = draftVersionRows(1, 'Por asignar', '')
