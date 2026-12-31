export type EvidenceFile = {
    id: number
    name: string
    control: string | null
    period: string
    status: string
    requestId: number
    revision: number
    page: number
    pages: number
    pageNumbers: number[]
    method: string | null
    text: string
    reviewed: boolean
    canManage: boolean
    processing: 'none' | 'ready' | 'pending' | 'failed'
    mime: string
}

export function readingView(file: EvidenceFile) {
    const version = '/evidencias/versiones/' + file.id
    const base = version + '/lectura-archivo'
    const pdf = file.mime === 'application/pdf'
    const image = file.mime === 'image/jpeg' || file.mime === 'image/png'
    const spreadsheet = file.mime === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    const unit = pdf ? 'Página' : spreadsheet ? 'Hoja' : 'Unidad'
    const position = file.pageNumbers.indexOf(file.page)
    const url = (index: number) => position >= 0 && file.pageNumbers[index]
        ? base + '?pagina=' + file.pageNumbers[index] : null
    const manage = file.canManage && file.processing !== 'pending'

    // Conservar la numeración del original al omitir las páginas sin texto recuperable.
    const continuous = file.pageNumbers.every((number, index) => number === index + 1)
    const counter = position < 0 ? '' : unit + ' ' + file.page + (continuous
        ? ' de ' + file.pages : ' · ' + positionLabel(position, file.pages))

    return {
        counter, image, pdf,
        previous: url(position - 1),
        next: url(position + 1),
        original: pdf ? base + '/original#page=' + file.page : image ? base + '/original' : version,
        request: '/evidencias?request_id=' + file.requestId,
        review: manage && file.revision > 0 && file.text && !file.reviewed ? base + '/revisar' : null,
        reprocess: manage ? base + '/reprocesar' : null,
    }
}

function positionLabel(position: number, pages: number) {
    return 'Lectura ' + (position + 1) + ' de ' + pages
}
