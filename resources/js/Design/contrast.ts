function luminance(hex: string): number {
    if (!/^#[0-9a-f]{6}$/i.test(hex)) {
        throw new Error(`Color inválido: se esperaba #RRGGBB y se recibió ${hex}`)
    }

    const [red, green, blue] = [1, 3, 5].map(start => {
        const channel = parseInt(hex.slice(start, start + 2), 16) / 255
        return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4
    })
    return 0.2126 * red + 0.7152 * green + 0.0722 * blue
}

export function textContrast(text: string, background: string) {
    const a = luminance(text)
    const b = luminance(background)
    const ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05)

    // WCAG AA evalúa el valor completo antes de redondearlo para mostrarlo.
    return { ratio, normal: ratio >= 4.5, large: ratio >= 3 }
}
