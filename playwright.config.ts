import { defineConfig } from '@playwright/test'

export default defineConfig({
    testDir: 'tests/browser',
    use: { baseURL: 'http://localhost:8000' },
    projects: [
        { name: 'escritorio', use: { viewport: { width: 1280, height: 720 } } },
        {
            name: 'móvil',
            testIgnore: '**/ciclo-*.spec.ts',
            use: { viewport: { width: 390, height: 844 } },
        },
    ],
})
