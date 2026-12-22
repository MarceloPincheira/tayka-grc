import { spawnSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'
import { connect, destination, verify } from './client.mjs'

const name = 'tayka-grc'
const cliError = 'Revisa la instalación y la configuración de la CLI de Codex.'

function mcp(...args) {
    const result = spawnSync('codex', ['mcp', ...args], { encoding: 'utf8', timeout: 20000, windowsHide: true })
    if (result.status !== 0) throw new Error(cliError)
    return result.stdout
}

function checkName() {
    // La salida de la CLI puede incluir variables privadas de otros servidores.
    let servers
    try {
        servers = JSON.parse(mcp('list', '--json'))
    } catch {
        throw new Error(cliError)
    }
    if (!Array.isArray(servers) || servers.some((server) => typeof server?.name !== 'string'))
        throw new Error(cliError)
    if (servers.some((server) => server.name === name))
        throw new Error('tayka-grc ya existe. Revisa la configuración compartida entre ChatGPT Desktop y Codex.')
}

async function install(origin) {
    checkName()
    console.error('ChatGPT Desktop y Codex pueden compartir la configuración de este equipo.')
    await connect(origin, 'codex')
    try {
        // El titular pudo registrar otra conexión mientras autorizaba en el navegador.
        checkName()
        const server = fileURLToPath(new URL('./server.mjs', import.meta.url))
        mcp('add', name, '--', process.execPath, server, origin, 'codex')
    } catch (error) {
        throw new Error(error.message + ' Revoca la autorización recién concedida en Asistencia local.')
    }
    console.log('Servidor registrado. Abre una sesión de Codex y comprueba la conexión con /mcp.')
}

try {
    const [address, option, ...extra] = process.argv.slice(2)
    if (!address || (option !== undefined && option !== '--check') || extra.length)
        throw new Error('Uso: node codex.mjs <origen> [--check]')
    const origin = destination(address)
    await verify(origin)
    console.error('Servidor verificado en ' + origin)
    if (option === '--check') {
        console.log('Revisa los servidores con codex mcp list. Si falta tayka-grc, repite el comando sin --check para instalar.')
    } else {
        await install(origin)
    }
} catch (error) {
    console.error(error instanceof TypeError ? 'Indica la URL HTTPS de Tayka GRC.' : error.message)
    process.exitCode = 1
}
