import test from 'node:test'
import assert from 'node:assert/strict'
import { execFile, spawn, spawnSync } from 'node:child_process'
import { createHash } from 'node:crypto'
import { mkdtempSync, readFileSync, writeFileSync, rmSync } from 'node:fs'
import { once } from 'node:events'
import { createServer } from 'node:http'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { promisify } from 'node:util'

const execute = promisify(execFile)
const linux = { skip: process.platform !== 'linux' && 'Usa el contenedor Node para simular llavero y navegador' }
const serverPath = fileURLToPath(new URL('../../connector/server.mjs', import.meta.url))

test('inicia MCP por stdio, informa destino desconectado y nunca usa otro servidor', () => {
    const input =
        ['initialize', 'notifications/initialized', 'tools/list']
            .map((method, i) =>
                JSON.stringify({
                    jsonrpc: '2.0',
                    method,
                    id: i === 1 ? undefined : i + 1,
                    params: { protocolVersion: '2025-06-18' },
                })
            )
            .join('\n') + '\n'
    const child = spawnSync(process.execPath, ['connector/server.mjs', 'http://127.0.0.1:1', 'desktop'], {
        input,
        encoding: 'utf8',
        timeout: 5000,
    })
    assert.equal(child.status, 0, child.stderr)
    const [init, list] = child.stdout
        .trim()
        .split('\n')
        .map((line) => JSON.parse(line))
    assert.equal(init.result.serverInfo.name, 'Tayka GRC')
    assert.match(list.error.message, /conexión/i)
})

test('instalador y extensión comparten transporte y rechazan destino inseguro sin registrar clientes', () => {
    const extension = JSON.parse(readFileSync('connector/manifest.json', 'utf8'))
    assert.equal(extension.server.entry_point, 'server.mjs')
    for (const script of ['install', 'chatgpt', 'codex']) {
        const install = spawnSync(process.execPath, [`connector/${script}.mjs`, 'http://inseguro.invalid'], {
            encoding: 'utf8',
        })
        assert.notEqual(install.status, 0)
        assert.match(install.stderr, /HTTPS/)
    }
    assert.match(readFileSync('connector/skills/tayka-grc/SKILL.md', 'utf8'), /fuentes/)
})

for (const client of ['code', 'desktop', 'chatgpt', 'codex']) {
    test(`el cliente ${client} valida el origen y usa su credencial independiente`, linux, async (t) => {
        const secret = 'f'.repeat(64)
        const { requests, origin, fake, scratch } = await fixture(t)
        fake('secret-tool', '[ "$3" = "$SERVICE" ] && printf %s ' + secret)
        const service = 'tayka-' + createHash('sha256').update(origin + '/' + client).digest('hex')
        const child = spawn(process.execPath, ['connector/server.mjs', origin, client], {
            env: { PATH: scratch, SERVICE: service },
        })
        let result = ''
        child.stdout.on('data', (chunk) => (result += chunk))
        const query = { name: 'consultar', arguments: { module: 'assets' } }
        child.stdin.end(
            JSON.stringify({ id: 1, method: 'tools/list' }) +
                '\n' +
                JSON.stringify({ id: 2, method: 'tools/call', params: query }) +
                '\n'
        )
        const [status] = await once(child, 'close')
        assert.equal(status, 0)
        assert.deepEqual(requests, [
            { path: '/api/local' },
            { path: '/api/local/tools', auth: 'Bearer ' + secret, body: {} },
            { path: '/api/local' },
            { path: '/api/local/tools', auth: 'Bearer ' + secret, body: { tool: query.name, args: query.arguments } },
        ])
        assert.equal(result.includes(secret), false)
        const [list, content] = result
            .trim()
            .split('\n')
            .map((value) => JSON.parse(value).result)
        assert.equal(list.tools[0].name, 'consultar')
        assert.equal(content.structuredContent.items[0].id, 7)
    })
}

test('rechaza un cliente no registrado antes de verificar la URL', () => {
    const child = spawnSync(process.execPath, ['connector/server.mjs', 'http://127.0.0.1:1', 'other'], {
        input: '{"id":1,"method":"tools/list"}\n',
        encoding: 'utf8',
    })
    assert.match(JSON.parse(child.stdout).error.message, /Cliente desconocido/)
})

async function fixture(t, invalid = false) {
    const scratch = mkdtempSync(join(tmpdir(), 'tayka cli-'))
    t.after(() => rmSync(scratch, { recursive: true, force: true }))
    const requests = []
    let origin
    const server = createServer(async (req, res) => {
        let body = ''
        for await (const chunk of req) body += chunk
        const auth = req.headers.authorization
        requests.push({ path: req.url, ...(auth && { auth }), ...(body && { body: JSON.parse(body) }) })
        if (invalid) return res.end('respuesta privada')
        const responses = {
            '/api/local': { protocol: 'tayka-local-v1', destination: origin },
            '/api/local/device': { code: 'a'.repeat(32), secret: 'b'.repeat(64) },
            '/api/local/token': { access_token: 'c'.repeat(64) },
            '/api/local/tools': body === '{}' ? { tools: [{ name: 'consultar' }] } : { items: [{ id: 7 }] },
        }
        res.end(JSON.stringify(responses[req.url]))
    })
    server.listen(0, '127.0.0.1')
    await once(server, 'listening')
    t.after(() => server.close())
    origin = 'http://127.0.0.1:' + server.address().port
    const install = (client, ...args) =>
        execute(process.execPath, [`connector/${client}.mjs`, origin, ...args], {
            env: { PATH: scratch, TMP: scratch },
            timeout: 12000,
        })
    const fake = (name, command) => writeFileSync(join(scratch, name), '#!/bin/sh\n' + command, { mode: 0o700 })
    return { requests, origin, install, fake, scratch }
}

test('ChatGPT Desktop muestra los campos STDIO por separado sin abrir ninguna autorización', async (t) => {
    const { requests, origin, install } = await fixture(t)
    const { stdout } = await install('chatgpt')
    assert.match(stdout, /STDIO/)
    assert.match(stdout, /tayka-grc/)
    assert.match(stdout, /compart/i)
    assert.ok(stdout.includes(process.execPath))
    assert.ok(stdout.includes([serverPath, origin, 'chatgpt'].join('\n')))
    for (const field of ['Command to launch', 'Add argument', 'Working directory', 'Environment variables', 'Save']) {
        assert.ok(stdout.includes(field), field)
    }
    assert.match(stdout, /sin registrar/)
    assert.match(stdout, /5 minutos/)
    assert.match(stdout, /Mis conexiones/)
    assert.deepEqual(requests, [{ path: '/api/local' }])
})

for (const [script, example] of [['install', 'claude mcp get tayka-grc'], ['codex', 'codex mcp list']]) {
    test(script + ' explica qué falta tras verificar el destino sin pedir permisos', async (t) => {
        const { requests, install } = await fixture(t)
        const { stderr, stdout } = await install(script, '--check')
        assert.match(stderr + stdout, /sin --check/)
        assert.ok((stderr + stdout).includes(example))
        assert.deepEqual(requests, [{ path: '/api/local' }])
    })
}

test('ChatGPT Desktop solicita permiso al enumerar herramientas y avisa al cliente tras el canje', linux, async (t) => {
    const { requests, origin, fake, scratch } = await fixture(t)
    const url = origin + '/asistencia-local?code=' + 'a'.repeat(32)
    fake('xdg-open', `[ "$1" = "${url}" ]`)
    fake('secret-tool', '[ "$1" = "store" ] || exit 1\nread -r token\n[ -n "$token" ]')
    const child = spawn(process.execPath, [serverPath, origin, 'chatgpt'], {
        env: { PATH: scratch },
        timeout: 12000,
    })
    let result = ''
    child.stdout.on('data', (chunk) => (result += chunk))
    child.stdin.end('{"id":1,"method":"tools/list"}\n')
    const [status] = await once(child, 'close')
    assert.equal(status, 0)
    assert.deepEqual(requests, [
        { path: '/api/local' },
        { path: '/api/local/device', body: { client: 'chatgpt' } },
        { path: '/api/local/token', body: { secret: 'b'.repeat(64) } },
    ])
    assert.deepEqual(result.trim().split('\n').map((line) => JSON.parse(line)), [
        { jsonrpc: '2.0', id: 1, result: { tools: [] } },
        { jsonrpc: '2.0', method: 'notifications/tools/list_changed' },
    ])
})

test('Codex comprueba el servidor sin necesitar una CLI instalada ni autorización', async (t) => {
    const { requests, install } = await fixture(t)
    await install('codex', '--check')
    assert.deepEqual(requests, [{ path: '/api/local' }])
})

test('Codex evita autorizar si la CLI no existe, devuelve datos inválidos o ya conoce el nombre', linux, async (t) => {
    const { requests, install, fake } = await fixture(t)
    await assert.rejects(install('codex'), /CLI de Codex/)
    fake('codex', 'echo "{}"')
    await assert.rejects(install('codex'), /CLI de Codex/)
    fake('codex', `echo '[{"name":"tayka-grc","env":{"TOKEN":"oculto"}}]'`)
    await assert.rejects(install('codex'), (error) => {
        assert.match(error.stderr, /tayka-grc ya/)
        assert.doesNotMatch(error.stderr, /oculto/)
        return true
    })
    assert.deepEqual(requests, Array(3).fill({ path: '/api/local' }))
})

test('Codex registra argumentos separados después de autorizar sin exponer credenciales', linux, async (t) => {
    const { requests, origin, install, fake, scratch } = await fixture(t)
    fake('codex', `if [ "$*" = "mcp list --json" ]; then echo '[]'; else printf '%s\\n' "$@" > "$TMP/args"; fi`)
    fake('xdg-open', 'exit 0')
    fake('secret-tool', 'read -r token\n[ "$1" = "store" ] && [ "$token" = "' + 'c'.repeat(64) + '" ]')
    const { stdout, stderr } = await install('codex')
    assert.deepEqual(requests, [
        { path: '/api/local' },
        { path: '/api/local/device', body: { client: 'codex' } },
        { path: '/api/local/token', body: { secret: 'b'.repeat(64) } },
    ])
    assert.doesNotMatch(stdout + stderr, /[abc]{32}/)
    const args = readFileSync(join(scratch, 'args'), 'utf8').trim().split('\n')
    assert.deepEqual(args, ['mcp', 'add', 'tayka-grc', '--', process.execPath, serverPath, origin, 'codex'])
})

test('los instaladores no muestran el contenido privado de respuestas incompatibles', async (t) => {
    const { install, requests } = await fixture(t, true)
    for (const client of ['chatgpt', 'codex']) {
        await assert.rejects(install(client), (error) => {
            assert.doesNotMatch(error.stderr, /respuesta privada/)
            assert.match(error.stderr, /incompatible/)
            return true
        })
    }
    assert.deepEqual(requests, Array(2).fill({ path: '/api/local' }))
})
