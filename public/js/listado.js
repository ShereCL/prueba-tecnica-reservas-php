import { apiFetch } from "./api.js";
import { mostrarAviso, ocultarAviso, textoDeError } from "./avisos.js";
import { cancelarReserva } from "./cancelar.js";

const ESTADOS = ["pendiente", "confirmada", "cancelada"];
const COLUMNAS = 8;
const RETARDO_BUSQUEDA_MS = 300;

const formulario = document.getElementById("form-filtros");
const cuerpoTabla = document.getElementById("tabla-reservas-cuerpo");
const contenedorTabla = document.querySelector(".tabla-contenedor");
const botonFiltrar = formulario?.querySelector('button[type="submit"]');
const enlaceLimpiar = document.getElementById("limpiar-filtros");

const formatoImporte = new Intl.NumberFormat("es-ES", {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
  useGrouping: "always",
});

let controladorActual = null;
let temporizadorBusqueda = null;

function capitalizar(texto) {
  return texto.charAt(0).toUpperCase() + texto.slice(1);
}

function formatearFecha(iso) {
  const [anio, mes, dia] = String(iso).split("-");
  return `${dia}/${mes}/${anio}`;
}

function celda(texto, clase = "") {
  const td = document.createElement("td");
  td.textContent = texto;
  if (clase !== "") {
    td.className = clase;
  }
  return td;
}

function celdaAcciones(reserva) {
  const td = document.createElement("td");

  if (reserva.estado !== "cancelada") {
    const boton = document.createElement("button");
    boton.type = "button";
    boton.className = "boton-cancelar";
    boton.dataset.id = String(reserva.id);
    boton.dataset.huesped = reserva.nombre_huesped;
    boton.textContent = "Cancelar";
    td.append(boton);
  }

  return td;
}

function crearFila(reserva) {
  const fila = document.createElement("tr");

  const etiqueta = document.createElement("span");
  etiqueta.className = ESTADOS.includes(reserva.estado)
    ? `estado estado--${reserva.estado}`
    : "estado";
  etiqueta.textContent = capitalizar(reserva.estado);
  const celdaEstado = document.createElement("td");
  celdaEstado.append(etiqueta);

  const enlace = document.createElement("a");
  enlace.href = `/reservas/${encodeURIComponent(reserva.id)}`;
  enlace.textContent = "Ver";
  enlace.className = "boton-secundario boton-secundario--sm";
  const celdaDetalle = document.createElement("td");
  celdaDetalle.append(enlace);

  fila.append(
    celda(reserva.nombre_huesped),
    celda(reserva.nombre_alojamiento),
    celda(formatearFecha(reserva.fecha_entrada)),
    celda(formatearFecha(reserva.fecha_salida)),
    celdaEstado,
    celda(`${formatoImporte.format(Number(reserva.importe))} €`, "num"),
    celdaDetalle,
    celdaAcciones(reserva),
  );

  return fila;
}

function pintarTabla(reservas) {
  if (reservas.length === 0) {
    const fila = document.createElement("tr");
    const vacia = celda("No hay reservas que coincidan.");
    vacia.colSpan = COLUMNAS;
    fila.append(vacia);
    cuerpoTabla.replaceChildren(fila);
    return;
  }

  cuerpoTabla.replaceChildren(...reservas.map(crearFila));
}

function leerFiltros() {
  const params = new URLSearchParams();

  for (const [clave, valor] of new FormData(formulario)) {
    const texto = String(valor).trim();
    if (texto !== "") {
      params.set(clave, texto);
    }
  }

  return params;
}

function establecerCargando(activo) {
  contenedorTabla.setAttribute("aria-busy", String(activo));
  contenedorTabla.classList.toggle("cargando", activo);
  botonFiltrar.textContent = activo ? "Cargando…" : "Filtrar";
}

async function cargar({ conservarAviso = false } = {}) {
  controladorActual?.abort();
  const controlador = new AbortController();
  controladorActual = controlador;

  const query = leerFiltros().toString();

  establecerCargando(true);

  if (!conservarAviso) {
    ocultarAviso();
  }

  try {
    const { data } = await apiFetch(
      `/api/reservas${query ? `?${query}` : ""}`,
      {
        signal: controlador.signal,
      },
    );

    pintarTabla(data);
    history.replaceState(null, "", query ? `/?${query}` : "/");
  } catch (error) {
    if (error.name === "AbortError") {
      return;
    }
    mostrarAviso(textoDeError(error), "error");
  } finally {
    if (controladorActual === controlador) {
      establecerCargando(false);
    }
  }
}

function limpiarFiltros() {
  for (const campo of formulario.elements) {
    if (campo.name) {
      campo.value = "";
    }
  }
  cargar();
}

async function manejarCancelacion(evento) {
  const boton = evento.target.closest(".boton-cancelar");

  if (!boton || !cuerpoTabla.contains(boton)) {
    return;
  }

  boton.disabled = true;

  const { resultado } = await cancelarReserva({
    id: boton.dataset.id,
    huesped: boton.dataset.huesped,
  });

  if (resultado === "cancelada" || resultado === "desactualizada") {
    await cargar({ conservarAviso: true });
  } else {
    boton.disabled = false;
  }
}

function iniciar() {
  if (!formulario || !cuerpoTabla || !contenedorTabla || !botonFiltrar) {
    return;
  }

  formulario.addEventListener("submit", (evento) => {
    evento.preventDefault();
    clearTimeout(temporizadorBusqueda);
    cargar();
  });

  formulario.addEventListener("change", (evento) => {
    if (evento.target.type !== "search") {
      cargar();
    }
  });

  formulario.addEventListener("input", (evento) => {
    if (evento.target.type === "search") {
      clearTimeout(temporizadorBusqueda);
      temporizadorBusqueda = setTimeout(cargar, RETARDO_BUSQUEDA_MS);
    }
  });

  enlaceLimpiar?.addEventListener("click", (evento) => {
    evento.preventDefault();
    clearTimeout(temporizadorBusqueda);
    limpiarFiltros();
  });

  cuerpoTabla.addEventListener("click", manejarCancelacion);
}

iniciar();
