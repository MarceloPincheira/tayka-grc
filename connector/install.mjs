import { spawnSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'
import { cpSync, mkdirSync } from 'node:fs'
import { homedir } from 'node:os'
import { join } from 'node:path'
import { connect, destination, verify } from './client.mjs'

try {
    const origin = destination(process.argv[2])
    await verify(origin)
    console.error('Servidor verificado en ' + origin)
    if (process.argv.includes('--check')) {
        console.log('Para instalar, verifica primero si ya existe con claude mcp get tayka-grc. Si falta, repite el comando sin --check.')
    } else {
        const dir = join(homedir(), '.claude', 'skills', 'tayka-grc')
        mkdirSync(dir, { recursive: true })
        cpSync(fileURLToPath(new URL('./skills/tayka-grc/SKILL.md', import.meta.url)), join(dir, 'SKILL.md'), {
            force: false,
        })
        await connect(origin, 'code')
        const args = [
            'mcp',
            'add',
            '--scope',
            'user',
            '--transport',
            'stdio',
            'tayka-grc',
            '--',
            process.execPath,
            fileURLToPath(new URL('./server.mjs', import.meta.url)),
            origin,
            'code',
        ]
        const result = spawnSync('claude', args, { stdio: 'inherit' })
        if (result.status !== 0) throw new Error('Verifica la CLI de Claude Code y el nombre de la conexión.')
        console.log('Comprueba el registro con claude mcp get tayka-grc y abre /mcp en Claude Code para revisar las herramientas.')
    }
} catch (error) {
    console.error(error instanceof TypeError ? 'Indica la URL HTTPS de Tayka GRC.' : error.message)
    process.exitCode = 1
}
