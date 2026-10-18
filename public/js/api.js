export class ApiError extends Error {
  constructor(mensaje, { status = 0, errores = {}, referencia = null } = {}) {
    super(mensaje);
    this.name = "ApiError";
    this.status = status;
    this.errores = errores;
    this.referencia = referencia;
  }
}

export async function apiFetch(
  url,
  { signal, headers = {}, ...opciones } = {},
) {
  let respuesta;

  try {
    respuesta = await fetch(url, {
      ...opciones,
      signal,
      headers: { Accept: "application/json", ...headers },
    });
  } catch (error) {
    if (error.name === "AbortError") {
      throw error;
    }

    if (error instanceof TypeError) {
      console.error("Fallo de red en fetch:", error);
      throw new ApiError(
        "No se pudo conectar con el servidor. Comprueba la conexión e inténtalo de nuevo.",
      );
    }

    throw error;
  }

  let cuerpo = null;
  const tipo = respuesta.headers.get("Content-Type") ?? "";

  if (tipo.includes("application/json")) {
    try {
      cuerpo = await respuesta.json();
    } catch (error) {
      if (error.name === "AbortError") {
        throw error;
      }
      cuerpo = null;
    }
  }

  if (!respuesta.ok) {
    throw new ApiError(
      cuerpo?.error ??
        `El servidor respondió con un error (${respuesta.status}).`,
      {
        status: respuesta.status,
        errores: cuerpo?.errores ?? {},
        referencia: cuerpo?.referencia ?? null,
      },
    );
  }

  if (cuerpo === null) {
    throw new ApiError(
      "La respuesta del servidor no tiene el formato esperado.",
      {
        status: respuesta.status,
      },
    );
  }

  return cuerpo;
}
