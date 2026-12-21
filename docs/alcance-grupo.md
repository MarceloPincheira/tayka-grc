# Declaración de alcance del grupo

En Tayka GRC hay una organización y un SGSI por instalación. La certificación se registra a nombre del grupo, incluso cuando lo compone una única sociedad.

| Registro | Qué determina |
| --- | --- |
| Empresas del grupo | Las sociedades del directorio, identificadas por razón social y país. |
| Declaración de alcance | El nombre del grupo, el texto del alcance y las sociedades incluidas en cada versión. |
| Certificado vigente | La última emisión externa registrada y dentro de sus fechas de validez. La lista de sociedades corresponde a la versión certificada. |
| Alcance de servicio | Los procesos, partes interesadas, necesidades, período y sociedades donde se realiza el seguimiento operativo. |
| Ficha personal | La sociedad contratante opcional. Las asignaciones, la cuenta y los permisos tienen su propia vigencia. |

## Primera declaración

1. Registra las razones sociales en [Organización → Empresas](http://localhost:8080/organizacion?tab=empresas).
2. Con permiso corporativo de gestión de controles, abre [Controles → Alcance del grupo](http://localhost:8080/controles?tab=grupo). Pulsa **Crear declaración**, escribe el nombre del grupo y describe el alcance del SGSI. Comprueba la lista y guarda la declaración. Para una única sociedad sigue estos mismos pasos.
3. Presenta la solicitud por el canal acordado con la certificadora. **Registrar solicitud de certificación** deja constancia en Tayka GRC. El envío es externo.
4. Una vez emitido, utiliza **Registrar certificado** e indica referencia, organismo certificador, fecha de emisión y último día de vigencia. La referencia y las fechas deben corresponder al documento recibido.

## Ampliar la certificación

Si un grupo incluye dos sociedades y aparece una tercera, registra primero su razón social. La declaración mostrará que todavía falta incluirla. En **Nueva versión**, revisa el texto y las sociedades anteriores, marca la tercera y guarda. Vuelve a tramitar la solicitud.

Durante la ampliación se muestran tres sociedades declaradas y dos cubiertas por el certificado, si sigue vigente. La cobertura cambia cuando el gestor registra la nueva emisión. Si el certificado vence antes, la pantalla indica que no hay certificado vigente. Un certificado anterior sustituido permanece en el historial. Cada versión preserva los nombres y países al guardar.

## Declaración de aplicabilidad y seguimiento

En **Marcos y alcances → Crear alcance** selecciona el grupo y su versión para registrar un servicio común. También puedes elegir una sociedad concreta. En **Aplicabilidad → Registrar aplicabilidad** selecciona el servicio, la edición del control, el cargo, la justificación y la fecha de revisión. La opción corporativa registra la decisión una sola vez y genera las celdas de seguimiento por sociedad. Cada sociedad mantiene sus evaluaciones, obligaciones, permisos y evidencias.

Una nueva versión del grupo conserva los alcances de servicio anteriores y sus decisiones. Para un servicio ya registrado, incorpora la nueva sociedad creando el alcance local de ese servicio y período y registrando la aplicabilidad correspondiente. Las evaluaciones y evidencias de las demás sociedades no se copian.

## Personas y cargos

En **Organización → Personas**, elige la razón social contratante si corresponde. Una persona contratada por una sociedad puede ejercer un cargo en varias, mediante asignaciones expresas. Un traslado conserva los cargos y exige revisar los permisos. La [guía de continuidad](continuidad-cargos.md) explica los relevos y las vacantes.

## Comprobaciones

El servidor restringe el historial y las operaciones a gestores corporativos. Rechaza solicitudes repetidas, versiones obsoletas y cambios parciales de perímetro. La bitácora conserva la identidad del actor. Estas comprobaciones cubren autorización e integridad en la [matriz local de seguridad](auditoria/seguridad.md), en particular OWASP A01, A08 y A09, MITRE ATT&CK T1078 y CIS 6, 8 y 16.

Las [pruebas de versión y certificación](../tests/Feature/Compliance/GroupDeclarationTest.php), [alcance por servicio](../tests/Feature/Compliance/GroupServiceTest.php) y [recorrido del grupo](../tests/browser/group-declarations.spec.ts) usan datos aislados. La validación de la autenticidad del certificado y la gestión ante la entidad certificadora siguen a cargo del grupo.
