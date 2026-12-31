import { shallowReactive } from 'vue'

const names = [
    'ink', 'brand', 'mint', 'sun', 'coral', 'brand-hover', 'brand-active',
    'muted', 'line', 'soft', 'white', 'success', 'success-soft', 'warning',
    'warning-soft', 'danger', 'danger-soft', 'info', 'info-soft',
]
const themeNames = [...names, 'control', 'on-brand', 'selected', 'track', 'inverse', 'on-inverse']

function readColors(keys: string[]): Record<string, string> {
    const theme = getComputedStyle(document.documentElement)
    return Object.fromEntries(keys.map(name => {
        const hex = theme.getPropertyValue('--color-' + name).trim().toUpperCase()
        return [name, hex.replace(/^#(.)(.)(.)$/, '#$1$1$2$2$3$3')]
    }))
}

export const currentColors = () => readColors(themeNames)
export const guideColors = shallowReactive(currentColors())

export function refreshGuideColors() {
    Object.assign(guideColors, currentColors())
}

export const tokens = {
    version: '0.1',
    get colors() { return readColors(names) },
    typography: {
        display: 'Manrope', sans: 'Inter',
        page: { size: 32, lineHeight: 40, weight: 800 },
        section: { size: 24, lineHeight: 32, weight: 700 },
        panel: { size: 18, lineHeight: 28, weight: 700 },
        subtitle: { size: 16, lineHeight: 24, weight: 700 },
        body: { size: 14, lineHeight: 20, weight: 400 },
        label: { size: 14, lineHeight: 20, weight: 500 },
        help: { size: 12, lineHeight: 16, weight: 400 },
        number: { size: 14, lineHeight: 20, weight: 600, variant: 'tabular-nums' },
    },
    unit: 'px',
    spacing: [4, 8, 12, 16, 20, 24, 32, 40, 48, 64],
    radius: [6, 8, 12, 14, 16, 'full'],
    shadows: ['none', 'sm', 'md', 'xl'],
    icons: { family: 'Lucide', size: [14, 16, 18, 20, 24], strokeWidth: 2 },
}

export function downloadTokens() {
    const dark = document.documentElement.dataset.designTheme === 'dark'
    const data = dark ? { ...tokens, theme: 'dark', colors: guideColors } : tokens
    const file = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
    const url = URL.createObjectURL(file)
    const link = document.createElement('a')
    link.href = url
    link.download = dark ? 'tayka-grc-tokens-oscuro.json' : 'tayka-grc-tokens.json'
    link.click()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
}
