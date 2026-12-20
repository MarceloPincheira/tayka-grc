import {defineConfig} from '@playwright/test'
export default defineConfig({testDir:'tests/browser',use:{baseURL:'http://localhost:8000'},projects:[{name:'escritorio'},{name:'móvil',use:{viewport:{width:390,height:844}}}]})
