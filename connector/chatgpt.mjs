import { fileURLToPath } from 'node:url'
import { destination, verify } from './client.mjs'

try {
    if (process.argv.length !== 3) throw new Error('Uso: node chatgpt.mjs <origen>')
    const origin = destination(process.argv[2])
    await verify(origin)
    const server = fileURLToPath(new URL('./server.mjs', import.meta.url))
    console.log(`Servidor verificado en ${origin}
Esta comprobación termina sin registrar el servidor. Conserva esta carpeta en su ubicación actual.

1. En ChatGPT Desktop abre Configuración → Plugins → MCPs.
ChatGPT Desktop y Codex comparten configuración en el mismo equipo. Si ya figura tayka-grc, comprueba el destino y pasa al paso 3.

2. Para un registro nuevo, elige Add y abre el formulario de MCP personalizado.

Name (nombre)
tayka-grc

Type (tipo)
STDIO

Command to launch (solo la ruta de Node)
${process.execPath}

Arguments (usa Add argument para cada línea adicional y conserva el orden)
${server}
${origin}
chatgpt

Deja vacíos Environment variables, Environment variable passthrough y Working directory.
Pulsa Save.

3. Reinicia el servidor en ChatGPT Desktop y consulta /mcp. Mantén abierta la aplicación.
Inicia una sola solicitud a la vez. Tienes 5 minutos para revisar el destino y autorizar en el navegador.
El proveedor del modelo puede recibir los datos que compartas.

4. Actualiza Asistencia local → Mis conexiones y comprueba que figure Activa.
Si la solicitud caduca, reinicia el servidor ya guardado y revisa la nueva solicitud.`)
} catch (error) {
    console.error(error instanceof TypeError ? 'Indica la URL HTTPS de Tayka GRC.' : error.message)
    process.exitCode = 1
}
