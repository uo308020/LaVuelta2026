class Formulario {
    constructor() {
        this.puntuacion = 0;
        const boton = document.querySelector('form button[type="submit"]');
        boton.addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {
        event.preventDefault();
        const form = event.target.closest("form");
        if (!form.reportValidity()) {
            return;
        }
        this.puntuacion = 0;

        const numero = form.querySelector('input[name="numero-etapa"]').value;
        if (Number(numero) === 14) {
            this.puntuacion++;
        }

        const fecha = form.querySelector('input[name="fecha"]').value;
        if (fecha === "2026-09-05") {
            this.puntuacion++;
        }

        const salida = form.querySelector('select[name="salida"]').value;
        if (salida === "Jaén") {
            this.puntuacion++;
        }

        const llegada = form.querySelector('select[name="llegada"]').value;
        if (llegada === "Sierra de la Pandera") {
            this.puntuacion++;
        }

        const tipo = form.querySelector('input[name="tipo"]:checked');
        if (tipo !== null && tipo.value === "montaña") {
            this.puntuacion++;
        }

        const hito = form.querySelector('input[name="hito"]:checked');
        if (hito !== null && hito.value === "puerto") {
            this.puntuacion++;
        }

        const longitud = form.querySelector('input[name="longitud"]').value;
        if (Number(longitud) === 154.5) {
            this.puntuacion++;
        }

        const desnivel = form.querySelector('input[name="desnivel"]').value;
        if (Number(desnivel) === 4338) {
            this.puntuacion++;
        }

        this.dureza = form.querySelector('input[name="dureza"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="usuario"]').value;

        this.calificar();
    }

    calificar() {
        if (this.resultado) {
            this.resultado.remove();
        }
        this.resultado = document.createElement("p");
        this.resultado.textContent = `${this.usuario} has obtenido ${this.puntuacion} puntos, la dureza que has asignado a la etapa es ${this.dureza} y tu descripción ${this.descripcion}`;
        document.querySelector("form").insertAdjacentElement("afterend", this.resultado);
    }
}

const formulario = new Formulario();
