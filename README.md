# Mario DAW World · PJ2 «Ampliem el gaming center»

Intranet del Gaming Center Mario DAW World. El personal puede:

- consultar el estado de salas y módulos (**libre / ocupado / reservado**);
- ocupar y liberar módulos;
- **reservar** un módulo con antelación;
- **adaptar** un módulo moviendo puestos de juego;
- llevar puestos al **almacén inventariado** (averías y otras incidencias);
- administrar el **personal** y los **recursos** del local;
- consultar un **historial** unificado.

Además, los **clientes** tienen su propio portal (`clientes/`): crear cuenta, entrar, reservar online, ver sus reservas y sus partidas, consultar disponibilidad y gestionar su perfil. Las páginas y procesos específicos de cada rol están agrupados en `admin/`, `clientes/` y `gamemasters/`; `config/`, `consultas/` y `procesos/` conservan la lógica compartida.

## Requisitos

- WAMP o equivalente con **PHP 8.0 o posterior**, con `PDO`, `pdo_mysql` y `fileinfo`.
- **MySQL 8**.
- Un navegador moderno con JavaScript (animaciones, filtros y ventanas SweetAlert). Los formularios no se validan con JavaScript: valida siempre el servidor y el error sale en una ventana SweetAlert.
- SweetAlert2, que se carga desde jsDelivr. Si el CDN no responde, se usa `confirm()`.

## Instalación

1. Arranca Apache y MySQL.
2. Importa `sql/db_pj2_ampliem_gamingCenter.sql`.
   - **Atención:** elimina y vuelve a crear la base `gamingCenter`.
   - Las reservas de prueba usan fechas **relativas al momento de importar**. Así siempre hay reservas en curso, pendientes y pasadas. Reimporta el SQL antes de una demo.
3. Si ya tienes una base con datos, haz antes una copia de seguridad: el SQL la sustituye por completo.
4. Revisa `config/conexion.php`. Los valores se pueden sobrescribir con las variables de entorno `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS` y `DB_NAME`.
5. Abre `http://localhost/DAW2/Sintesis%200616/GamingCenter/` (ajusta la ruta a la ubicación de tu proyecto).

## Cuentas de prueba

| Rol | Usuario | Contraseña | Página de inicio |
|---|---|---|---|
| Administración | `admin` | `AdminGaming2026!` | Resumen |
| Gamemaster | `mariano` | `PlayGaming2026!` | Salas |
| Gerencia | `gerente` | `GerenteGaming2026!` | Resumen (solo lectura) |
| Mantenimiento | `tecnico` | `MantenGaming2026!` | Almacén |

**Clientes (portal):** `ana@ejemplo.com`, `marc@ejemplo.com` y `sara@ejemplo.com`, todos con la contraseña `ClienteGaming2026!`. Se entra por `clientes/login.php`, o desde el login del personal con «Entrar como cliente».

Hay más gamemasters de prueba (`damian`, `david`, `alejandro`, `lucia`). Si no sabes su contraseña, el admin puede cambiarla desde «Personal». Cambia todas las contraseñas antes de desplegar la aplicación fuera de clase.

## Permisos por rol

Todos los permisos están en una única matriz: `PERMISOS` en `config/autorizacion.php`. Esa misma matriz genera el menú.

| Sección | admin | gerente | gamemaster | mantenimiento |
|---|:-:|:-:|:-:|:-:|
| Resumen del local | ✔ | ✔ | | |
| Salas (ocupar/liberar) | | | ✔ | |
| Reservas | ver y cancelar | ver | crear, cancelar y finalizar las suyas | |
| Calendario (ocupación de cualquier día) | ✔ | ✔ | ✔ | |
| Traer un puesto de otro módulo | ✔ | | ✔ | ✔ |
| Reportar incidencia de un puesto (se retira del módulo) | ✔ | | ✔ | ✔ |
| **Sacar** un puesto reparado del almacén y colocarlo en un módulo | ✔ | | ✔ | |
| Página «Almacén»: ver puestos e incidencias | ✔ | | solo lectura | ✔ |
| Almacén: marcar un puesto como reparado | ✔ | | | ✔ |
| Almacén: alta y baja de puestos | ✔ | | | |
| Historial | ✔ | ✔ | ✔ | |
| Gestión del local (CRUD) | ✔ | | | |
| Personal (CRUD) | ✔ | | | |
| Clientes: consultar datos y saltar a sus reservas | ✔ | ✔ | ✔ | |
| Clientes: crear, editar y eliminar (CRUD) | ✔ | | | |

## Clientes (para el personal)

La opción **Clientes** del menú lista las cuentas del portal (nombre, correo, teléfono y cuántas reservas tienen). Nunca se muestra su contraseña.

- **Admin, gerente y gamemaster** pueden consultar los datos. Para una incidencia con una reserva, el botón «Ver reservas» de la fila abre `Reservas` filtrada por ese cliente, y desde ahí se cancela o termina la reserva con los permisos de siempre.
- **Solo admin** crea, edita y elimina clientes (con «Guardar todos» para varias filas a la vez). Al eliminar un cliente se cancelan sus reservas que aún no han empezado y su historial se conserva sin datos personales, igual que cuando él mismo se da de baja en el portal.

## Funcionamiento

### Estado de los módulos
El estado de cada módulo se calcula en un único sitio: `consultas/obtener_modulos_operativos.php`.

- **Ocupado:** hay una ocupación directa abierta, o una **reserva dentro de su franja**. Una reserva se muestra como ocupación mientras dura.
- **Reservado:** tiene una reserva que empieza en las próximas 12 h (`HORAS_AVISO_RESERVA`).
- **Libre:** en cualquier otro caso.

El panel de gamemaster muestra tarjetas de salas sin depender de las fotos, accesos directos a cada sala y filtros acumulativos. En tiempo real, actualiza estados y contadores cada 30 segundos sin recargar la página. El panel siempre enseña el estado de **ahora**; para ver otro día está el **calendario**.

### Reservas
- El formulario del personal sigue el orden de la conversación con el cliente: **1.** cuántos son, **2.** día y hora de inicio, **3.** día y hora de fin (desplegables de 15 en 15 minutos) y **4.** módulo. Los módulos donde no caben aparecen en gris y se muestra la duración.
- Franjas de **15 minutos**. El local abre **24 h** y no hay duración máxima.
- **Reservas** enseña solo las que siguen vigentes (en curso y pendientes), la más cercana primero y con un máximo de 200. Para ver cualquier día, pasado o futuro, está el **Calendario**; las ya terminadas o canceladas, en el **Historial**.
- **Calendario** (`index/calendario.php`): a la izquierda, el mes con un número pequeño en cada día que tiene reservas; a la derecha, el día elegido como una línea de 24 horas con una fila por módulo (reservas pendientes, en curso, terminadas y grupos sin reserva) y debajo la agenda del día en lista. Se puede cambiar de día con las flechas, el mes o el selector, y filtrar por zona, sala o por módulos con actividad. «Reservar» lleva al formulario con ese día ya elegido. En el móvil queda solo la agenda en lista.
  - **Interactivo:** pulsar un bloque abre una ventana con todos los datos (módulo, horario, jugadores, cliente, quién atiende y estado). Si la persona puede, esa ventana trae el botón para **cancelar** (reserva pendiente) o **terminar** (reserva en curso); la agenda del día trae los mismos botones. Los permisos son los de la página de Reservas y el servidor los vuelve a comprobar.
  - **Reservar pulsando un hueco:** en las filas de la línea del tiempo, pulsar un hueco libre abre `Reservas` con el módulo, el día y la hora (redondeada a cuartos de hora) ya rellenos, y una hora de duración propuesta. El servidor valida lo que llega por la URL.
- Antes de guardar se comprueba que la reserva sea viable:
  1. formato y paso de 15 minutos;
  2. la reserva es futura;
  3. el módulo está activo;
  4. los jugadores caben en los **puestos operativos** del módulo;
  5. no se solapa con otra reserva (`inicio < fin_otra AND fin > inicio_otra`);
  6. si el módulo tiene ahora un grupo jugando (ocupación sin hora de fin), la reserva no puede empezar en menos de 60 minutos (`MINUTOS_BLOQUEO_RESERVA`). Es la misma regla de «Ocupar» al revés. El portal de clientes salta esos módulos al elegir uno.
- El módulo se bloquea con `SELECT … FOR UPDATE` dentro de una transacción. Si dos personas reservan a la vez la misma franja, no pueden entrar las dos.
- Una reserva **pendiente** se puede cancelar. Una reserva **en curso** se puede finalizar antes de tiempo. Las reservas nunca se borran: quedan en el historial.
- No se puede ocupar directamente un módulo que tiene una reserva en curso.

### Puestos de juego y almacén
- Cada puesto está **en un módulo** o **en el almacén** (`id_modulo NULL`). Los puestos nunca se crean ni se borran solos.
- La **capacidad real** de un módulo es el número de puestos operativos que tiene. La capacidad del tipo de módulo es solo *nominal*. El panel marca los módulos como «ampliado» o «reducido».
- **Traer un puesto** (llega un grupo más grande que el módulo): en el panel, «Ajustar puestos» abre `gamemasters/adaptar_modulo.php`. Allí se trae un puesto que **sobra** en otro módulo (primero de la misma sala).
  - Un puesto *sobra* si su módulo sigue teniendo sitio para su partida abierta y para sus reservas vigentes. Así no se molesta a otros jugadores.
- Los puestos añadidos durante la sesión se pueden devolver a su módulo anterior. El botón «Volver a mi distribución inicial» deshace todos los movimientos del gamemaster en esa sesión; si un cambio posterior hace insegura la restauración, se bloquea y se explica el conflicto.
- **Almacén inventariado** (página «Almacén»):
  - El gamemaster puede **reportar una incidencia** desde su módulo (avería, periférico dañado, revisión u otro problema con nota); el puesto se retira de la operativa y administración gestiona el caso desde el almacén. El gamemaster también puede **consultar** el almacén y sus incidencias, pero solo en lectura: no puede repararlas, dar de alta/baja ni colocar puestos.
  - Mantenimiento y administración gestionan las incidencias desde «Almacén». Administración es quien vuelve a colocar los puestos operativos en módulos.
  - Con un problema se abre una **incidencia** (`incidencias_puesto`): quién la abrió, de qué módulo venía, qué pasa y cuándo. El puesto queda «averiado» y no se puede colocar.
  - **Mantenimiento** (o el admin) marca el puesto como **reparado**: se cierra la incidencia con una nota de lo que se hizo.
  - **Solo el admin** puede **sacar** un puesto del almacén y colocarlo en un módulo (el gamemaster y mantenimiento no).
  - Una avería se puede llevar al almacén aunque deje corto a un grupo (el equipo no funciona); en ese caso se avisa. Un puesto sin problema («sobra») solo se devuelve si al módulo le siguen quedando puestos suficientes.
  - Cada cambio queda en `movimientos_puesto` y cada incidencia en `incidencias_puesto`, con su historial.
- **Baja:** solo se pueden dar de baja puestos que estén en el almacén. Un puesto nuevo siempre entra en el almacén.

### Recursos (solo admin)
- CRUD de zonas, salas, tipos y módulos. Las secciones se navegan con pestañas. Los formularios de alta son plegables y todos tienen filtros acumulativos.
- Cada sala tiene una **imagen** que se puede subir y cambiar.
  - Se valida con `finfo` (el tipo MIME real del fichero), solo JPG/PNG/WEBP y como máximo 2 MB.
  - **Estructura:** `imagenes/salas/` son las imágenes de fábrica (no se borran nunca); `imagenes/subidas/` son las que sube el admin. En `salas.imagen` se guarda la ruta (`salas/sala-1.webp` o `subidas/3fa9....png`).
  - El nombre del fichero subido se genera al azar: nunca se usa el nombre original, así dos imágenes con el mismo nombre no se pisan.
  - Un `.htaccess` impide ejecutar PHP en las dos carpetas.
  - Si la imagen anterior era una subida, se borra después del `commit`.
- Archivar y eliminar:
  - No se puede archivar un recurso que tenga ocupaciones abiertas o reservas vigentes.
  - La eliminación definitiva solo se permite con recursos ya archivados. Borra su historial, pero **los puestos vuelven al almacén**.
- Un módulo nuevo se crea vacío: el admin le coloca puestos desde el almacén.

### Portal de clientes
- **Separado del personal.** Los clientes están en su propia tabla `clientes`, entran por `clientes/login.php` y su sesión va en `$_SESSION['cliente']`. Las páginas del personal solo miran `$_SESSION['usuario']`, así que un cliente nunca puede entrar en ellas.
- **Desde el login del personal** se llega al portal con «Entrar como cliente» o «Crear cuenta».
- **Registro:** nombre, apellidos, correo y teléfono (opcional; no se puede repetir). Contraseña de 8 a 72 caracteres, escrita dos veces.
- **Reservar online:** la reserva es **por puestos**, no por salas. El cliente elige cuántos **puestos** necesita, el horario y, si quiere, el **tipo** de puesto (PC, simuladores/consolas o VIP). El sistema decide la sala y el módulo: el libre más ajustado a su grupo en ese tipo (`consultas/buscar_modulo_libre.php`), con las mismas comprobaciones que el personal, y bloquea los candidatos mientras reserva. Las reservas online no tienen gamemaster (`id_usuario` NULL): las puede terminar o cancelar cualquier gamemaster, y en la agenda salen como «Online».
- **Mis reservas:** las online y las que le hizo el personal. Puede cancelar las pendientes.
- **Mis partidas:** reservas jugadas y visitas sin reserva vinculadas a su cuenta, con el tiempo total jugado.
- **Inicio:** próximas reservas y **puestos libres** ahora mismo por tipo de puesto. Solo se muestran números, nunca datos de otros clientes.
- **Perfil:** cambiar sus datos y su contraseña (pide la actual) y darse de baja. Al darse de baja, se cancelan sus reservas pendientes y se borra la cuenta. Sus partidas pasadas se conservan para las estadísticas, pero sin datos personales (`ON DELETE SET NULL`).
- **Vincular desde el mostrador:** al ocupar un módulo o al hacer una reserva, el gamemaster puede escribir el correo o el teléfono del cliente (campo opcional «Cliente»). Así la partida aparece en el portal de ese cliente.

### Personal (solo admin)
- CRUD con rol (admin, gerente, gamemaster o mantenimiento) y filtros acumulativos por texto y rol.
- **Las cuentas no se deshabilitan: se eliminan** (así lo pide el enunciado). La tabla `usuarios` ya no tiene columna `activo`.
- El historial no se pierde: cada ocupación y reserva guarda el nombre del gamemaster (*snapshot*) y su `id_usuario` pasa a `NULL` (`ON DELETE SET NULL`).
- No se puede eliminar a quien está atendiendo ahora a un grupo, ni a uno mismo. Sus reservas pendientes pasan a ser de «cualquier gamemaster».
- Nadie puede quitarse a sí mismo el rol de admin.
- En cada petición se comprueba que la cuenta sigue existiendo y se vuelve a leer su rol. Si el admin cambia el rol o elimina a alguien, el cambio se aplica al momento.

### Historial
- El historial une ocupaciones directas y reservas con un `UNION ALL` (constante `TABLA_HISTORIAL` en `consultas/construir_condiciones_historial.php`).
- Filtros acumulativos: zona, sala, módulo, personal, origen, estado y fechas. Se muestran 50 registros por página.
- Las columnas *snapshot* guardan cómo eran la sala, el módulo y la persona en el momento del registro.

### Confirmaciones y validación
- Todos los formularios que cambian datos (crear, **editar**, archivar, eliminar, ocupar, reservar, mover) piden confirmación con SweetAlert, gracias al atributo `data-confirmacion`.
- El texto del botón de confirmar cambia según la acción («Sí, ocupar», «Sí, liberar»...), con el atributo `data-boton`.
- Todas las listas usan el mismo filtro al momento (`index/filtros/filtro_seccion.php`). Solo el historial filtra en el servidor, porque va por páginas.
- El JS (`estilos/js/app.js`) usa **delegación de eventos**: no hay `onsubmit` ni `onchange` en el HTML.
  - Un formulario nuevo se valida y se confirma solo con poner sus atributos.
  - Una tabla nueva se filtra con `data-filtro-*`.

## Seguridad

- PDO con sentencias preparadas reales (`ATTR_EMULATE_PREPARES = false`). En el SQL solo se interpolan nombres de columna, y siempre salen de listas fijas.
- Todo lo que se muestra pasa por `e()` (`htmlspecialchars`).
- Las acciones solo aceptan POST. Se comprueban rol y permiso tanto en las páginas como en los procesos.
- Contraseñas con `password_hash` y `password_verify`. Al iniciar sesión se ejecuta `session_regenerate_id`.
- Las operaciones concurrentes van en transacciones con `FOR UPDATE`. La base de datos impide dos ocupaciones abiertas en el mismo módulo (índice único sobre una columna generada).
- Antes de desplegar fuera del entorno de clase, añade protección CSRF, endurece las cookies de sesión y limita los intentos de inicio de sesión.

## Estructura

```
config/       conexion (PDO), sesion, autorizacion (permisos), utilidades, ajustes, imagenes
consultas/    una función por fichero (lecturas y helpers de BD reutilizables)
procesos/     controladores POST compartidos: validan, ejecutan en transacción y redirigen
admin/        páginas y procesos de administración, personal y almacén
clientes/     páginas y procesos del portal de clientes
gamemasters/  panel, distribución de salas, acciones y actualización dinámica de disponibilidad
index/        páginas comunes (login, reservas, calendario, historial, almacén y averías) + head/header/scripts + filtros/
estilos/      css/estilos.css y js/app.js
imagenes/     sala_defecto.svg y salas/ (sala-1..9.webp de serie + las que suba el admin)
sql/          db_pj2_ampliem_gamingCenter.sql (base de datos completa con los datos de prueba)
videoexposicio/  vídeo de la exposición (.mp4)
mockup/       capturas de las pantallas principales (escritorio y móvil)
```

## Pruebas manuales (guion sugerido)

1. Entra como `mariano`.
   - El panel muestra módulos libres, ocupados (incluidas 2 reservas en curso) y reservados.
   - Comprueba las tarjetas y atajos de sala; filtra por zona, sala y estado a la vez.
   - Deja el panel abierto y verifica que la disponibilidad se actualiza sin recargar.
2. Prueba la reserva vista como ocupación: entra en **Calendario**, elige un día con reservas (los días con reservas llevan un número) y comprueba en la línea del tiempo que el módulo está usado durante su franja. Dentro de la franja de una reserva en curso, en «Salas» ese módulo aparece como **Ocupado**.
   - Pulsa un bloque para ver su detalle (y cancelarla o terminarla desde ahí) y pulsa un hueco libre para ir a «Reservas» con módulo, día y hora ya rellenos.
3. Crea una reserva. Prueba franjas que no sean de 15 minutos, fechas pasadas, solapes y más jugadores que puestos: todas deben rechazarse.
4. Cancela una reserva pendiente. Finaliza una reserva en curso.
5. Adapta un módulo:
   - Intenta ocupar **S8-T10A** con 3 jugadores: se rechaza.
   - Pulsa «Ajustar puestos» y trae el puesto que sobra en **S8-T9**.
   - Devuelve el puesto añadido al módulo anterior y repite para probar «Volver a mi distribución inicial».
   - Ahora ocupa S8-T10A con 3 jugadores.
   - Revisa el movimiento en «Últimos movimientos».
6. Almacén:
   - Como `mariano`, en un módulo reporta un puesto con motivo «Pantalla, teclado…» y una nota.
   - Comprueba que `mariano` ve el almacén en solo lectura (sin botones de reparar, alta, baja ni colocar); el incidente aparece también en la vista de `admin`/`tecnico`.
   - Como `tecnico`, en «Almacén» marca el puesto como **Reparado** con una nota.
   - Como `admin`, en «Almacén» **colócalo** en un módulo y mira el «Historial de incidencias».
   - Como `admin`, da de alta un puesto nuevo (entra al almacén) y da de baja uno (`tecnico` no puede).
7. Entra como `admin`:
   - Crea una sala con imagen, cámbiale la imagen y confirma la edición con SweetAlert.
   - Crea un módulo (nace sin puestos) y colócale puestos desde el almacén.
   - Intenta archivar un módulo con reservas: se rechaza.
   - Crea personal con distintos roles y **elimina** una cuenta: su historial sigue mostrando su nombre.
   - En «Clientes» crea, edita y elimina un cliente. Como `mariano` (o `gerente`) la misma página es de solo lectura, y «Ver reservas» abre las reservas de ese cliente.
8. Entra como `gerente`: el resumen y el historial son de solo lectura. Si escribe a mano la URL de una página restringida, se le redirige.
9. Revisa el historial: combina origen (directa/reserva), estado, personal y fechas.
10. Portal de clientes (incluye **Disponibilidad**: elige día y puestos; las horas «libres» llevan a «Reservar» con la hora ya elegida y solo se ve libre/completo, nunca datos de otros clientes):
    - Desde el login del personal, pulsa «Crear cuenta».
    - Haz una reserva pidiendo **puestos** (por ejemplo 2, tipo VIP) y comprueba qué sala y módulo te ha asignado.
    - Cancélala.
    - Entra como `ana@ejemplo.com` y revisa «Mis partidas».
    - Como gamemaster, ocupa un módulo escribiendo `ana@ejemplo.com` en «Cliente».
    - Vuelve al portal de Ana: la partida aparece en «Mis partidas».
