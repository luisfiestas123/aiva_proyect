# AIVA — Documento Maestro Fundacional del SaaS

**Tipo:** Especificación funcional, de producto y arquitectura  
**Edición:** Fundacional, redactada para entender AIVA y poder reconstruirlo desde cero  
**Fecha de corte documental:** 15 de octubre de 2026  
**Idioma:** Español  
**Propósito:** describir qué es AIVA, qué problema resuelve, cómo debería funcionar, cuáles son sus componentes, qué reglas gobiernan el sistema y qué documentación hace falta para construirlo, mantenerlo y operarlo.

> **Cómo leer este documento:** esto es la especificación de producto y arquitectura, no una prueba de que cada función está presente en el repositorio actual. Los estados de implementación citados al final proceden de informes y certificaciones recibidos. Antes de implementar una función, se debe comprobar su código, rutas, esquema y pruebas en el repositorio real.

---

## 1. AIVA en pocas palabras

**AIVA es una plataforma SaaS multiempresa de comercio conversacional que ayuda a pequeños negocios a atender clientes, mostrar su catálogo, recibir pedidos, verificar pagos y coordinar la operación —principalmente desde WhatsApp— utilizando automatización e inteligencia artificial bajo reglas de negocio controladas.**

AIVA busca que restaurantes, minimarkets, comercios, emprendedores y negocios con catálogos especializados puedan administrar sus ventas digitales sin necesitar un desarrollador para cada operación cotidiana.

La IA entiende las consultas y ayuda a encontrar respuestas. Las herramientas consultan el catálogo y los datos del negocio. El Core aplica las reglas, valida los permisos y ejecuta las operaciones autorizadas. La base de datos conserva los hechos. Los eventos dejan trazabilidad y la infraestructura sostiene el servicio.

AIVA no debe ser solamente un chatbot. Debe ser una plataforma comercial que conecta la conversación con un catálogo real, un pedido verificable y una operación trazable.

## 2. El problema que AIVA resuelve

Muchos negocios pequeños venden por WhatsApp o canales similares, pero gestionan manualmente las preguntas, los precios, las opciones, los pedidos, los pagos, el stock y la entrega. Esa operación manual puede producir respuestas inconsistentes, pedidos incompletos, errores de precio, pagos mal interpretados, pérdida de contexto y dificultad para medir resultados.

AIVA pretende reunir esa operación en un solo sistema:

- responder consultas usando información autorizada del negocio;
- mostrar productos, opciones, precios y disponibilidad desde fuentes controladas;
- guiar al cliente desde la consulta hasta el pedido;
- registrar y acompañar el pedido sin inventar estados;
- registrar y verificar la evidencia de pago mediante reglas explícitas;
- apoyar la preparación, despacho y atención humana;
- entregar métricas comerciales y operativas basadas en datos verificables;
- mantener separados los datos de cada negocio.

### 2.1 Propuesta de valor

**Para el negocio:** menos trabajo repetitivo, catálogo controlado, trazabilidad de pedidos, organización de pagos y operación, y visibilidad de resultados.

**Para el cliente final:** respuestas más rápidas, información consistente, menor fricción para comprar y claridad sobre el estado de su pedido.

**Para el operador de la plataforma:** capacidad de administrar múltiples negocios desde un SaaS común, con aislamiento por tenant, controles de acceso, configuración declarativa y observabilidad.

## 3. Usuarios y actores

| Actor | Responsabilidad principal |
|---|---|
| Cliente final | Consulta el catálogo, resuelve dudas, solicita productos y proporciona datos necesarios para un pedido o pago. |
| OWNER del negocio | Es la autoridad principal del tenant; administra su negocio y autoriza la delegación de funciones según la política de roles. |
| ADMIN del negocio | Administra las áreas permitidas del tenant, sin elevarse a OWNER ni crear privilegios equivalentes no autorizados. |
| MANAGER / OPERATOR | Ejecuta tareas operativas según los permisos concretos que tenga asignados. |
| AGENT | Atiende conversaciones o casos dentro del alcance autorizado. |
| EMPLOYEE / personal operativo | Consulta o ejecuta las funciones limitadas que el negocio le asigna. |
| SUPERADMIN de plataforma | Administra aspectos del SaaS y el ciclo de vida de los tenants mediante un plano de plataforma separado. No es un rol ordinario de tenant. |
| Soporte técnico / auditor | Diagnostica y audita bajo autorizaciones específicas; no debe recibir acceso global por conveniencia. |
| Agente de IA | Interpreta lenguaje y propone o explica; no es una autoridad transaccional ni de seguridad. |

Los nombres y niveles de algunos roles pueden variar en el código. La matriz de permisos efectiva debe derivarse del contrato actual y de pruebas; no basta con definir un rol en una interfaz.

## 4. Alcance del producto

### 4.1 Lo que AIVA debe hacer

1. **Gestionar tenants:** registrar negocios, mantener su configuración y controlar su estado operativo.
2. **Gestionar identidad y acceso:** autenticar usuarios, validar pertenencia a tenant y aplicar permisos por operación y recurso.
3. **Gestionar el perfil comercial:** nombre del negocio, canales, horarios, políticas, monedas, métodos de pago y configuración necesaria para atender ventas.
4. **Administrar catálogos:** productos, variantes, categorías, SKU, compatibilidad, opciones, precios publicados y estado de disponibilidad según fuentes autorizadas.
5. **Atender por canales:** recibir y responder conversaciones mediante integraciones autorizadas, con historial y correlación.
6. **Asistir la venta:** interpretar la intención, consultar herramientas y presentar opciones basadas en el catálogo transaccional.
7. **Gestionar pedidos:** crear y seguir pedidos mediante el flujo de dominio oficial, preservando estados y cantidades canónicos.
8. **Gestionar pagos:** registrar transacciones, evidencias, decisiones y reembolsos conforme a los contratos de pagos.
9. **Dar soporte a la operación:** preparar, entregar, escalar a una persona y registrar incidencias.
10. **Analizar el negocio:** ofrecer métricas de clientes, productos, inventario, finanzas y operaciones sin alterar los datos calculados.
11. **Administrar contenido multimodal:** vincular imágenes y evidencias con catálogos/versiones sin asumir que una imagen demuestra precio, stock o vendibilidad.
12. **Auditar:** permitir reconstruir quién hizo qué, bajo qué tenant, a través de qué operación y con qué resultado.

### 4.2 Lo que AIVA no debe hacer

- No dejar que un LLM invente precios, cantidades, estado de un pedido, pago aprobado, stock, compatibilidad o permisos.
- No permitir que el frontend sea la frontera de seguridad.
- No permitir que un usuario elija un tenant arbitrario por parámetro, encabezado o sesión residual.
- No ejecutar mutaciones sensibles directamente desde prompts ni SQL sugerido por el LLM.
- No mezclar perfiles CRM con identidad de comprador, ni valor de pedido con dinero cobrado.
- No presentar datos aproximados como métricas contractuales.
- No inferir timestamps, SLA, utilidad, costo o actividad comercial si no existe una autoridad de datos y un contrato definidos.
- No habilitar acciones autónomas que cambien pedidos, pagos o inventario sin el flujo Core autorizado.

---

## 5. Principio rector y jerarquía de verdad

El principio constitucional de AIVA es:

> **LLM proposes/explains → Tools consult → Core decides → DB guarantees → Events notify → Telemetry supervises.**

En español:

1. **LLM:** interpreta, propone y explica; reconoce incertidumbre.
2. **Tools:** consultan capacidades y datos autorizados; no crean autoridad por sí mismas.
3. **Core:** decide, valida permisos, aplica reglas de dominio y ejecuta mutaciones autorizadas.
4. **DB:** conserva la verdad persistida y aplica restricciones de integridad.
5. **Events:** comunican hechos ya producidos; no sustituyen el estado canónico.
6. **Infraestructura:** procesa colas, sirve solicitudes, administra almacenamiento, red y disponibilidad.
7. **Telemetry:** permite conocer resultados, errores, tiempos, seguridad y salud del sistema.

### 5.1 Tres niveles de información comercial

La arquitectura comercial debe distinguir como mínimo:

- **Source / evidencia:** documento original, fotografía, URL, captura, archivo o mensaje recibido.
- **Knowledge / candidato:** información extraída o interpretada a partir de la fuente, pendiente de validación cuando corresponda.
- **Transactional Truth / verdad transaccional:** producto publicado, precio autorizado, inventario bajo la autoridad contratada, pedido, pago y demás hechos reconocidos por el Core.

Una imagen o un documento puede ayudar a descubrir un producto; no lo publica automáticamente ni autoriza una venta. Solo las fuentes transaccionales publicadas y autorizadas controlan las operaciones comerciales.

## 6. Arquitectura funcional de alto nivel

AIVA se organiza como una aplicación SaaS modular con un Core horizontal y capacidades de comercio conectadas a los canales.

```text
Cliente final / negocio / operador de plataforma
                    │
                    ▼
          Canales e interfaces
   WhatsApp · Web · Dashboard · API
                    │
                    ▼
       Identidad y Tenant Context
                    │
                    ▼
         Core de autorización
   políticas · permisos · estado tenant
                    │
                    ▼
      Aplicación / Tool Gateway
                    │
        ┌───────────┼───────────┐
        ▼           ▼           ▼
     Catálogo     Pedidos     Pagos
        │           │           │
        ├───────────┼───────────┤
        ▼           ▼           ▼
    Inventario     CRM      Operaciones
        │           │           │
        └───────────┼───────────┘
                    ▼
        Intelligence (solo lectura)
                    │
                    ▼
        Eventos · Auditoría · Telemetría
                    │
                    ▼
       DB · Cache · Colas · Almacenamiento
```

Este diagrama expresa la responsabilidad prevista. No garantiza que todos los enlaces estén correctamente implementados en el checkout actual.

### 6.1 Separación de capas

- **Core:** invariantes, contexto de tenant, autorización y autoridad de dominio.
- **Application:** casos de uso que coordinan reglas y servicios de dominio.
- **Modules:** capacidades comerciales delimitadas: catálogo, pedidos, pagos, mensajería, CRM, inventario, Intelligence, etc.
- **Shared / Infrastructure:** integración externa, persistencia, colas, cache, eventos, observabilidad, almacenamiento y utilidades compartidas.
- **Interface / Transport:** HTTP, web, API, WhatsApp y otros canales. Deben traducir solicitudes a casos de uso; no convertirse en otra autoridad de negocio.

Dependencias y nombres exactos de namespaces deben confirmarse en el repositorio antes de crear o mover clases.

## 7. Módulos del SaaS

### 7.1 Core y Tenant

Responsable de identidad del tenant, contexto, estado operativo, aislamiento, políticas compartidas, permisos, auditoría y contratos que otros módulos no deben reinterpretar.

Requisitos:

- contexto de tenant verificado antes de consultar datos comerciales;
- pertenencia y autorización por separado;
- estado del tenant verificado para las operaciones protegidas;
- no usar fallbacks a tenant IDs literales;
- denegar por defecto ante contexto ausente, inválido o ambiguo;
- diferenciar administración de plataforma y administración del negocio.

### 7.2 Identity & Access Management

Responsable de usuarios, sesiones, roles, permisos y mecanismos de recuperación.

Requisitos:

- autenticación por mecanismos conocidos y configurados;
- separación entre usuarios de tenant y usuarios de plataforma cuando el contrato así lo define;
- tokens de recuperación seguros, de un solo uso y con expiración;
- autorización comprobada en backend por cada operación sensible;
- impedir autoelevación, asignación no autorizada de roles y manipulación del actor;
- registrar acciones administrativas cuando el contrato de auditoría lo permita.

### 7.3 Business / configuración comercial

Permite configurar los datos necesarios para que cada negocio opere: perfil, moneda, horarios, políticas comerciales, métodos de pago y configuración de los canales. Los campos y pantallas exactos dependen de la implementación vigente; no deben inventarse defaults que cambien el comportamiento contractual.

### 7.4 Catalog & Commerce

Gestiona catálogo, categorías, SKU, variantes y datos comerciales publicados.

Debe mantener una frontera entre:

- datos identificativos del producto;
- precio autorizado y sus reglas;
- variantes y opciones;
- metadatos de compatibilidad, color, talla o modelo cuando aplique;
- disponibilidad e inventario según la autoridad acordada;
- evidencias o conocimiento aún no aprobado.

El precio efectivo de una variante se ha descrito como `price_override` cuando existe; de lo contrario, `base_price`. Verificar el accessor y contrato del repositorio real antes de modificar precios o cálculos.

### 7.5 Messaging / WhatsApp Inbox

Responsable de recibir mensajes, mantener el historial de conversación, correlacionar solicitudes, responder mediante las reglas de IA y permitir transferencia a un operador humano.

Requisitos:

- vincular el canal al tenant correcto;
- rechazar o poner en cuarentena mensajes cuando no se resuelva la identidad del tenant;
- no usar un tenant conocido, como Wallpa, como fallback;
- usar locking/concurrencia donde se haya contratado para evitar bindings duplicados;
- registrar eventos y correlación;
- mantener clara la diferencia entre mensaje recibido y operación comercial ejecutada.

Los detalles concretos del proveedor WhatsApp, librerías y sesiones deben confirmarse en el repositorio y la configuración actual.

### 7.6 AI / conversación comercial

Interpreta la consulta, conserva el contexto conversacional permitido y solicita información a las herramientas de AIVA. Su respuesta debe basarse en resultados reales de herramientas y fuentes autorizadas.

No debe:

- calcular o inventar precios transaccionales;
- confirmar un pedido si el Core no lo confirma;
- declarar un pago aprobado por interpretar una imagen;
- garantizar disponibilidad a partir de la memoria visual;
- cambiar roles, estados, stock o pagos por una orden en lenguaje natural;
- generar SQL libre para consultar o modificar producción.

La disponibilidad de modelos y proveedores es una configuración que puede cambiar. No codificar modelos ni secretos sin inspeccionar adaptadores y configuración.

### 7.7 Orders

Responsable de la entidad de pedido, sus líneas/snapshots, cantidades, totales comerciales, estado comercial, fulfillment, cancelación y eventos.

El motor `OrderStateMachineEngine` fue declarado autoridad única de transiciones. No crear máquinas de estado paralelas dentro de AI, Intelligence o controladores.

### 7.8 Payments

Responsable de transacciones de pago, estado de aprobación, método, evidencia, alocaciones, webhooks y reembolsos conforme al contrato implementado.

Reglas centrales:

- evidencia de pago no es el mismo hecho que pago aprobado;
- un webhook repetido o varias evidencias para un pago no deben multiplicar la recaudación;
- `orders.total_amount` no equivale a dinero cobrado;
- solo la autoridad de pagos y las decisiones Core pueden fijar el estado financiero;
- las métricas no aprueban pagos.

### 7.9 Inventory

Debe representar disponibilidad y cambios de stock bajo una autoridad transaccional única acordada por el Core. La documentación histórica muestra coexistencia de `inventory_stocks`, `inventory_movements`, `daily_stocks`, `stock_reservations`, `products.stock` y `product_variants.stock`, con diferencias de uso.

**Decisión de diseño imprescindible:** no asumir que la existencia de varias tablas implica una sola autoridad de inventario operativa. Antes de utilizar inventario para prometer ventas, reservar, descontar o restaurar stock, auditar el flujo real de Core y ratificar qué sistema escribe la verdad transaccional.

Intelligence P6 reportó una jerarquía analítica y la fórmula `available_stock = current_stock - reserved_stock`, pero esa certificación es read-only y no reemplaza el contrato transaccional de inventario del Core.

### 7.10 CRM / Customer 360

Gestiona el perfil CRM de contactos y expone analítica observacional sobre pedidos. Un registro CRM no equivale automáticamente a identidad de comprador, cliente activo o comprador recurrente. Las métricas deben preservar la semántica exacta de sus fuentes.

### 7.11 Multimodal Commercial Intelligence / memoria visual

Administra evidencias visuales de catálogos y referencias comerciales con contexto/versionado. La imagen puede identificar visualmente un producto, pero no reemplaza SKU, precio, stock, compatibilidad ni estado de publicación.

Estados visuales reportados:

- `MATCH`
- `PARTIAL_MATCH`
- `VISUAL_ONLY`
- `CONFLICT`
- `UNRESOLVED`

Prioridad de resolución reportada: asset exacto > evidencia dedicada > relacionada > región general > general. Los flujos Vision/OCR normales del chat comercial se declararon prohibidos; las evidencias deben pasar por rutas estructuradas.

### 7.12 Intelligence / Analytics

Proporciona métricas y explicaciones de solo lectura para ventas, clientes, productos, inventario, finanzas y operación. Su contrato de detalle se desarrolla en la sección 12.

### 7.13 Operations Center

Presenta la cola de pedidos, preparación, estado de fulfillment, atención humana y actividades operativas permitidas. Debe reflejar los estados canónicos del Core, no mantener una máquina de estados alternativa en la interfaz.

### 7.14 System, audit, telemetry y configuración de plataforma

Responsable de logs, correlación, colas, salud, mantenimiento, administración de tenants y controles de plataforma. Los endpoints de desarrollo y mantenimiento deben separarse de los endpoints públicos de la aplicación y no deben ejecutar DDL por HTTP.

---

## 8. Flujos de negocio de extremo a extremo

### 8.1 Alta y configuración de un negocio

1. El negocio se registra o es creado mediante el proceso de onboarding autorizado.
2. Se crea/identifica el tenant y se asigna una identidad autorizada.
3. Se configura perfil, canal, catálogo, políticas comerciales, moneda y métodos de pago.
4. Se valida que el tenant esté activo y que los usuarios solo operen dentro de sus permisos.
5. Se verifica el flujo básico de consultas antes de habilitar operación comercial.

La política completa de suscripción, facturación del SaaS, límites por plan y cobro recurrente no está suficientemente ratificada en el contexto disponible. No inventar precios ni niveles comerciales en el código.

### 8.2 Ingesta y publicación de catálogo

1. Se recibe una fuente: texto, archivo, menú, imagen o URL.
2. Se conserva la evidencia original y su procedencia.
3. La extracción produce candidatos estructurados.
4. Se resuelven coincidencias, conflictos, variantes, SKU y atributos.
5. Un actor autorizado revisa/aprueba cuando corresponde.
6. El producto publicado se convierte en verdad transaccional para consultas y ventas.
7. Las referencias visuales se vinculan al producto y a la versión de catálogo apropiada.

Nunca publicar automáticamente un precio o producto solo porque lo proponga un LLM o aparezca en una fotografía.

### 8.3 Consulta comercial y recomendación

1. El mensaje se recibe por el canal.
2. Se determina el tenant y la conversación autorizados.
3. El LLM interpreta la intención, sin asumir hechos.
4. Las herramientas consultan catálogo y configuración vigente.
5. El Core comprueba precio, disponibilidad, reglas y permisos que correspondan.
6. La respuesta explica opciones comprobadas o señala lo que no se puede confirmar.

### 8.4 Creación y ciclo de vida de un pedido

1. Se reúnen los datos mínimos para una orden.
2. El Core valida los artículos, cantidades, precio y las reglas del negocio.
3. Se registra el pedido y sus snapshots comerciales.
4. Las transiciones se realizan por el motor oficial de estados.
5. Se registra la actividad relevante para trazabilidad.
6. La operación de preparación/entrega actualiza únicamente los estados que el contrato permite.
7. Intelligence lee los hechos persistidos sin mutarlos.

### 8.5 Pago y evidencia

1. El pago se inicia por un método admitido.
2. La evidencia recibida (si existe) se almacena y valida como evidencia, no como aprobación automática.
3. El flujo autorizado comprueba el pago, idempotencia, monto, pedido, tenant y fuente.
4. El Core decide el estado financiero y registra el hecho canónico.
5. Los reembolsos siguen la autoridad formal definida.
6. Intelligence calcula cobros y reembolsos desde esas fuentes, sin sumar duplicados ni confundir ventas con dinero recibido.

### 8.6 Escalamiento a una persona

Cuando la información sea ambigua, el cliente lo solicite, haya un conflicto o una política así lo requiera, la conversación debe poder transferirse a un operador humano. La transferencia de atención no implica completar, cancelar o pagar un pedido. El estado de atención y el estado comercial del pedido son dimensiones separadas.

---

## 9. Identidad, multi-tenancy y seguridad

### 9.1 Modelo de aislamiento

AIVA es multi-tenant con base de datos/esquema compartidos y aislamiento lógico por `tenant_id`, según el contrato reportado. Toda consulta o mutación comercial debe trabajar dentro de un contexto de tenant validado. UUID binario se reportó como estándar arquitectónico para identificadores aplicables; confirmar el esquema real por tabla.

### 9.2 Decisiones que deben ocurrir en backend

Para cada operación protegida, verificar según corresponda:

1. identidad autenticada;
2. guard/modelo correctos;
3. pertenencia vigente al tenant;
4. tenant con estado operativo permitido;
5. permiso efectivo para la acción;
6. alcance y propiedad del recurso;
7. validez del estado del dominio y precondiciones de la mutación.

No mezclar estas comprobaciones ni aceptar una como sustituto de las otras.

### 9.3 Fail-closed

Ante identidad, tenant, rol, permiso, relación, recurso o estado ausente, ambiguo o inválido, la operación protegida debe denegarse. Nunca debe concederse acceso por autenticación genérica, errores de consulta, valores predeterminados, IDs literales, URL administrativas o fallback a un usuario fijo.

### 9.4 Ciclo de vida del tenant

La política objetivo reportada:

- `ACTIVE`: el usuario puede operar según pertenencia y permisos.
- `SUSPENDED`: operaciones comerciales ordinarias denegadas; plataforma puede gestionar la suspensión por rutas administrativas expresamente autorizadas.
- `ARCHIVED`: plano operativo denegado; mantenimiento administrativo explícito según contrato.
- ausente/desconocido/inválido: denegación para operaciones protegidas.

El middleware de estado de tenant se reportó corregido en R4-04, pero debe confirmarse en el repositorio que realmente se despliegue.

### 9.5 Roles de tenant frente a plataforma

OWNER/ADMIN/roles operativos pertenecen al plano de tenant. SUPERADMIN corresponde al plano de plataforma. El prefijo de ruta o nombre del controlador no constituye prueba de privilegio. El acceso de plataforma no debe propagarse automáticamente a una sesión del plano de tenant.

### 9.6 Seguridad de endpoints

Toda mutación HTTP debe contar con autenticación o autenticidad específica del protocolo (por ejemplo, firma de webhook), permiso y alcance adecuados. Las operaciones DDL, migraciones y reconstrucciones de esquema no deben exponerse como acciones HTTP normales.

---

## 10. Stack técnico y despliegue

### 10.1 Stack de referencia

| Área | Estándar o elección reportada |
|---|---|
| Backend | Laravel 11 / PHP 8.2+ |
| PHP de producción objetivo | PHP 8.3 FPM |
| Base de datos | MySQL 8.0; PostgreSQL fue descartado para este proyecto |
| Cache/colas | Redis 7 según arquitectura objetivo; verificar uso concreto en el repo |
| Servidor web | NGINX |
| Sistema operativo de producción objetivo | Ubuntu 24.04 |
| Procesamiento en segundo plano | Supervisor y workers configurados conforme a los jobs reales |
| Interfaz existente | Blade, Tailwind CSS y JavaScript vanilla |
| Pruebas | PHPUnit/Pest según las dependencias y comandos reales del repositorio |
| API/auth | Laravel HTTP/API; Sanctum reportado para parte del plano API |

Esta tabla describe el stack de referencia, no una certificación de infraestructura productiva desplegada.

### 10.2 Entornos

Separar al menos:

- local/desarrollo;
- pruebas automatizadas con base de datos desechable;
- staging/preproducción;
- producción.

No compartir credenciales, tokens, sesiones de WhatsApp, cachés ni bases de datos entre entornos. Las herramientas de desarrollo que mutan datos deben quedar deshabilitadas en entornos desplegados salvo autorización formal específica.

### 10.3 Configuración y secretos

- Usar variables de entorno y gestor de secretos según el entorno.
- No versionar `.env`, contraseñas reales, tokens de proveedores o claves privadas.
- No exponer secretos en logs, reportes, excepciones o commits.
- Rotar credenciales de seeders o de ejemplo si todavía existen credenciales conocidas.
- Validar que los servicios usen la configuración del entorno y no fallback a una identidad o tenant fijo.

### 10.4 Operación de producción

El plan productivo deberá documentar como mínimo:

- instalación reproducible;
- ejecución controlada de migraciones;
- workers y colas;
- cache y sesiones;
- HTTPS, cabeceras, CORS y rate limiting;
- backups y pruebas reales de restauración;
- logs estructurados, correlación y alertas;
- despliegue/reversión;
- respuesta a incidentes;
- revisión de secretos y permisos.

No declarar `PRODUCTION DEPLOYED` sin pruebas ejecutadas contra infraestructura real y evidencia de salud, seguridad y recuperación.

---

## 11. Modelo conceptual de datos

La lista siguiente es conceptual; los nombres y relaciones exactos deben comprobarse en migrations, modelos y esquema real.

| Entidad conceptual | Función |
|---|---|
| Tenant | Negocio, estado, configuración e identidad de aislamiento. |
| User / PlatformUser | Identidades de usuarios del negocio y del plano de plataforma, según guards. |
| Role / Permission / role_user | Autorización basada en roles, permisos y pertenencia al tenant. |
| Product / Category / ProductVariant | Catálogo publicado, categorías, variantes, SKU y precio efectivo. |
| Catalog version / raw evidence / canonical catalog | Evidencia y proceso de ingesta, resolución y publicación cuando esté implementado. |
| Commercial media / visual references | Recursos visuales vinculados a catálogo y sus versiones. |
| Conversation / Message / MessageEvent | Hilo conversacional, mensajes y trazabilidad de mensajería. |
| Order / OrderItem | Pedido y snapshots históricos de líneas y precio comercial. |
| OrderEvent | Hechos/eventos del ciclo de vida del pedido. |
| Payment / PaymentAllocation / PaymentEvidence / WebhookReceipt | Pago canónico, distribución de montos, evidencia técnica y recepción de eventos externos. |
| Refund | Reembolso procesado según autoridad financiera. |
| Customer | Perfil o contacto CRM; no equivale automáticamente a comprador. |
| InventoryStock / InventoryMovement / DailyStock / StockReservation | Representaciones históricamente detectadas para stock y movimientos; requieren confirmar la autoridad transaccional única. |
| AuditLog | Trazabilidad de acciones administrativas y sensibles. |
| Intelligence metric definitions / calculations | Contrato de métricas y ejecución analítica sin mutaciones comerciales. |

### 11.1 Integridad de los datos

- Cada dato comercial debe quedar limitado al tenant adecuado.
- Las claves foráneas y restricciones de unicidad deben reflejar el contrato real.
- Los estados de pedido/pago/fulfillment deben usar el conjunto de valores autorizado.
- Los snapshots históricos deben preservarse cuando precio o catálogo cambien posteriormente.
- La idempotencia debe proteger pagos y webhooks contra duplicados.
- El catálogo de métricas no debe consultar fuentes no ratificadas ni aplicar joins que multipliquen filas.

### 11.2 Estado del esquema

La documentación histórica informa que el esquema no era plenamente reconstruible y que `canonical_catalogs` era un bloqueo para R1 en auditorías anteriores. No se debe considerar resuelto sin una verificación actual de migrations, esquema desde cero y datos/fixtures necesarios.

---

## 12. AIVA Intelligence — contrato conocido más reciente

### 12.1 Propósito

Intelligence transforma los hechos persistidos en métricas deterministas y explicables para ayudar al negocio a comprender ventas, clientes, productos, inventario, finanzas y operaciones. Es una capa analítica de lectura; no ejecuta transacciones ni decide estados del Core.

### 12.2 Fundación técnica

Los reportes describen una fundación compartida con:

- `MetricRegistry`: catálogo explícito de métricas soportadas;
- `MetricEngine`: ejecución de calculadores registrados;
- `TimePeriod`: periodo temporal y límites UTC conforme al contrato;
- `TenantContext`: contexto de tenant resuelto y obligatorio;
- DTOs tipados de salida y procedencia del cálculo, donde corresponda.

La implementación real y las firmas deben cotejarse con el repositorio.

### 12.3 Reglas comunes de Intelligence

1. Métricas deterministas, no generadas libremente por el LLM.
2. Consultas tenant-scoped y fail-closed.
3. Cero mutaciones de tablas comerciales durante el cálculo.
4. No inventar fuentes, estados, fechas, monedas ni valores.
5. No confundir precio con costo, valor comercial con recaudación ni evidencia técnica con pago aprobado.
6. No unir tablas si el join multiplica la entidad contada o cambia el significado de la métrica.
7. No exponer métricas fuera del `MetricRegistry` contractual.
8. Una métrica `DEFERRED` o `NOT_SUPPORTED` no puede aproximarse silenciosamente.

### 12.4 Foundation & Sales Intelligence

El propósito de la fundación es proporcionar el contrato compartido para métricas: tenant, periodo, filtros validados, registry, engine y estructura de respuestas. Los resultados históricos reportaron la Foundation certificada el 29-09-2026. La lista completa de métricas debe obtenerse del certificado de Foundation y el `MetricRegistry` real; no reconstruirla por conjetura.

### 12.5 P4 — Customer 360

Conceptos semánticos conocidos:

| Métrica/concepto | Fuente indicada | Significado válido |
|---|---|---|
| `registered_customers` | `COUNT(customers.id)` scoped por tenant | Filas registradas en CRM. |
| `buyer_identities` | `COUNT(DISTINCT orders.customer_phone_canonical)` no nulo/no vacío | Identidades telefónicas observadas en pedidos. |
| `buyer_identities_with_non_cancelled_orders` | Identidades canónicas con pedido cuyo estado no es `CANCELLED` | Identidades observadas en pedidos no cancelados; no significa “cliente activo”. |
| `repeat_buyer_identities_by_non_cancelled_orders` | Identidad canónica con al menos dos pedidos no cancelados | Repetición observada por el criterio exacto; no equivale automáticamente a lealtad o retención. |
| `customer_order_value` | `SUM(orders.total_amount)` para pedidos no cancelados atribuidos | Valor comercial observado, no cobro. |
| `customer_product_revenue` | `SUM(order_items.subtotal)` en pedidos no cancelados | Valor histórico de líneas, según snapshots. |

El addendum semántico corrigió la etiqueta `OBSERVED_ACTIVE_BUYER_IDENTITIES` a `OBSERVED_BUYER_IDENTITIES_WITH_NON_CANCELLED_ORDERS`. La palabra `ACTIVE` no debe reintroducirse como etiqueta de cliente sin un contrato explícito.

### 12.6 P5 — Product Intelligence

Distinciones conocidas:

- `products_count`: cuenta el catálogo actual no eliminado (`deleted_at IS NULL`, según el reporte fuente).
- `product_category_current`: distribución de catálogo actual por categoría, no reconstrucción de categorías históricas de ventas.
- `product_revenue`: usa `order_items.subtotal` para líneas históricas en pedidos no cancelados; no usa el precio actual `products.base_price`.
- Si `order_items.product_id` es `NULL`, la identidad histórica debe conservarse como no resuelta, no adivinarse a partir de nombres o precios.

El DTO de productos descrito por los informes incluye resumen de catálogo, facturación histórica por líneas, desglose de categoría actual, productos destacados, estado de eliminación/identidad, periodo, zona horaria, moneda y procedencia.

### 12.7 P6 — Inventory Intelligence

Reglas analíticas reportadas:

- fuentes observadas: `inventory_stocks` (`current_stock`, `reserved_stock`, `minimum_stock`), `products.stock` y `product_variants.stock`;
- disponibilidad reportada: `available_stock = current_stock - reserved_stock` cuando existe stock detallado;
- estado `OUT_OF_STOCK` cuando la disponibilidad es `<= 0`;
- estado `LOW_STOCK` cuando `minimum_stock > 0` y disponibilidad `<= minimum_stock`;
- agregaciones con preagregación para evitar multiplicación cartesiana;
- desglose por variantes separado del stock del producto padre;
- métricas `inventory.value` y `inventory.turnover` diferidas por ausencia de autoridad de costo unitario/COGS.

**Límite crucial:** el certificado de Intelligence P6 acredita, según su informe, cálculos analíticos read-only. Una auditoría anterior de Core encontró subsistemas de inventario desconectados y declaró que faltaba un contrato operacional único de inventario. Antes de utilizar cualquier cálculo para autorizar ventas, reservas, descuentos o restauraciones de stock, se debe ratificar la autoridad transaccional del Core. La certificación analítica no la sustituye.

### 12.8 P7 — Financial Intelligence

Autoridades descritas por la certificación:

- `payments.amount` para pagos con `status = 'APPROVED'`;
- `payment_allocations.allocated_amount` para alocaciones aplicadas sin doble conteo;
- `orders.payment_status` para el estado financiero operativo decidido por Core;
- `refunds.amount`, con `status = 'PROCESSED'`, para reembolsos;
- `tenants.currency` para moneda validada.

Métricas financieras reportadas:

- `financial.paid_orders`;
- `financial.partially_paid_orders`;
- `financial.unpaid_orders`;
- `financial.collected_revenue`;
- `financial.payment_count`;
- `financial.average_payment`;
- `financial.payment_methods`;
- `financial.payment_method_share`;
- `financial.refunds`;
- `financial.refunded_amount`;
- `financial.net_collected`.

Reglas:

- `orders.total_amount` representa valor comercial de pedido, no dinero cobrado.
- Los pagos se deduplican como transacciones canónicas, no por cantidad de evidencias o webhooks.
- La recaudación neta se reportó como `max(0, collected - refunded)`.
- `financial.cogs`, `financial.profit` y `financial.margin` están formalmente diferidas por ausencia de una autoridad de costo/COGS.
- Intelligence no aprueba pagos ni altera `orders.payment_status`.

### 12.9 P8 — Operations Intelligence: certificación semántica final

**Referencia final conocida:** `AIVA-INTELLIGENCE-P8-OPERATIONS-INTELLIGENCE-CERT-02`, 1 de octubre de 2026, `CERTIFIED & FROZEN`, read-only/analytical. La versión CERT-02 complementa y ratifica CERT-01.

Estados canónicos reportados:

- **Pedido:** `NEW`, `PENDING_CONFIRMATION`, `AWAITING_PAYMENT`, `CONFIRMED`, `COMPLETED`, `CANCELLED`.
- **Fulfillment:** `PENDING`, `PREPARING`, `READY`, `OUT_FOR_DELIVERY`, `DELIVERED`, `CANCELLED`.
- **Pago:** `PENDING`, `PARTIALLY_PAID`, `PAID`, `FAILED`, `REFUNDED`.
- **Atención:** `AI_ACTIVE`, `HUMAN_HANDOVER`, `WAITING_CUSTOMER`, `WAITING_BUSINESS`, `RESOLVED`.

`RESOLVED` es estado de la conversación/atención; no significa que el pedido físico esté entregado o completado.

#### Métricas P8 implementadas y ratificadas

| Métrica | Semántica congelada |
|---|---|
| `operations.orders_count` | Conteo de pedidos cuya fecha canónica `orders.created_at` pertenece al periodo. |
| `operations.orders_by_status` | Distribución del estado comercial actualmente persistido para la cohorte de pedidos creados en el periodo. |
| `operations.orders_by_fulfillment_status` | Distribución del fulfillment actualmente persistido para la cohorte de pedidos creados en el periodo. |
| `operations.order_pipeline` | Vista consolidada de los estados operativos actuales para la cohorte de pedidos creados en el periodo. |
| `operations.cancelled_orders` | Cancelaciones que ocurrieron en el periodo según `orders.cancelled_at`. |
| `operations.cancellation_rate` | Tasa de pedidos de la cohorte creada en el periodo cuyo estado actual es `CANCELLED`, dividida por todos los pedidos creados en esa cohorte. |
| `operations.cancellation_reasons` | Motivos y atribuciones de cancelaciones ocurridas en el periodo, filtradas por `cancelled_at`, con `cancellation_reason`, `cancelled_by` y `cancellation_channel`. |

**No mezclar universos temporales:** los primeros cuatro indicadores usan `created_at` para definir la cohorte y leen el estado actual. No significan que los pedidos hayan transitado a ese estado durante el periodo. Las métricas de actividad de cancelación usan `cancelled_at`. La tasa de cancelación usa la cohorte de creación y su denominador, no “cancelaciones del periodo / pedidos creados en el periodo”.

El informe final ratificó el modelo de tasa de cancelación como:

`cancelled orders currently in cohort / all orders created in cohort × 100`

con valor `0.00%` si no hay denominador.

#### Métricas formalmente diferidas

No implementar sin que el Core ratifique los datos y la regla de negocio necesarios:

- `operations.avg_completion_time` — falta `completed_at`;
- `operations.avg_preparation_time` — falta `prepared_at`;
- `operations.avg_fulfillment_time` — falta `delivered_at`;
- `operations.completed_orders` por periodo de finalización — falta timestamp canónico de finalización;
- `operations.fulfilled_orders` por periodo de entrega — falta timestamp canónico de entrega;
- `operations.order_aging` — falta `state_entered_at`;
- `operations.orders_aging_by_status` — el historial de `order_events` era incompleto en el snapshot auditado;
- `operations.sla_compliance` y `operations.sla_breaches` — faltan definiciones y umbrales SLA canónicos.

`orders.updated_at` no sustituye los timestamps específicos: cambia por modificaciones no relacionadas con un estado.

#### Garantías P8 reportadas

- Consultas en la tabla raíz `orders` para las métricas P8, sin joins a `order_items`, `payments` o `customers` que multipliquen registros.
- Filtros por `tenant_id` y periodos resueltos mediante `TimePeriod`.
- Reutilización de `MetricRegistry` y `MetricEngine`.
- Solo lectura: cero mutaciones comerciales en las pruebas declaradas.
- `CERT-01` reportó 18 pruebas P8 / 65 assertions; `CERT-02` reportó una suite P8 revisada con 24 pruebas / 95 assertions y suite consolidada de Intelligence de 150 pruebas / 756 assertions, todas aprobadas en aquel entorno.

Estos resultados no se deben presentar como la suite de seguridad global del proyecto. Las pruebas de Intelligence fueron certificadas por separado; las pruebas globales R4 en el workspace de auditoría mantenían fallos preexistentes.

### 12.10 Formato de respuesta analítica deseable

Una respuesta de Intelligence debe incluir, según el contrato vigente:

- resultado numérico o distribución;
- periodo interpretado explícitamente;
- moneda y zona horaria cuando correspondan;
- tenant al que pertenece la consulta, sin revelar información ajena;
- procedencia/cálculo autorizado;
- límites, datos ausentes o métricas diferidas cuando afecten la respuesta.

No inventar un valor cuando una métrica no existe en el registry, el periodo no es válido, faltan datos necesarios o la autoridad no está contratada.

---

## 13. Multimedia, catálogos visuales y evidencias

### 13.1 Regla de evidencia visual

Una imagen puede contener evidencia sobre apariencia, modelo, color, talla o composición, pero la imagen no establece por sí sola el precio, el stock, la compatibilidad exacta, la publicación ni la autorización de venta. Estos datos necesitan fuentes transaccionales y reglas explícitas.

### 13.2 Ingesta segura

El flujo debe:

1. conservar la fuente original y su hash/procedencia cuando corresponde;
2. extraer candidatos estructurados por la ruta de ingesta autorizada;
3. reconocer conflictos y ambigüedades;
4. mantener candidatos como pendientes de aprobación cuando proceda;
5. vincular media al producto y versión de catálogo correctos;
6. impedir que el runtime normal del chat realice OCR/Vision no contratado;
7. exponer al LLM solo los resultados de resolución aprobados para esa solicitud.

### 13.3 Evidencia de pago

Yape/Plin, transferencias, POS, factura/boleta, imagen de comprobante o OCR son tipos de evidencia que pueden apoyar una revisión. La evidencia no es equivalente al pago aprobado. La aprobación sigue la autoridad de Payments/Core, con controles de integridad, deduplicación e idempotencia.

### 13.4 Productos con variantes o compatibilidad

Para moda, repuestos y carenados, el catálogo debe poder representar atributos específicos cuando el contrato de producto lo requiera: SKU, categoría, modelo, años compatibles, material, color, talla/variante y precio. La IA puede ayudar a resolver una consulta, pero debe apoyarse en la ficha publicada; no puede adivinar compatibilidad o disponibilidad.

---

## 14. API, eventos e integraciones

### 14.1 API

La API debe separar:

- endpoints públicos con contrato explícito;
- operaciones de tenant autenticadas y autorizadas;
- endpoints de plataforma con guard/permiso de plataforma;
- webhooks autenticados por el mecanismo correspondiente;
- diagnóstico de solo lectura;
- comandos/mantenimiento que no deben exponerse a HTTP.

Cada endpoint debe documentar método, propósito, esquema de entrada/salida, guard y middleware, permiso, tenant context, estados válidos, errores, idempotencia y eventos producidos. No se inventan aquí rutas y esquemas de JSON que no están disponibles en el contrato fuente.

### 14.2 Eventos

Los eventos comunican hechos ya ocurridos. `order_events` se reportó como autoridad de trazabilidad de eventos de pedido, y `message_events` como trazabilidad de mensajería/handover. Los eventos no sustituyen la fuente canónica de estado de pedido o pago.

### 14.3 Integraciones externas

Los conectores de mensajería, pagos, modelos de IA, almacenamiento y proveedores deben tener adaptadores que encapsulen autenticación, formatos, reintentos, límites, timeout, manejo de fallos, correlación e idempotencia. El catálogo actual de proveedores debe verificarse en configuración; no asumir que una integración histórica sigue activa.

---

## 15. Requisitos no funcionales

### Seguridad

- autorización en backend;
- fail-closed;
- separación tenant/plataforma;
- secretos fuera de Git;
- no mutaciones por LLM;
- rutas de mantenimiento controladas;
- protección ante repetición de webhooks y cambios de rol no autorizados.

### Integridad comercial

- estados de pedido gobernados por una única máquina de estados;
- estado financiero según autoridad de Payments/Core;
- precios obtenidos de fuente transaccional;
- stock no se adivina ni se descuenta sin contrato;
- snapshots históricos preservados;
- no cambiar la semántica de métricas por conveniencia de presentación.

### Observabilidad

- correlación de solicitudes;
- logs estructurados sin secretos;
- resultados de operaciones sensibles trazables;
- alertas de errores, colas y degradación;
- capacidad de distinguir fallo de negocio, fallo de autorización y fallo de infraestructura.

### Rendimiento y resiliencia

- paginación en listados grandes;
- índices y agregaciones diseñados para el volumen real;
- límites de tiempo y tamaño en integración con proveedores;
- reintentos limitados e idempotentes;
- cache particionada por tenant, invalidada según contrato;
- backups y restauración probada.

### Accesibilidad y mantenibilidad

- formularios comprensibles para usuarios no técnicos;
- errores de validación accionables y sin filtración interna;
- módulos con responsabilidades delimitadas;
- pruebas reproducibles y documentación versionada;
- cambios limitados a fases autorizadas.

Los umbrales numéricos de rendimiento, disponibilidad, SLA, retención y recuperación no están ratificados en la documentación recibida; deben definirse antes de prometerlos comercialmente.

---

## 16. Pruebas, certificación y cambios

### 16.1 Tipos de prueba que AIVA necesita

- Unitarias de reglas de dominio y calculadores.
- Feature/HTTP para rutas, autenticación, permisos y respuestas.
- Aislamiento entre tenants.
- Integración con MySQL real cuando la semántica SQL sea relevante.
- Idempotencia de pagos y webhooks.
- No mutación en métricas de Intelligence.
- Anti-cartesian y exactitud de conteos.
- Contratos de máquina de estados y autoridad financiera.
- Pruebas de ciclo de vida del tenant.
- Pruebas de despliegue, configuración, jobs y restauración.

### 16.2 Regla de certificación

Cada fase debe tener una orden con alcance explícito, baseline, criterios de aceptación, pruebas negativas y positivas, comparación antes/después, diff revisable y un único commit dedicado. Cero regresiones significa que el conjunto de fallos preexistentes se comparó correctamente; no significa automáticamente que toda la suite esté limpia.

Una fase solo puede certificarse con evidencia reproducible y el entorno correctamente identificado. Los reportes de un workspace temporal no prueban por sí solos que los cambios estén en el checkout local o en GitHub.

### 16.3 Versiones y congelamiento

Los contratos Core v21.0 y Commerce v21.1 están declarados congelados. Intelligence P4–P8 también fueron reportadas como certificadas/congeladas en sus respectivas fases. Los cambios en contratos congelados requieren una orden de cambio y pruebas de compatibilidad; no deben entrar de forma colateral durante una corrección de seguridad.

---

## 17. Modelo de gobernanza del desarrollo

### 17.1 Fases pequeñas y verificables

Cada cambio debe realizarse como una fase independiente:

1. diagnóstico de solo lectura;
2. definición del alcance;
3. implementación acotada;
4. pruebas antes/después;
5. revisión del diff;
6. un commit de la fase;
7. informe con hechos, inferencias y limitaciones;
8. autorización expresa para continuar.

No realizar varias fases grandes en un único commit.

### 17.2 No repetir ni asumir

Si una orden se reemite y su commit existe y su diff está comprobado, no volver a implementarla. Si solo existe un reporte pero el commit no está en el checkout real, primero reconciliar el estado. No aplicar `cherry-pick`, `merge`, `reset` o `push --force` sin comparar hashes, árboles y archivos.

### 17.3 Manejo de bloqueos

Si el código, contrato, entorno o datos no permiten una corrección segura, declarar `BLOCKED` o `STOP`, detallar la evidencia y esperar la decisión pertinente. No eludir el bloqueo con defaults permisivos ni inventar reglas.

---

## 18. Qué significa reconstruir AIVA desde cero

Si se iniciara un proyecto limpio, la secuencia lógica recomendada sería:

1. **Constitución del sistema:** principios, límites de IA, contratos de dominio y decisiones de arquitectura.
2. **Base del SaaS:** tenants, identidad, ciclo de vida, RBAC, auditoría y aislamiento.
3. **Configuración del negocio:** perfil, horarios, moneda, reglas y canales.
4. **Catálogo transaccional:** productos, variantes, precio, publicación y versionado.
5. **Mensajería y herramientas:** recepción de mensajes, contexto de conversación, integración con catálogo y handover.
6. **Pedidos:** entidad, snapshots, máquina de estados, eventos y reglas de totales.
7. **Pagos:** transacción canónica, idempotencia, evidencia, decisión, alocaciones y reembolsos.
8. **Inventario:** ratificación de una autoridad operacional única, reservas y movimientos reales.
9. **Operaciones y CRM:** manejo operativo y perfiles sin confundir dimensiones de estado.
10. **Multimodalidad controlada:** ingesta de evidencias y memoria visual ligada a catálogo.
11. **Intelligence:** foundation analítica y métricas certificadas por dominio con solo lectura.
12. **Hardening transversal:** control de todos los endpoints, mantenimiento, secretos, permisos y tenant lifecycle.
13. **Producción:** despliegue reproducible, backups, observabilidad, pruebas de recuperación, seguridad y go-live gate.

Esta es una secuencia de diseño “desde cero”, no una autorización para cambiar la secuencia de ejecución del proyecto existente. El proyecto actual tiene contratos, código y fases que deben preservarse mientras se reconcilia su historial.

---

## 19. Estado de trabajo conocido al corte documental

Esta sección no define el producto; solo ayuda a entender dónde está la continuidad técnica.

### 19.1 Intelligence

La Foundation y los dominios P4 Customer, P5 Product, P6 Inventory, P7 Financial y P8 Operations fueron reportados como certificados/congelados en sus respectivos alcances. La ratificación semántica final P8 es `AIVA-INTELLIGENCE-P8-OPERATIONS-INTELLIGENCE-CERT-02`, fecha 2026-10-01. Esas certificaciones son históricas y deben cotejarse con el checkout que finalmente se use.

### 19.2 Seguridad R4 — informes de workspace de auditoría

- R4-01: contención de cambio de roles — reportada como ejecutada.
- R4-02: `AccessResolver` — reportada como `CERTIFIED`.
- R4-03: `UserTenantAccessService`, fallbacks de tenant y autoridad de plataforma — reportada como `CERTIFIED`.
- R4-04: ciclo de vida de tenants — reportada como `CERTIFIED` con riesgos residuales documentados.
- R4-05: contención de endpoints de mutación global y rutas peligrosas de desarrollo/DDL — orden autorizada, pero el material disponible no incluye un informe final que demuestre su ejecución.
- R1: reconstrucción/certificación de base de datos — no iniciada y no autorizada.

### 19.3 Discrepancia de Git que debe resolverse

La última salida local de Git Bash del usuario reportó:

- raíz `C:\xampp\htdocs\AIVA`;
- rama `master`;
- HEAD `7cf6baf943b6ccdd78ef2d45a19761593f5c482e`;
- solo dos commits locales en `git log`: `7cf6baf` y `adb0ee4`;
- árbol limpio y `git diff --check` limpio;
- `git ls-remote --heads origin` sin salida en esa ejecución.

Los informes de workspace de Arena reportaron hashes posteriores (`9cf8eef`, `5850235`, `411bc98`, `f80e865f99b64eb454f1464004537a8cc55d8a1c`). No se ha demostrado que esos commits estén integrados en el checkout local o en GitHub. La salida sin referencias remotas no basta para concluir que el remoto está vacío; podría ser un problema de acceso o autenticación.

**Antes de continuar:** verificar `git remote -v`, `git rev-parse HEAD`, `git status --short`, `git log --all --oneline --decorate -20`, existencia local del documento maestro y conectividad/auth del remoto. Comparar el árbol real antes de sincronizar. No usar `push --force`, `reset --hard` ni reinicializar Git como primer recurso.

### 19.4 Riesgos pendientes explícitos

Los informes previos identificaron, entre otros, estos asuntos aún no demostrados como resueltos en el repositorio real:

- endpoints con capacidad de mutación sin autorización efectiva (`reset-all-ai` y `sync-full-wallpa-catalog`);
- rutas de desarrollo, diagnóstico, migración/DDL o PoC accesibles por HTTP;
- credenciales conocidas de seeders pendientes de rotación;
- usos de `auth()->id() ?? 1` en servicios de gate;
- limitaciones de persistencia del recurso en `AuditService::logAction()`;
- divergencia entre matriz RBAC declarada y códigos usados por consumidores;
- suite global del workspace de auditoría con 123 fallos preexistentes en los informes más recientes de R4;
- reconstrucción de esquema y fiabilidad/aislamiento de la suite de pruebas pendientes de verificación.

No afirmar que estos riesgos continúan activos o que ya se corrigieron sin inspeccionar el código más reciente; conservarlos como asuntos a verificar.

---

## 20. Documentación que debe mantenerse junto al código

Para que AIVA sea reconstruible por otro desarrollador o agente, el repositorio debería contener un conjunto de documentos versionados, cortos y coherentes:

1. **Este Documento Maestro:** visión del producto, arquitectura y contratos centrales.
2. **Manual de usuario del negocio:** onboarding, catálogo, conversaciones, pedidos, pagos, operaciones e informes.
3. **Manual de administración de plataforma:** tenants, estados, soporte, auditoría y recuperación.
4. **Referencia API:** rutas, payloads, errores, permisos, límites e idempotencia.
5. **Modelo de datos:** ERD, diccionario de tablas/columnas, claves, índices, tenant boundaries y procedencia.
6. **Contratos de dominio:** pedidos, pagos, inventario, catálogo, conversación y tenant lifecycle.
7. **Especificación de IA:** herramientas disponibles, fuentes permitidas, límites, escalamiento y no-autonomía.
8. **Manual de Intelligence:** registry, métricas, fórmulas, fuentes, periodos, unidades y estados `DEFERRED`.
9. **Runbook de desarrollo/pruebas:** instalación, `.env.example`, base desechable, comandos, pruebas y criterios de comparación.
10. **Runbook de producción:** deploy, migraciones controladas, workers, backup/restore, observabilidad, incidentes y rollback.
11. **Registro de decisiones (ADR):** decisiones aceptadas, descartadas, motivación y compatibilidad.
12. **Registro de certificaciones:** una entrada por fase con commit completo, diff, logs, suite y limitaciones.
13. **Registro de riesgos:** hallazgo, severidad, responsable, fase, evidencia y estado actual.

No sustituir esta documentación estructural por informes de auditoría concatenados. Mantener la documentación de producto separada del historial forense, pero enlazarlos cuando haya una decisión relevante.

---

## 21. Glosario esencial

| Término | Significado en AIVA |
|---|---|
| SaaS | Software ofrecido como servicio a múltiples negocios desde una plataforma administrada. |
| Tenant | Un negocio/espacio aislado dentro de la plataforma. |
| Tenant Context | Identidad de tenant validada para una solicitud o caso de uso. |
| Core | Capa que decide y hace cumplir la autoridad y reglas de negocio. |
| LLM | Modelo de lenguaje que interpreta y redacta, sin autoridad transaccional. |
| Tool / Tool Gateway | Interfaz autorizada para consultar o solicitar capacidades del sistema. |
| Transactional Truth | Hecho aprobado por el Core y persistido en la fuente transaccional oficial. |
| Evidence | Fuente original o artefacto que puede apoyar una decisión, pero no equivale por sí solo al hecho aprobado. |
| Catalog version | Versión determinada del catálogo a la que se asocian productos y referencias comerciales. |
| Order state | Estado comercial canónico del pedido. |
| Fulfillment | Estado de preparación y entrega del pedido. |
| Payment state | Estado financiero canónico del pedido o transacción conforme al contrato. |
| CRM Customer | Registro de contacto/perfil del CRM, no necesariamente identidad de comprador. |
| Buyer identity | Identidad observada desde hechos de pedido, según la definición exacta de la métrica. |
| Intelligence | Capa de análisis y consulta de solo lectura. |
| Fail-closed | Denegar cuando no puede demostrarse la autorización o precondición necesaria. |
| Idempotencia | Propiedad por la que repetir una operación técnica no duplica el efecto de negocio. |
| Anti-Cartesian | Diseño de consulta que evita multiplicar filas al agregar entidades de distinto nivel. |
| Deferred | Métrica o capacidad no implementada porque falta autoridad o dato necesario; no debe aproximarse. |
| R4-05 | Fase de seguridad autorizada para contener endpoints mutadores y rutas de desarrollo/DDL; ejecución pendiente de evidencia final conocida. |
| R1 | Fase de reconstrucción/certificación del esquema; permanece bloqueada hasta autorización explícita. |

---

## 22. Definición final del producto

AIVA debe entenderse como **un SaaS multi-tenant que conecta conversaciones comerciales con la operación real de un negocio**. La plataforma administra catálogo, atención, pedidos, pagos, operación y analítica desde reglas consistentes; la IA facilita la interacción, pero no tiene la última palabra sobre los datos o las acciones.

Para reconstruirlo bien desde cero, primero se definen y prueban las autoridades de identidad, tenant, catálogo, pedido, pago e inventario. Luego se conectan los canales y la IA mediante herramientas explícitas. Por último se construye Intelligence sobre fuentes canónicas y se certifica la operación en infraestructura reproducible.

El objetivo no es crear el chatbot más libre, sino **una plataforma comercial confiable, verificable y autónoma en la operación cotidiana del negocio, sin permitir que la IA invente hechos ni que un tenant acceda a otro**.

---

## Anexo A — Referencias de decisiones y certificaciones conocidas

Las siguientes referencias fueron reportadas como parte de la documentación del proyecto. Antes de usarlas para una nueva implementación, abrir el documento fuente correspondiente y verificar la versión/código asociado:

- `AIVA-INTELLIGENCE-IMPLEMENTATION-CERT-01` — Foundation de Intelligence.
- `AIVA-INT-P3.1-CERT-01` y `AIVA-INT-P3.1-SEMANTIC-CORRECTION-CERT-01` — semántica histórica de Customers & Products.
- `AIVA-INTELLIGENCE-P6-INVENTORY-INTELLIGENCE-CERT-01` — Inventory Intelligence.
- `AIVA-INTELLIGENCE-P7-FINANCIAL-INTELLIGENCE-CERT-01` — Financial Intelligence.
- `AIVA-INTELLIGENCE-P8-OPERATIONS-INTELLIGENCE-CERT-01` — certificación inicial de Operations Intelligence.
- `AIVA-INTELLIGENCE-P8-OPERATIONS-INTELLIGENCE-CERT-02` — ratificación semántica final de Operations Intelligence.
- `AIVA-R4-02-ACCESSRESOLVER-REMEDIATION-REPORT.md` — corrección transversal de RBAC reportada.
- `AIVA-R4-03-TENANT-ISOLATION-PLATFORM-AUTHORITY-REPORT.md` — aislamiento de tenant/autoridad de plataforma reportado.
- `AIVA-R4-04-TENANT-LIFECYCLE-AUTHORIZATION-REPORT.md` — enforcement de lifecycle reportado, con puntos residuales.
- `AIVA-R4-05-UNAUTHENTICATED-MUTATION-AND-DEV-ENDPOINT-CONTAINMENT-REPORT.md` — documento esperado para cerrar R4-05; su existencia/ejecución debe comprobarse.

**Nota:** este anexo no declara que esos documentos estén todos versionados o disponibles en el checkout actual.

## Anexo B — Regla para cualquier agente que reciba este documento

Antes de tocar código, el agente debe:

1. leer este documento completo;
2. verificar rama, HEAD, árbol, remotos e historial;
3. buscar la orden y el informe de la fase que le corresponde;
4. confirmar el contrato y consumidores en el código, no inferirlos de este resumen;
5. capturar baseline reproducible;
6. implementar solo el alcance autorizado;
7. verificar pruebas positivas y negativas, aislamiento y ausencia de mutaciones indebidas;
8. dejar un único commit por fase e informe verificable;
9. indicar qué no pudo probar;
10. detenerse y pedir autorización expresa antes de pasar a otra fase.

La documentación es el mapa del producto; **el repositorio verificado y sus pruebas son la evidencia de lo que realmente está implementado**.
