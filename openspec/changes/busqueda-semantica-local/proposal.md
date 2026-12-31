# Búsqueda semántica local

## Why

Una persona que pregunta cómo volver a operar tras una caída puede desconocer el título de un plan o las siglas que usa la organización. La búsqueda global debe poder relacionar expresiones con significado similar sin crear equivalencias a mano por cada consulta.

## What Changes

- Complementar la búsqueda existente con similitud semántica multilingüe para documentos y los títulos de los demás registros de la búsqueda global.
- Distinguir resultados por significado, mostrar el pasaje pertinente de un documento y conservar la prioridad de códigos y resultados directos.
- Ejecutar la inferencia dentro de la instalación, sin llamadas externas durante las consultas y con continuidad del buscador ante fallos.

## Capabilities

- `busqueda-semantica-local` incorpora similitud de significado en sugerencias y resultados completos.

## Impact

Laravel, Vue, servicio local de inferencia para Docker, manual y pruebas. Sin cambios de permisos ni nuevas credenciales.
