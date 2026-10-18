import { apiFetch, ApiError } from "./api.js";
import {
  guardarAvisoPendiente,
  mostrarAviso,
  ocultarAviso,
  textoDeError,
} from "./avisos.js";

const CAMPOS = [
  "nombre_huesped",
  "email_huesped",
  "nombre_alojamiento",
  "fecha_entrada",
  "fecha_salida",
  "importe",
  "notas",
];
const OBLIGATORIOS = CAMPOS.filter((nombre) => nombre !== "notas");
const LIMITES = {
  nombre_huesped: 150,
  email_huesped: 255,
  nombre_alojamiento: 150,
  notas: 1000,
};

const FORMATO_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const FORMATO_IMPORTE = /^\d{1,8}([.,]\d{1,2})?$/;

const formulario = document.getElementById("form-reserva");
const boton = formulario?.querySelector('button[type="submit"]');
let enviando = false;

function leerValores() {
  const valores = {};

  for (const nombre of CAMPOS) {
    valores[nombre] = formulario.elements[nombre].value.trim();
  }

  return valores;
}

function validar(valores) {
  const errores = {};

  for (const nombre of OBLIGATORIOS) {
    if (valores[nombre] === "") {
      errores[nombre] = "Este campo es obligatorio.";
    }
  }

  for (const [nombre, maximo] of Object.entries(LIMITES)) {
    if (!errores[nombre] && valores[nombre].length > maximo) {
      errores[nombre] = `No puede superar los ${maximo} caracteres.`;
    }
  }

  if (!errores.email_huesped && !FORMATO_EMAIL.test(valores.email_huesped)) {
    errores.email_huesped = "El email no tiene un formato válido.";
  }

  if (!errores.importe && !FORMATO_IMPORTE.test(valores.importe)) {
    errores.importe =
      "Introduce un importe válido, con hasta 2 decimales (por ejemplo 125,50).";
  }

  if (
    !errores.fecha_entrada &&
    !errores.fecha_salida &&
    valores.fecha_salida <= valores.fecha_entrada
  ) {
    errores.fecha_salida =
      "La fecha de salida debe ser posterior a la de entrada.";
  }

  return errores;
}

function construirPayload(valores) {
  const payload = {
    nombre_huesped: valores.nombre_huesped,
    email_huesped: valores.email_huesped,
    nombre_alojamiento: valores.nombre_alojamiento,
    fecha_entrada: valores.fecha_entrada,
    fecha_salida: valores.fecha_salida,
    importe: valores.importe.replace(",", "."),
  };

  if (valores.notas !== "") {
    payload.notas = valores.notas;
  }

  return payload;
}

function limpiarError(nombre) {
  const control = formulario.elements[nombre];
  const mensaje = document.getElementById(`error-${nombre}`);

  if (!control || !mensaje) {
    return;
  }

  control.removeAttribute("aria-invalid");
  mensaje.textContent = "";
  mensaje.hidden = true;
}

function limpiarErrores() {
  CAMPOS.forEach(limpiarError);
}

//pinta cada error bajo su campo
//devuelve los mensajes de campos que no existen en el formulario
function pintarErrores(errores) {
  const sobrantes = [];
  let primero = null;

  for (const [nombre, texto] of Object.entries(errores)) {
    const control = CAMPOS.includes(nombre)
      ? formulario.elements[nombre]
      : null;
    const mensaje = document.getElementById(`error-${nombre}`);

    if (!control || !mensaje) {
      sobrantes.push(String(texto));
      continue;
    }

    mensaje.textContent = texto;
    mensaje.hidden = false;
    control.setAttribute("aria-invalid", "true");
    primero ??= control;
  }

  primero?.focus();

  return sobrantes;
}

function manejarError(error) {
  if (
    error instanceof ApiError &&
    error.status === 400 &&
    Object.keys(error.errores).length > 0
  ) {
    const sobrantes = pintarErrores(error.errores);
    const extra = sobrantes.length > 0 ? ` ${sobrantes.join(" ")}` : "";

    mostrarAviso(`Revisa los campos marcados.${extra}`, "error");
    return;
  }

  mostrarAviso(textoDeError(error), "error");
}

function establecerEnviando(activo) {
  enviando = activo;
  boton.disabled = activo;
  boton.textContent = activo ? "Guardando…" : "Crear reserva";
  formulario.setAttribute("aria-busy", String(activo));
}

async function enviar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  limpiarErrores();
  ocultarAviso();

  const valores = leerValores();
  const errores = validar(valores);

  if (Object.keys(errores).length > 0) {
    pintarErrores(errores);
    mostrarAviso("Revisa los campos marcados.", "error");
    return;
  }

  establecerEnviando(true);

  try {
    const { data } = await apiFetch("/api/reservas", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(construirPayload(valores)),
    });

    guardarAvisoPendiente(
      `Reserva de ${data.nombre_huesped} creada correctamente.`,
    );
    window.location.assign(`/reservas/${encodeURIComponent(data.id)}`);
  } catch (error) {
    manejarError(error);
    establecerEnviando(false);
  }
}

function iniciar() {
  if (!formulario || !boton) {
    return;
  }

  formulario.addEventListener("submit", enviar);

  formulario.addEventListener("input", (evento) => {
    if (evento.target.name) {
      limpiarError(evento.target.name);
    }
  });

  //si se vuelve atrás desde el detalle, el navegador puede restaurar el botón bloqueado
  window.addEventListener("pageshow", (evento) => {
    if (evento.persisted) {
      establecerEnviando(false);
    }
  });
}

iniciar();
