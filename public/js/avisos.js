import { ApiError } from "./api.js";

const CLAVE_AVISO = "aviso-pendiente";
const contenedor = document.getElementById("aviso");
let temporizador = null;

export function mostrarAviso(mensaje, tipo = "exito") {
  if (!contenedor) {
    return;
  }

  clearTimeout(temporizador);
  contenedor.textContent = mensaje;
  contenedor.className = `aviso aviso--${tipo}`;
  contenedor.hidden = false;

  if (tipo === "exito") {
    temporizador = setTimeout(ocultarAviso, 6000);
  }
}

export function ocultarAviso() {
  if (!contenedor) {
    return;
  }

  clearTimeout(temporizador);
  contenedor.hidden = true;
  contenedor.textContent = "";
}

export function guardarAvisoPendiente(mensaje) {
  try {
    sessionStorage.setItem(CLAVE_AVISO, mensaje);
  } catch {
    // Sin almacenamiento disponible: se pierde el aviso, pero la acción ya se hizo.
  }
}

function mostrarAvisoPendiente() {
  try {
    const mensaje = sessionStorage.getItem(CLAVE_AVISO);

    if (mensaje) {
      sessionStorage.removeItem(CLAVE_AVISO);
      mostrarAviso(mensaje, "exito");
    }
  } catch {}
}

export function textoDeError(error) {
  if (!(error instanceof ApiError)) {
    console.error(error);
    return "Ha ocurrido un error inesperado en la página.";
  }

  const partes = [error.message];
  const detalles = Object.values(error.errores);

  if (detalles.length > 0) {
    partes.push(detalles.join(" "));
  }

  if (error.referencia) {
    partes.push(`Referencia: ${error.referencia}.`);
  }

  return partes.join(" ");
}

mostrarAvisoPendiente();
