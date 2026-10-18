let dialogo = null;
let partes = null;

function crearDialogo() {
  const el = document.createElement("dialog");
  el.className = "dialogo";
  el.setAttribute("aria-labelledby", "dialogo-titulo");
  el.setAttribute("aria-describedby", "dialogo-mensaje");

  const formulario = document.createElement("form");
  formulario.method = "dialog";
  formulario.className = "dialogo__contenido";

  const titulo = document.createElement("h2");
  titulo.id = "dialogo-titulo";

  const mensaje = document.createElement("p");
  mensaje.id = "dialogo-mensaje";

  const acciones = document.createElement("div");
  acciones.className = "dialogo__acciones";

  const botonCancelar = document.createElement("button");
  botonCancelar.type = "submit";
  botonCancelar.value = "cancelar";
  botonCancelar.className = "boton-secundario";

  const botonConfirmar = document.createElement("button");
  botonConfirmar.type = "submit";
  botonConfirmar.value = "confirmar";
  botonConfirmar.className = "boton-peligro";

  acciones.append(botonCancelar, botonConfirmar);
  formulario.append(titulo, mensaje, acciones);
  el.append(formulario);

  el.addEventListener("click", (evento) => {
    if (evento.target === el) {
      el.close("cancelar");
    }
  });

  document.body.append(el);

  return { el, partes: { titulo, mensaje, botonCancelar, botonConfirmar } };
}

export function confirmar({
  titulo,
  mensaje,
  textoConfirmar = "Confirmar",
  textoCancelar = "Volver",
}) {
  if (typeof HTMLDialogElement === "undefined") {
    return Promise.resolve(window.confirm(`${titulo}\n\n${mensaje}`));
  }

  if (dialogo === null) {
    ({ el: dialogo, partes } = crearDialogo());
  }

  partes.titulo.textContent = titulo;
  partes.mensaje.textContent = mensaje;
  partes.botonConfirmar.textContent = textoConfirmar;
  partes.botonCancelar.textContent = textoCancelar;

  return new Promise((resolve) => {
    dialogo.addEventListener(
      "close",
      () => resolve(dialogo.returnValue === "confirmar"),
      { once: true },
    );

    dialogo.returnValue = "";
    dialogo.showModal();
    partes.botonCancelar.focus();
  });
}
