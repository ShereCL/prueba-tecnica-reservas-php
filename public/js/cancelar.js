import { apiFetch, ApiError } from "./api.js";
import { mostrarAviso, textoDeError } from "./avisos.js";
import { confirmar } from "./confirmar.js";

/**
 * Pide confirmación y cancela la reserva.
 * Devuelve-> resultado, reserva, donde resultado es:
 *  cancelada: el servidor la canceló
 *  omitida: el usuario no confirmó
 *  desactualizada: la reserva ya había cambiado(409) o no existe(404)
 *  error: cualquier otro fallo
 */
export async function cancelarReserva({ id, huesped }) {
  const confirmado = await confirmar({
    titulo: "¿Cancelar la reserva?",
    mensaje: `Se cancelará la reserva de ${huesped}. Esta acción no se puede deshacer.`,
    textoConfirmar: "Sí, cancelar reserva",
    textoCancelar: "No, volver",
  });

  if (!confirmado) {
    return { resultado: "omitida", reserva: null };
  }

  try {
    const { data } = await apiFetch(
      `/api/reservas/${encodeURIComponent(id)}/estado`,
      {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ estado: "cancelada" }),
      },
    );

    mostrarAviso(`Reserva de ${huesped} cancelada.`, "exito");

    return { resultado: "cancelada", reserva: data };
  } catch (error) {
    mostrarAviso(textoDeError(error), "error");

    const desactualizada =
      error instanceof ApiError &&
      (error.status === 409 || error.status === 404);

    return {
      resultado: desactualizada ? "desactualizada" : "error",
      reserva: null,
    };
  }
}
