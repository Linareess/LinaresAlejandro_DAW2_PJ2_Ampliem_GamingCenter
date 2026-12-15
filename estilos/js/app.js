// =====================================================================
// Mario DAW World · JavaScript común
// No hay código JS dentro del HTML: todo se activa con atributos data-*.
//   (los formularios NO se validan con JS: valida el servidor y el resultado sale en SweetAlert)
//   data-confirmacion   -> pide confirmación (SweetAlert) antes de enviarse
//   data-filtro-*       -> filtros de listas sin recargar la página
//   data-lote="X"       -> fila de una tabla de gestión que se puede guardar junto a las demás con un solo botón
//   data-paginar="N"     -> reparte las filas de una tabla (o los hijos de un contenedor) en páginas de N
// =====================================================================

// ---------- 1. CONFIRMACIONES Y MENSAJES (SweetAlert) ----------

const COLORES_ALERTA = {
    confirmButtonColor: "#18c8ff",
    cancelButtonColor: "#28436a",
    background: "#0c1730",
    color: "#f4f7fb"
};

function pedirConfirmacion(formulario) {
    const texto = formulario.dataset.confirmacion;
    const enviar = function () {
        formularioEnviandose = formulario;
        formulario.dataset.confirmado = "si";
        formulario.submit();
    };

    // Si SweetAlert no ha cargado (sin internet), se usa la ventana normal del navegador.
    if (!window.Swal) {
        if (window.confirm(texto)) {
            enviar();
        }
        return;
    }

    // Las acciones que borran para siempre se distinguen: icono de aviso, botón rojo
    // y el botón seguro («No, volver») es el que queda seleccionado por defecto.
    let icono = "question";
    let colorConfirmar = COLORES_ALERTA.confirmButtonColor;
    const accion = formulario.getAttribute("action") || "";
    if (accion.indexOf("eliminar") !== -1 || accion.indexOf("baja") !== -1) {
        icono = "warning";
        colorConfirmar = "#d9423b";
    }

    window.Swal.fire(Object.assign({}, COLORES_ALERTA, {
        title: "¿Seguro?",
        text: texto,
        icon: icono,
        showCancelButton: true,
        confirmButtonColor: colorConfirmar,
        focusCancel: icono === "warning",
        confirmButtonText: formulario.dataset.boton || "Sí, continuar",
        cancelButtonText: "No, volver"
    })).then(function (respuesta) {
        if (respuesta.isConfirmed) {
            enviar();
        }
    });
}

// El mensaje que pinta PHP después de una acción también se muestra como ventana.
function mostrarMensajeResultado() {
    // El resultado viaja en la URL (?resultado=...). Lo quito de la barra de direcciones
    // en cuanto la página lo ha leído: así, al recargar (F5), el mensaje no vuelve a salir.
    // El aviso ya está pintado en la página, así que se muestra esta vez igualmente.
    const direccion = new URL(window.location.href);
    if (direccion.searchParams.has("resultado")) {
        direccion.searchParams.delete("resultado");
        window.history.replaceState(null, "", direccion.pathname + direccion.search + direccion.hash);
    }

    // El aviso de «no se pudo actualizar» del panel también es role="status" pero va oculto y vacío:
    // solo me interesa el mensaje que PHP ha pintado después de una acción.
    const aviso = document.querySelector(".aviso[role='status']:not([hidden])");
    if (!aviso || aviso.textContent.trim() === "" || !window.Swal) {
        return;
    }

    let icono = "success";
    let titulo = "Hecho";
    if (aviso.classList.contains("aviso-error")) {
        icono = "error";
        titulo = "No se ha podido hacer";
    } else if (aviso.classList.contains("aviso-alerta")) {
        icono = "warning";
        titulo = "Atención";
    }

    // Si ha ido bien, el aviso se cierra solo (no obliga a pulsar nada). Los errores y
    // las alertas esperan a que la persona los lea y pulse «Entendido».
    const opciones = {
        title: titulo,
        text: aviso.textContent.trim(),
        icon: icono,
        confirmButtonText: "Entendido"
    };
    if (icono === "success") {
        opciones.timer = 2600;
        opciones.timerProgressBar = true;
        opciones.showConfirmButton = false;
    }
    window.Swal.fire(Object.assign({}, COLORES_ALERTA, opciones));
}

// ---------- 3. FILTROS DE LISTAS (sin recargar la página) ----------
// Un bloque <div class="filtro-seccion" data-filtro-seccion="X"> filtra los elementos
// con data-filtro-item="X". Cada control tiene data-filtro-campo="nombre":
//   - "texto": busca lo escrito dentro de data-filtro-texto
//   - otro nombre: compara con data-filtro-nombre (puede tener varios valores separados por espacios)
// Todos los filtros se suman. Los contenedores con data-filtro-grupo se ocultan si se quedan vacíos.

function normalizar(texto) {
    return texto.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase().trim();
}

function cumpleFiltros(elemento, controles) {
    for (const control of controles) {
        const campo = control.dataset.filtroCampo;
        const valor = control.value;
        if (valor === "") {
            continue;
        }
        if (campo === "texto") {
            const texto = normalizar(elemento.dataset.filtroTexto || "");
            if (!texto.includes(normalizar(valor))) {
                return false;
            }
        } else {
            const valores = (elemento.getAttribute("data-filtro-" + campo) || "").split(" ");
            if (!valores.includes(valor)) {
                return false;
            }
        }
    }
    return true;
}

function aplicarFiltros() {
    for (const filtro of document.querySelectorAll(".filtro-seccion")) {
        const controles = filtro.querySelectorAll("[data-filtro-campo]");
        const elementos = document.querySelectorAll('[data-filtro-item="' + filtro.dataset.filtroSeccion + '"]');
        let visibles = 0;

        for (const elemento of elementos) {
            elemento.hidden = !cumpleFiltros(elemento, controles);
            if (!elemento.hidden) {
                visibles++;
            }
        }

        const contador = filtro.querySelector("[data-filtro-conteo]");
        if (contador) {
            contador.textContent = visibles + " de " + elementos.length;
        }
    }

    // Una sala o zona sin nada visible dentro se oculta. Se recorren de dentro hacia fuera.
    const grupos = Array.from(document.querySelectorAll("[data-filtro-grupo]")).reverse();
    for (const grupo of grupos) {
        const elementos = grupo.querySelectorAll("[data-filtro-item]");
        if (elementos.length === 0) {
            continue;
        }
        grupo.hidden = grupo.querySelector("[data-filtro-item]:not([hidden])") === null;
    }

    for (const acceso of document.querySelectorAll(".atajos-salas a[href^='#'], .pestanas-zonas a[href^='#']")) {
        const destino = document.getElementById(acceso.getAttribute("href").slice(1));
        acceso.hidden = !destino || destino.hidden;
    }

    paginar();
    marcarZonaVisible();
}

function limpiarFiltros(boton) {
    const filtro = boton.closest(".filtro-seccion");
    if (filtro) {
        for (const control of filtro.querySelectorAll("[data-filtro-campo]")) {
            control.value = "";
        }
        reiniciarPaginas();
        aplicarFiltros();
        return;
    }
    // Filtros que se envían al servidor (historial): volver a la página sin filtros.
    window.location.href = boton.form.getAttribute("action");
}

// HISTORIAL: solo se ofrecen las salas de la zona elegida y los módulos de la sala elegida.
function ajustarFiltrosHistorial(formulario) {
    const zona = formulario.elements.zona.value;
    const sala = formulario.elements.sala.value;

    for (const opcion of formulario.elements.sala.options) {
        opcion.hidden = zona !== "" && opcion.dataset.zona !== undefined && opcion.dataset.zona !== zona;
    }
    for (const opcion of formulario.elements.modulo.options) {
        const otraZona = zona !== "" && opcion.dataset.zona !== undefined && opcion.dataset.zona !== zona;
        const otraSala = sala !== "" && opcion.dataset.sala !== undefined && opcion.dataset.sala !== sala;
        opcion.hidden = otraZona || otraSala;
    }
}

// ---------- 3b. PAGINACIÓN DE TABLAS Y LISTAS ----------
// <table data-paginar="10"> reparte sus filas en páginas de 10. También vale un contenedor
// (<div data-paginar="6">): entonces se paginan sus hijos directos.
// Convive con los filtros: solo cuenta lo que el filtro deja visible (sin atributo hidden).
// Lo que cae en otra página se oculta con la clase "fuera-pagina".

let contadorPaginables = 0;

function elementosPaginables(contenedor) {
    if (contenedor.tagName === "TABLE") {
        return Array.from(contenedor.querySelectorAll("tbody > tr"));
    }
    return Array.from(contenedor.children);
}

function reiniciarPaginas() {
    for (const contenedor of document.querySelectorAll("[data-paginar]")) {
        contenedor.dataset.pagina = "1";
    }
}

function controlesDePaginacion(contenedor) {
    const anterior = contenedor.closest(".tabla-desplazable") || contenedor;
    let nav = anterior.nextElementSibling;
    if (!nav || !nav.classList.contains("paginacion")) {
        nav = document.createElement("nav");
        nav.className = "paginacion";
        nav.setAttribute("aria-label", "Paginación");
        anterior.insertAdjacentElement("afterend", nav);
    }
    return nav;
}

function paginar() {
    for (const contenedor of document.querySelectorAll("[data-paginar]")) {
        if (!contenedor.id) {
            contadorPaginables++;
            contenedor.id = "paginable-" + contadorPaginables;
        }
        const porPagina = parseInt(contenedor.dataset.paginar, 10) || 10;
        const todos = elementosPaginables(contenedor);
        const visibles = todos.filter(function (elemento) {
            return !elemento.hidden;
        });
        const totalPaginas = Math.max(1, Math.ceil(visibles.length / porPagina));
        const pagina = Math.min(Math.max(parseInt(contenedor.dataset.pagina, 10) || 1, 1), totalPaginas);
        contenedor.dataset.pagina = String(pagina);

        for (const elemento of todos) {
            elemento.classList.remove("fuera-pagina");
        }
        visibles.forEach(function (elemento, posicion) {
            elemento.classList.toggle("fuera-pagina", Math.floor(posicion / porPagina) + 1 !== pagina);
        });

        const nav = controlesDePaginacion(contenedor);
        nav.hidden = totalPaginas === 1;
        nav.innerHTML = "";
        if (totalPaginas === 1) {
            continue;
        }
        nav.appendChild(crearBotonPagina("Anterior", contenedor.id, -1, pagina === 1));
        const texto = document.createElement("span");
        texto.className = "texto-secundario";
        texto.textContent = "Página " + pagina + " de " + totalPaginas + " · " + visibles.length + " registros";
        nav.appendChild(texto);
        nav.appendChild(crearBotonPagina("Siguiente", contenedor.id, 1, pagina === totalPaginas));
    }
}

function crearBotonPagina(texto, idContenedor, salto, desactivado) {
    const boton = document.createElement("button");
    boton.type = "button";
    boton.className = "boton boton-secundario";
    boton.textContent = texto;
    boton.disabled = desactivado;
    boton.dataset.paginaDe = idContenedor;
    boton.dataset.paginaSalto = String(salto);
    return boton;
}

// ---------- 3c. PESTAÑAS DE ZONAS (panel de salas) ----------
// Las zonas se colocan en horizontal dentro de .carrusel-zonas: se desplazan con el dedo,
// la rueda o las pestañas. La pestaña de la zona que se ve queda marcada.

function irAZona(enlace) {
    const carrusel = document.querySelector(".carrusel-zonas");
    const zona = document.getElementById(enlace.getAttribute("href").slice(1));
    if (!carrusel || !zona) {
        return;
    }
    carrusel.scrollTo({ left: zona.offsetLeft - carrusel.offsetLeft, behavior: "smooth" });
}

function marcarZonaVisible() {
    const carrusel = document.querySelector(".carrusel-zonas");
    if (!carrusel) {
        return;
    }
    let visible = null;
    for (const zona of carrusel.children) {
        if (!zona.hidden && zona.offsetLeft - carrusel.offsetLeft <= carrusel.scrollLeft + carrusel.clientWidth / 2) {
            visible = zona.id;
        }
    }
    // La altura sigue a la zona que se ve: así la barra de desplazamiento queda pegada a su último elemento.
    const zonaVisible = visible ? document.getElementById(visible) : null;
    if (zonaVisible) {
        carrusel.style.height = zonaVisible.offsetHeight + (carrusel.offsetHeight - carrusel.clientHeight) + "px";
    }
    for (const cuenta of document.querySelectorAll("[data-live-zona]")) {
        const zona = document.getElementById("zona-" + cuenta.dataset.liveZona);
        cuenta.textContent = zona.querySelectorAll(".modulo-libre").length + " libres";
    }
    const total = [...carrusel.children].filter((z) => !z.hidden);
    for (const flecha of document.querySelectorAll("[data-zona-paso]")) {
        const paso = parseInt(flecha.dataset.zonaPaso, 10);
        flecha.disabled = total.length < 2 || (paso < 0 ? total[0].id === visible : total[total.length - 1].id === visible);
    }
    for (const enlace of document.querySelectorAll(".pestanas-zonas a")) {
        if (enlace.getAttribute("href") === "#" + visible) {
            enlace.scrollIntoView({ block: "nearest", inline: "center" });
            enlace.setAttribute("aria-current", "true");
        } else {
            enlace.removeAttribute("aria-current");
        }
    }
}

// ---------- 4. FORMULARIO DE RESERVA ----------
// - Los módulos (o salas) donde no caben los jugadores aparecen desactivados.
// - Al elegir el día de inicio, el día de fin se pone igual (lo normal).
// - Se muestra la duración para que el gamemaster compruebe que es correcta.

function ajustarReserva(formulario, campoCambiado) {
    // El desplegable de módulos (personal) o de salas (clientes) lleva data-segun-jugadores;
    // cada opción dice en data-puestos cuántos jugadores caben como máximo.
    const jugadores = parseInt(formulario.elements.num_jugadores.value, 10) || 1;
    const destino = formulario.querySelector("[data-segun-jugadores]");

    for (const opcion of destino.options) {
        if (opcion.dataset.puestos) {
            opcion.disabled = parseInt(opcion.dataset.puestos, 10) < jugadores;
        }
    }
    if (destino.selectedOptions.length > 0 && destino.selectedOptions[0].disabled) {
        destino.value = "";
    }

    const diaInicio = formulario.elements.fecha_inicio;
    const diaFin = formulario.elements.fecha_fin;
    if (campoCambiado === diaInicio && (diaFin.value === "" || diaFin.value < diaInicio.value)) {
        diaFin.value = diaInicio.value;
    }

    const texto = formulario.querySelector("[data-duracion]");
    const inicio = new Date(diaInicio.value + "T" + formulario.elements.hora_inicio.value);
    const fin = new Date(diaFin.value + "T" + formulario.elements.hora_fin.value);
    if (isNaN(inicio) || isNaN(fin)) {
        texto.textContent = "";
    } else if (fin <= inicio) {
        texto.textContent = "⚠ La hora de fin tiene que ser posterior a la de inicio.";
    } else {
        const minutos = (fin - inicio) / 60000;
        const horas = Math.floor(minutos / 60);
        texto.textContent = "Duración: " + horas + " h" + (minutos % 60 > 0 ? " " + (minutos % 60) + " min" : "");
    }
}

// Actualiza disponibilidad y formularios de ocupación sin recargar la página.
async function actualizarEstadoSalas() {
    const panel = document.querySelector("#salas-panel[data-endpoint-estado]");
    if (!panel || panel.dataset.endpointEstado === "") {
        return;
    }

    const aviso = document.querySelector("#aviso-actualizacion");
    try {
        const respuesta = await fetch(panel.dataset.endpointEstado, {
            cache: "no-store",
            credentials: "same-origin"
        });
        if (!respuesta.ok) {
            throw new Error("HTTP " + respuesta.status);
        }

        const datos = await respuesta.json();
        if (!datos || !Array.isArray(datos.modulos) || !Array.isArray(datos.salas) || !datos.totales) {
            throw new Error("Respuesta de disponibilidad no válida");
        }

        for (const [estado, total] of Object.entries(datos.totales)) {
            const contador = document.querySelector('[data-total-estado="' + estado + '"]');
            if (contador) {
                contador.textContent = total;
            }
        }

        for (const modulo of datos.modulos) {
            const tarjeta = panel.querySelector('[data-live-module="' + modulo.id + '"]');
            if (!tarjeta) {
                continue;
            }

            for (const sala of datos.salas) {
                const contador = panel.querySelector('[data-live-sala="' + sala.id + '"]');
                if (contador) {
                    contador.textContent = sala.libres + " módulo(s) libre(s)";
                }
            }

            const firmaCambiada = tarjeta.dataset.liveSignature !== modulo.firma;
            tarjeta.dataset.liveSignature = modulo.firma;
            tarjeta.dataset.filtroEstado = modulo.estado;
            tarjeta.classList.remove("modulo-libre", "modulo-ocupado", "modulo-reservado");
            tarjeta.classList.add("modulo-" + modulo.estado);

            const insignia = tarjeta.querySelector("[data-live-status]");
            if (insignia) {
                insignia.className = "estado estado-" + modulo.estado;
                insignia.textContent = modulo.estado.charAt(0).toUpperCase() + modulo.estado.slice(1);
            }

            const formulario = tarjeta.querySelector("[data-live-ocupacion]");
            if (formulario) {
                formulario.hidden = modulo.estado === "ocupado" || modulo.bloqueado;
                if (modulo.estado === "reservado") {
                    formulario.dataset.confirmacion = "Atención: este módulo tiene una reserva próxima. ¿Quieres ocuparlo igualmente?";
                } else if (modulo.estado === "libre") {
                    formulario.dataset.confirmacion = formulario.dataset.confirmacionLibre;
                }
            }
            const avisoOcupado = tarjeta.querySelector("[data-live-no-disponible]");
            if (avisoOcupado) {
                avisoOcupado.hidden = modulo.estado !== "ocupado";
            }
            const avisoBloqueado = tarjeta.querySelector("[data-live-bloqueado]");
            if (avisoBloqueado) {
                avisoBloqueado.hidden = !modulo.bloqueado || modulo.estado === "ocupado";
            }
            const detalles = tarjeta.querySelector("[data-live-detail]");
            if (detalles && firmaCambiada) {
                detalles.hidden = true;
            }
        }

        if (aviso) {
            aviso.hidden = true;
            aviso.textContent = "";
        }
        aplicarFiltros();
    } catch (error) {
        if (aviso) {
            aviso.textContent = "No se pudo actualizar la disponibilidad. Comprueba la conexión o recarga la página.";
            aviso.hidden = false;
        }
    }
}

// ---------- 4b. GUARDAR VARIOS CAMBIOS DE GOLPE ----------
// En las tablas de gestión cada fila es un formulario de edición con data-lote="zonas" (o salas,
// tipos, modulos, usuarios). Así se puede tocar lo que haga falta en varias filas y guardarlo todo
// con un solo botón, en vez de guardar fila a fila (cada guardado recargaba la página y se perdía
// lo que se había escrito en las demás).
// No repito ninguna regla: cada fila se envía al mismo proceso PHP de siempre, que la valida
// en el servidor y la guarda como si se hubiera pulsado su botón «Guardar».

// Cómo estaba cada formulario al cargar la página, para saber cuáles se han tocado.
const valoresIniciales = new Map();
let formularioEnviandose = null;
let recargaPermitida = false;

// Junta en un texto los valores de los campos de un formulario (también los que están fuera
// de la etiqueta <form> pero apuntan a él con form="..."). Los campos ocultos no cuentan.
function valoresDe(formulario) {
    const valores = [];
    for (const campo of formulario.elements) {
        if (campo.name === "" || campo.type === "hidden" || campo.type === "submit" || campo.type === "button") {
            continue;
        }
        if (campo.type === "file") {
            valores.push(campo.name + "=" + campo.files.length);
        } else {
            valores.push(campo.name + "=" + campo.value);
        }
    }
    return valores.join("|");
}

function formulariosDelLote(lote) {
    return document.querySelectorAll('form[data-lote="' + lote + '"]');
}

function formulariosCambiados(lote) {
    const cambiados = [];
    for (const formulario of formulariosDelLote(lote)) {
        if (valoresDe(formulario) !== valoresIniciales.get(formulario)) {
            cambiados.push(formulario);
        }
    }
    return cambiados;
}

// La fila (o la tarjeta, en las salas) a la que pertenece el formulario.
function filaDe(formulario) {
    return formulario.closest("tr, article") || formulario.parentElement;
}

// Un nombre para poder decir de qué registro se habla en los mensajes.
function nombreDe(formulario) {
    const nombres = ["username", "nombre", "codigo"];
    for (const nombre of nombres) {
        const campo = formulario.elements.namedItem(nombre);
        if (campo && campo.value !== "") {
            return campo.value;
        }
    }
    return "un registro";
}

// Marca las filas tocadas y actualiza el contador y los botones de la barra.
function actualizarBarraLote(lote) {
    const cambiados = formulariosCambiados(lote);
    for (const formulario of formulariosDelLote(lote)) {
        const tocado = cambiados.indexOf(formulario) !== -1;
        filaDe(formulario).classList.toggle("fila-modificada", tocado);
    }

    const barra = document.querySelector('[data-barra-lote="' + lote + '"]');
    if (!barra) {
        return;
    }
    let texto = "Sin cambios pendientes";
    if (cambiados.length === 1) {
        texto = "1 cambio sin guardar";
    } else if (cambiados.length > 1) {
        texto = cambiados.length + " cambios sin guardar";
    }
    barra.querySelector("[data-contador-lote]").textContent = texto;
    barra.classList.toggle("hay-cambios", cambiados.length > 0);
    barra.querySelector("[data-guardar-lote]").disabled = cambiados.length === 0;
    barra.querySelector("[data-descartar-lote]").disabled = cambiados.length === 0;
}

// Se llama cada vez que se toca un campo: mira si ese campo es de una tabla con guardado en bloque.
function marcarCambio(campo) {
    const formulario = campo.form;
    if (!formulario || !formulario.dataset.lote) {
        return;
    }
    filaDe(formulario).classList.remove("fila-error");
    actualizarBarraLote(formulario.dataset.lote);
}

// Envía un formulario con fetch al mismo proceso de siempre. El proceso termina redirigiendo
// a la página con un aviso (correcto o error); lo leo de esa página para saber cómo ha ido.
async function enviarFormulario(formulario) {
    try {
        const respuesta = await fetch(formulario.action, {
            method: "POST",
            body: new FormData(formulario),
            credentials: "same-origin"
        });
        const pagina = new DOMParser().parseFromString(await respuesta.text(), "text/html");
        const aviso = pagina.querySelector(".aviso[role='status']:not([hidden])");
        if (!aviso) {
            return { correcto: false, texto: "el servidor no ha respondido como se esperaba (¿ha caducado la sesión?)" };
        }
        return { correcto: !aviso.classList.contains("aviso-error"), texto: aviso.textContent.trim() };
    } catch (error) {
        return { correcto: false, texto: "no se pudo conectar con el servidor" };
    }
}

// Pregunta una sola vez para todos los cambios.
async function preguntarLote(texto, textoBoton) {
    if (!window.Swal) {
        return window.confirm(texto);
    }
    const respuesta = await window.Swal.fire(Object.assign({}, COLORES_ALERTA, {
        title: "¿Guardar todos los cambios?",
        text: texto,
        icon: "question",
        showCancelButton: true,
        confirmButtonText: textoBoton,
        cancelButtonText: "No, volver"
    }));
    return respuesta.isConfirmed;
}

// Resumen final cuando alguna fila no se ha podido guardar: lista cuáles y por qué.
function mostrarFallosLote(guardados, fallos) {
    const lista = document.createElement("ul");
    lista.className = "lista-fallos";
    for (const fallo of fallos) {
        const elemento = document.createElement("li");
        elemento.textContent = fallo;
        lista.appendChild(elemento);
    }
    if (!window.Swal) {
        window.alert("Guardados: " + guardados + ". No se han guardado:\n" + fallos.join("\n"));
        return;
    }
    window.Swal.fire(Object.assign({}, COLORES_ALERTA, {
        title: "Se han guardado " + guardados + " y " + fallos.length + " no",
        html: lista,
        icon: "warning",
        confirmButtonText: "Entendido"
    }));
}

async function guardarLote(lote) {
    const cambiados = formulariosCambiados(lote);
    if (cambiados.length === 0) {
        return;
    }

    const texto = "Se guardarán " + cambiados.length + " registro(s) de una vez. ¿Continuar?";
    if (!(await preguntarLote(texto, "Sí, guardar todo"))) {
        return;
    }

    const barra = document.querySelector('[data-barra-lote="' + lote + '"]');
    const boton = barra.querySelector("[data-guardar-lote]");
    boton.disabled = true;
    boton.textContent = "Guardando...";

    // Una fila detrás de otra (no a la vez): así el servidor las trata en orden y, si dos
    // cambios dependen entre sí, el resultado es predecible.
    let guardados = 0;
    const fallos = [];
    for (const formulario of cambiados) {
        const resultado = await enviarFormulario(formulario);
        if (resultado.correcto) {
            guardados++;
            for (const campo of formulario.elements) {
                if (campo.type === "password") {
                    campo.value = "";
                }
            }
            valoresIniciales.set(formulario, valoresDe(formulario));
        } else {
            fallos.push(nombreDe(formulario) + ": " + resultado.texto);
            filaDe(formulario).classList.add("fila-error");
        }
    }

    boton.textContent = "Guardar todos los cambios";
    actualizarBarraLote(lote);

    if (fallos.length > 0) {
        mostrarFallosLote(guardados, fallos);
        return;
    }

    // Todo guardado: recargo una sola vez para que la página enseñe los datos definitivos.
    recargaPermitida = true;
    if (!window.Swal) {
        window.location.reload();
        return;
    }
    await window.Swal.fire(Object.assign({}, COLORES_ALERTA, {
        title: "Hecho",
        text: "Se han guardado " + guardados + " registro(s).",
        icon: "success",
        timer: 1400,
        showConfirmButton: false
    }));
    window.location.reload();
}

// Descartar = volver a cargar la página: es lo más sencillo para que todo quede como está guardado.
async function descartarLote(lote) {
    const texto = "Se perderán los cambios que no hayas guardado en esta tabla.";
    if (!(await preguntarLote(texto, "Sí, descartar"))) {
        return;
    }
    recargaPermitida = true;
    window.location.reload();
}

// Si se intenta salir con cambios sin guardar, el navegador avisa. La excepción es guardar una
// sola fila con su botón: en ese caso solo avisa si además había otras filas tocadas.
window.addEventListener("beforeunload", function (evento) {
    if (recargaPermitida) {
        return;
    }
    let pendientes = 0;
    for (const formulario of document.querySelectorAll("form[data-lote]")) {
        if (valoresDe(formulario) !== valoresIniciales.get(formulario)) {
            pendientes++;
        }
    }
    let permitidos = 0;
    if (formularioEnviandose !== null) {
        permitidos = 1;
    }
    if (pendientes > permitidos) {
        evento.preventDefault();
        evento.returnValue = "";
    }
});

for (const formulario of document.querySelectorAll("form[data-lote]")) {
    valoresIniciales.set(formulario, valoresDe(formulario));
}

// ---------- 4c. TABLAS EN PANTALLAS ESTRECHAS ----------
// En el móvil cada fila de una tabla se dibuja como una tarjeta (lo hace el CSS) y delante de cada
// dato hay que poner el nombre de su columna. Lo copio de la cabecera de la tabla en lugar de
// escribirlo a mano en cada celda; si una celda ya trae su data-titulo, se respeta.
function titularCeldasDeTablas() {
    for (const tabla of document.querySelectorAll("table.tabla-datos")) {
        const titulos = [];
        for (const encabezado of tabla.querySelectorAll("thead th")) {
            titulos.push(encabezado.textContent.trim());
        }
        for (const fila of tabla.querySelectorAll("tbody tr")) {
            const celdas = fila.children;
            for (let posicion = 0; posicion < celdas.length; posicion++) {
                if (!celdas[posicion].hasAttribute("data-titulo") && titulos[posicion]) {
                    celdas[posicion].setAttribute("data-titulo", titulos[posicion]);
                }
            }
        }
    }
}

// ---------- 4d. CALENDARIO: DETALLE DE UN BLOQUE Y RESERVAR EN UN HUECO ----------

// Pulsar un bloque de la línea del tiempo enseña todos los datos de esa reserva o grupo.
// Si la persona puede cancelarla o terminarla, la propia ventana trae el botón.
function mostrarDetalleEvento(bloque) {
    const datos = bloque.dataset;
    const filas = [
        ["Módulo", datos.modulo],
        ["Día", datos.fecha],
        ["Horario", datos.horario],
        ["Jugadores", datos.jugadores],
        ["Cliente", datos.cliente],
        ["Atiende", datos.atiende],
        ["Estado", datos.estado]
    ];

    if (!window.Swal) {
        window.alert(datos.tipo + "\n" + filas.map(function (fila) { return fila[0] + ": " + fila[1]; }).join("\n"));
        return;
    }

    // Construyo la lista con textContent (no con HTML en texto) para que ningún dato pueda inyectar código.
    const lista = document.createElement("dl");
    lista.className = "detalle-evento";
    for (const fila of filas) {
        const termino = document.createElement("dt");
        termino.textContent = fila[0];
        const valor = document.createElement("dd");
        valor.textContent = fila[1];
        lista.appendChild(termino);
        lista.appendChild(valor);
    }

    const opciones = {
        title: datos.tipo,
        html: lista,
        confirmButtonText: "Cerrar"
    };
    if (datos.accion === "cancelar") {
        opciones.showDenyButton = true;
        opciones.denyButtonColor = "#d9423b";
        opciones.denyButtonText = "Cancelar esta reserva";
    } else if (datos.accion === "terminar") {
        opciones.showDenyButton = true;
        opciones.denyButtonColor = "#d9423b";
        opciones.denyButtonText = "Terminar esta reserva";
    }

    window.Swal.fire(Object.assign({}, COLORES_ALERTA, opciones)).then(function (respuesta) {
        if (!respuesta.isDenied) {
            return;
        }
        // Mando lo mismo que el formulario de la agenda: el servidor vuelve a comprobar los permisos.
        const formulario = document.createElement("form");
        formulario.method = "post";
        formulario.action = "../procesos/finalizar_reserva.php";
        if (datos.accion === "cancelar") {
            formulario.action = "../procesos/cancelar_reserva.php";
        }
        const campos = { id_reserva: datos.idReserva, volver: "calendario", fecha: datos.fecha };
        for (const nombre in campos) {
            const campo = document.createElement("input");
            campo.type = "hidden";
            campo.name = nombre;
            campo.value = campos[nombre];
            formulario.appendChild(campo);
        }
        document.body.appendChild(formulario);
        formulario.submit();
    });
}

// Pulsar un hueco libre de la pista lleva a «Reservas» con el módulo, el día y la hora ya puestos.
// La pista enseña un tramo (de data-desde a data-hasta, en minutos) y la posición del clic dentro
// de su ancho dice el minuto. Lo redondeo hacia abajo a cuartos de hora.
function reservarEnHueco(pista, evento) {
    const caja = pista.getBoundingClientRect();
    const proporcion = (evento.clientX - caja.left) / caja.width;
    const desde = parseInt(pista.dataset.desde, 10);
    const hasta = parseInt(pista.dataset.hasta, 10);
    let minuto = Math.floor((desde + proporcion * (hasta - desde)) / 15) * 15;
    if (minuto < 0) {
        minuto = 0;
    }
    if (minuto > 1425) {
        minuto = 1425;
    }
    const horas = String(Math.floor(minuto / 60)).padStart(2, "0");
    const minutos = String(minuto % 60).padStart(2, "0");
    window.location.href = pista.dataset.reservarEn + "&hora=" + horas + ":" + minutos;
}

// ---------- 5. ARRANQUE ----------
// Se escuchan los eventos en todo el documento y se mira qué elemento los ha provocado.

document.addEventListener("submit", function (evento) {
    const formulario = evento.target;
    if (formulario.dataset.confirmado === "si") {
        return;
    }
    if (formulario.dataset.confirmacion) {
        evento.preventDefault();
        pedirConfirmacion(formulario);
    }
});

document.addEventListener("input", function (evento) {
    const campo = evento.target;
    marcarCambio(campo);
    if (campo.closest(".filtro-seccion")) {
        reiniciarPaginas();
        aplicarFiltros();
    }
    if (campo.form && campo.form.hasAttribute("data-formulario-reserva")) {
        ajustarReserva(campo.form, campo);
    }
});

document.addEventListener("change", function (evento) {
    const campo = evento.target;
    const formulario = campo.form;
    marcarCambio(campo);

    if (campo.closest(".filtro-seccion")) {
        reiniciarPaginas();
        aplicarFiltros();
    }
    if (formulario && formulario.hasAttribute("data-filtros-historial")) {
        ajustarFiltrosHistorial(formulario);
    }
    if (formulario && formulario.hasAttribute("data-formulario-reserva")) {
        ajustarReserva(formulario, campo);
    }
    // Vista previa de la imagen de una sala antes de subirla.
    if (campo.dataset.vistaPrevia && campo.files.length > 0) {
        const imagen = document.getElementById(campo.dataset.vistaPrevia);
        imagen.src = URL.createObjectURL(campo.files[0]);
        imagen.hidden = false;
    }
});

document.addEventListener("click", function (evento) {
    const bloqueEvento = evento.target.closest("[data-detalle-evento]");
    if (bloqueEvento) {
        mostrarDetalleEvento(bloqueEvento);
        return;
    }
    // Un clic en la pista que no es sobre un bloque es un hueco libre.
    const pistaReservable = evento.target.closest("[data-reservar-en]");
    if (pistaReservable) {
        reservarEnHueco(pistaReservable, evento);
        return;
    }

    const botonGuardarLote = evento.target.closest("[data-guardar-lote]");
    if (botonGuardarLote) {
        guardarLote(botonGuardarLote.dataset.guardarLote);
    }
    const botonDescartarLote = evento.target.closest("[data-descartar-lote]");
    if (botonDescartarLote) {
        descartarLote(botonDescartarLote.dataset.descartarLote);
    }

    const boton = evento.target.closest("[data-limpiar-filtro]");
    if (boton) {
        limpiarFiltros(boton);
    }

    const paso = evento.target.closest("[data-pagina-de]");
    if (paso) {
        const contenedor = document.getElementById(paso.dataset.paginaDe);
        contenedor.dataset.pagina = String((parseInt(contenedor.dataset.pagina, 10) || 1) + parseInt(paso.dataset.paginaSalto, 10));
        paginar();
        // Vuelvo al principio de la tabla para no quedarme a mitad de la página nueva.
        (contenedor.closest(".tabla-desplazable") || contenedor).scrollIntoView({ block: "nearest" });
    }

    if (evento.target.closest("[data-cerrar-detalles]")) {
        evento.target.closest("details").open = false;
    }

    const flecha = evento.target.closest("[data-zona-paso]");
    if (flecha) {
        const carrusel = document.querySelector(".carrusel-zonas");
        carrusel.scrollBy({ left: parseInt(flecha.dataset.zonaPaso, 10) * carrusel.clientWidth, behavior: "smooth" });
    }

    const pestana = evento.target.closest(".pestanas-zonas a");
    if (pestana) {
        evento.preventDefault();
        irAZona(pestana);
    }
});

const carruselZonas = document.querySelector(".carrusel-zonas");
if (carruselZonas) {
    carruselZonas.addEventListener("scroll", marcarZonaVisible, { passive: true });
    // Si una sala se abre o se cierra, o llegan datos nuevos, la altura se reajusta.
    new ResizeObserver(marcarZonaVisible).observe(carruselZonas.firstElementChild);
    for (const zona of carruselZonas.children) {
        zona.addEventListener("toggle", marcarZonaVisible, true);
    }
    marcarZonaVisible();
}

titularCeldasDeTablas();
mostrarMensajeResultado();
aplicarFiltros();
const formularioHistorial = document.querySelector("[data-filtros-historial]");
if (formularioHistorial) {
    ajustarFiltrosHistorial(formularioHistorial);
}
const formularioReserva = document.querySelector("[data-formulario-reserva]");
if (formularioReserva) {
    ajustarReserva(formularioReserva, null);
}
if (document.querySelector("#salas-panel[data-endpoint-estado]:not([data-endpoint-estado=''])")) {
    actualizarEstadoSalas();
    window.setInterval(actualizarEstadoSalas, 30000);
}
