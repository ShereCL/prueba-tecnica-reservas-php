import { apiFetch } from "./api.js";
import { mostrarAviso, textoDeError } from "./avisos.js";
import { cancelarReserva } from "./cancelar.js";

const ESTADOS = ["pendiente", "confirmada", "cancelada"];

const boton = document.getElementById("boton-cancelar");
const etiquetaEstado = document.getElementById("detalle-estado");
const listaEventos = document.getElementById("detalle-eventos");

function capitalizar(texto) {
  return texto.charAt(0).toUpperCase() + texto.slice(1);
}

function formatearFechaHora(valor) {
  const [fecha, hora = ""] = String(valor).split(" ");
  const [anio, mes, dia] = fecha.split("-");
  return `${dia}/${mes}/${anio} ${hora.slice(0, 5)}`.trim();
}

function crearEvento(evento) {
  const item = document.createElement("li");

  const tipo = document.createElement("strong");
  tipo.textContent = capitalizar(evento.tipo);

  const fecha = document.createElement("small");
  fecha.textContent = `(${formatearFechaHora(evento.fecha_creacion)})`;

  item.append(tipo, `: ${evento.descripcion} `, fecha);

  return item;
}

function pintar(reserva) {
  etiquetaEstado.textContent = capitalizar(reserva.estado);
  etiquetaEstado.className = ESTADOS.includes(reserva.estado)
    ? `estado estado--${reserva.estado}`
    : "estado";

  boton.hidden = reserva.estado === "cancelada";
  listaEventos.replaceChildren(...reserva.eventos.map(crearEvento));
}

async function iniciar() {
  if (!boton || !etiquetaEstado || !listaEventos) {
    return;
  }

  const id = boton.dataset.id;
  const huesped = boton.dataset.huesped;

  async function refrescar() {
    try {
      const { data } = await apiFetch(
        `/api/reservas/${encodeURIComponent(id)}`,
      );
      pintar(data);
    } catch (error) {
      mostrarAviso(textoDeError(error), "error");
    }
  }

  boton.addEventListener("click", async () => {
    boton.disabled = true;

    const { resultado, reserva } = await cancelarReserva({ id, huesped });

    if (resultado === "cancelada") {
      pintar(reserva);
    } else if (resultado === "desactualizada") {
      await refrescar();
    }

    boton.disabled = false;
  });
}

iniciar();
