---
status: accepted
date: 2026-12-14
decision-makers: Erick Rodas
consulted: Docente de Arquitectura de Software (consigna del taller y batería CS)
informed: Compañeros del curso
---

# ADR-0005: El servidor es la autoridad de validación e integridad; el cliente valida solo para la experiencia

## Contexto y problema

Los módulos tienen reglas que dependen de datos vivos: un casillero ocupado no se asigna, un miembro
sin membresía vigente no entra, una venta no deja el stock negativo, un plan de dieta es único por
semana. Cualquier petición puede llegar sin pasar por el formulario (por ejemplo, con `curl`). Hay que
decidir dónde se valida cada regla y cómo se evita que la regla del cliente diverja de la del
servidor. Es la decisión «validación e integridad» de la batería (CS-005).

## Impulsores de la decisión

- Integridad: ninguna petición puede saltarse una regla, porque el cliente no es confiable.
- Experiencia: los errores obvios (campo vacío, texto demasiado largo) se avisan en el formulario.
- Coherencia: un solo lugar con los límites de cada campo.
- Seguridad: nada de SQL armado con datos del usuario ni funciones que ejecuten comandos.

## Opciones consideradas

1. Servidor autoritativo: cada módulo valida en una clase `*Rules` sin base de datos y probada con
   PHPUnit; la base refuerza con restricciones (`CHECK`, únicos parciales, claves foráneas); el
   cliente repite solo los límites sintácticos que lee de las constantes de esas clases.
2. Validar solo en el servidor, sin ninguna ayuda en el formulario.
3. Validar solo en el cliente con atributos HTML y JavaScript.

## Resultado de la decisión

Opción elegida: **opción 1**. El servidor valida todo en cada petición y responde 422 con el error
junto a cada campo. Las reglas que dependen del estado (stock, ocupación, vigencia) se comprueban en el
servidor y, cuando hay carrera posible, también en la base con una restricción o una actualización
condicional. El formulario usa `maxlength` y `required` tomados de las constantes de `*Rules`, nunca
números escritos en la vista. Todo acceso a datos usa sentencias preparadas. La opción 2 se descarta
porque degrada la experiencia; la opción 3, porque es una vulnerabilidad.

### Consecuencias

- Buena: la integridad no depende del cliente; un `curl` con datos malos recibe 422 y no cambia nada.
- Buena: las reglas se prueban sin base de datos y se escriben antes que el código.
- Mala: algunas reglas existen dos veces (en `*Rules` y en una restricción de la base) y deben
  mantenerse juntas.
- Neutra: los módulos del repositorio base validan en el controlador; cumplen la decisión, pero no
  tienen clase `*Rules`.

### Confirmación

Fitness functions en `tests/Architecture/Adr0005ServidorAutoridadTest.php`:

- cada clase `*Rules` tiene su archivo de pruebas;
- las acciones `store` y `update` validan en el servidor;
- las vistas no escriben límites propios (`maxlength` numérico);
- toda salida de las vistas es una sola llamada a `htmlspecialchars`;
- los modelos no usan `query()` ni `exec()` ni arman SQL con variables;
- ningún archivo usa `eval`, `exec`, `system`, `shell_exec`, `passthru`, `proc_open` ni `popen`.

En vivo, `scripts/auditar-adr.sh` hace de «cliente hostil»: envía cada `store` vacío con un token
válido y exige 422.

## Pros y contras de las opciones

### Servidor autoritativo con límites compartidos

- Bueno, porque combina seguridad y buena experiencia.
- Malo, porque obliga a disciplina: el límite vive en la constante y no en la vista.

### Solo en el servidor

- Bueno, porque hay una sola implementación.
- Malo, porque el usuario descubre errores triviales al enviar.

### Solo en el cliente

- Bueno, porque la respuesta es inmediata.
- Malo, porque cualquiera la salta: no es una opción de diseño, es una falla.

## Más información

- Relacionado con CS-005 de la batería y con el principio III de la constitución.
- Vistas 4+1 afectadas: lógica y datos.
- Revisar si aparece un cliente que no sea HTML; entonces publicar los límites como esquema.
- Revisión: autorrevisión con la lista §7.3; queda pendiente la revisión por un par.
- Uso de IA: redactado con apoyo de Claude (asistente de IA); la decisión y su responsabilidad son del
  autor.
