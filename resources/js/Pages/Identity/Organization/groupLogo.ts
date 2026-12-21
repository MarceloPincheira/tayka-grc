export const logoAlignments = { left: 'Izquierda', center: 'Centro', right: 'Derecha' }

export type GroupLogo = {
    url: string | null
    alignment: keyof typeof logoAlignments
    width: number
    revision: number
}

export function logoDraft({ alignment, width, revision }: GroupLogo) {
    return { logo: null as File | null, alignment, width, revision }
}

export function logoFileError(file: Pick<File, 'name' | 'type' | 'size'>) {
    if (!/\.(png|jpe?g)$/i.test(file.name) || !['image/png', 'image/jpeg'].includes(file.type)) {
        return 'Elige una imagen PNG o JPEG.'
    }
    if (!file.size || file.size > 2 * 1024 * 1024) return 'Elige una imagen con contenido de hasta 2 MiB.'
}

export function logoPreviewSize(width: number, naturalWidth: number, naturalHeight: number) {
    if (!Number.isInteger(width) || width < 40 || width > 320) return null
    if (![naturalWidth, naturalHeight].every(side => Number.isInteger(side) && side > 0 && side <= 4096)) return null

    const scale = Math.min(width / naturalWidth, 320 / naturalHeight)
    return {
        width: Math.max(1, Math.round(naturalWidth * scale)),
        height: Math.max(1, Math.round(naturalHeight * scale)),
    }
}
