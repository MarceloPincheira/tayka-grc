import { globSync, readFileSync } from 'node:fs'
import { expect, it } from 'vitest'

it('usa el nombre completo de Tayka GRC en la interfaz y la documentación', () => {
    const files = globSync([
        'resources/js/**/*.{vue,ts}', 'resources/views/**/*.blade.php', 'app/**/*.php',
        'docs/**/*.md', 'openspec/**/*.md', '*.md',
    ], {
        exclude: ['AGENTS.md'],
    })
    const abbreviated = files.filter(file => {
        // El logotipo puede dar estilos distintos a las dos partes del nombre.
        const source = readFileSync(file, 'utf8').replaceAll(/<span\b[^>]*>/g, '')
        return /\bTayka\b(?!\s+GRC\b|-GRC-)/.test(source)
    })
    expect(abbreviated).toEqual([])
})
