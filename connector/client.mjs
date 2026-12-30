import { spawnSync } from 'node:child_process'
import { createHash } from 'node:crypto'
import { setTimeout as wait } from 'node:timers/promises'

export function destination(value) {
    const url = new URL(value)
    const loopback = ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname)
    if (
        (url.protocol !== 'https:' && !(loopback && url.protocol === 'http:')) ||
        url.username ||
        url.password ||
        url.pathname !== '/' ||
        url.search ||
        url.hash
    ) {
        throw new Error('Indica un origen HTTPS sin ruta, parámetros ni credenciales.')
    }
    return url.origin
}

export async function request(origin, path, data, token) {
    let response
    try {
        response = await fetch(origin + '/api/local' + path, {
            redirect: 'error',
            signal: AbortSignal.timeout(8000),
            method: data ? 'POST' : 'GET',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                ...(token ? { Authorization: 'Bearer ' + token } : {}),
            },
            body: data ? JSON.stringify(data) : undefined,
        })
    } catch {
        throw new Error('Sin conexión con Tayka GRC. Revisa el destino, el certificado y la VPN.')
    }
    if (!response.ok) {
        const error = new Error(
            response.status === 401
                ? 'Conexión caducada. Vuelve a autorizar.'
                : 'Operación no disponible. Revisa el destino y los permisos en Tayka GRC.'
        )
        error.status = response.status
        throw error
    }
    try {
        return await response.json()
    } catch {
        // JSON.parse puede incluir parte del contenido recibido en su mensaje.
        throw new Error('Respuesta incompatible. Revisa la dirección del servidor de Tayka GRC.')
    }
}

export async function verify(origin) {
    const info = await request(origin, '')
    if (info.protocol !== 'tayka-local-v1' || info.destination !== origin)
        throw new Error('Destino incompatible. Revisa la dirección HTTPS de la organización.')
}

function run(command, args, input) {
    return spawnSync(command, args, { input, encoding: 'utf8', timeout: 20000, windowsHide: true })
}

// El secreto viaja por la entrada estándar del gestor local y nunca en argumentos del proceso.
export function keyring(origin, client, token) {
    const service =
        'tayka-' +
        createHash('sha256')
            .update(origin + '/' + client)
            .digest('hex')
    if (token && !/^[a-f0-9]{64}$/.test(token)) throw new Error('Credencial inválida.')
    let result
    if (process.platform === 'darwin') {
        result = token
            ? run('/usr/bin/security', ['-i'], 'add-generic-password -U -a tayka -s ' + service + ' -w ' + token + '\n')
            : run('/usr/bin/security', ['find-generic-password', '-w', '-a', 'tayka', '-s', service])
    } else if (process.platform === 'win32') {
        const vault =
            '$v=[Windows.Security.Credentials.PasswordVault,Windows.Security.Credentials,ContentType=WindowsRuntime]::new();'
        const operation = token
            ? '$v.Add([Windows.Security.Credentials.PasswordCredential,Windows.Security.Credentials,ContentType=WindowsRuntime]::new("' +
              service +
              '","tayka",[Console]::ReadLine()))'
            : '$v.Retrieve("' + service + '","tayka").Password'
        result = run('powershell.exe', ['-NoProfile', '-NonInteractive', '-Command', vault + operation], token)
    } else {
        result = run('secret-tool', [...(token ? ['store', '--label=Tayka GRC'] : ['lookup']), 'service', service], token)
    }
    if (result.error || (token && result.status !== 0)) throw new Error('Revisa el gestor de credenciales del sistema.')
    const saved = result.stdout.trim()
    return /^[a-f0-9]{64}$/.test(saved) ? saved : undefined
}

export async function connect(origin, client) {
    const { code, secret } = await request(origin, '/device', { client })
    if (!/^[a-f0-9]{32}$/.test(code) || !/^[a-f0-9]{64}$/.test(secret)) throw new Error('Solicitud de conexión inválida.')
    const url = origin + '/asistencia-local?code=' + code
    console.error(
        'Inicia una sola solicitud a la vez. Mantén la aplicación o la terminal abierta. Tienes 5 minutos para revisar el destino y autorizar en tu navegador. El proveedor del modelo puede procesar los datos compartidos.'
    )
    const opener =
        process.platform === 'darwin' ? '/usr/bin/open' : process.platform === 'win32' ? 'rundll32.exe' : 'xdg-open'
    const result = run(opener, [...(process.platform === 'win32' ? ['url.dll,FileProtocolHandler'] : []), url])
    if (result.status !== 0) throw new Error('No se pudo abrir el navegador para la autorización personal.')
    for (let i = 0; i < 100; i++) {
        await wait(3000)
        const grant = await request(origin, '/token', { secret })
        if (grant.access_token) {
            keyring(origin, client, grant.access_token)
            return grant.access_token
        }
    }
    throw new Error('Se agotó el tiempo de autorización. Reinicia el conector.')
}
