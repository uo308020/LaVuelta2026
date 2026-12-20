class Ciclista {
    constructor(dorsal, nombre, apellidos, fechaNacimiento, nacionalidad, codigoNacionalidad) {
        this.dorsal = dorsal;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
        this.nacionalidad = nacionalidad;
        this.codigoNacionalidad = codigoNacionalidad;
    }

    getNombreCompleto() {
        return `${this.nombre} – ${this.apellidos}`;
    }

    getDorsal() {
        return `${this.dorsal}`;
    }

    getInformacionAdicional() {
        return `${this.fechaNacimiento}, ${this.nacionalidad}`;
    }
}

class Equipo {
    constructor(nombre, codigoUCI, pais) {
        this.nombre = nombre;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
    }

    rellenarAtributos() {
        this.director = "Enrico Poitschke";
        this.categoria = "UCI WorldTeam";
        this.paginaWeb = "https://www.lavuelta.es/es/equipo/RBH/red-bull-bora-hansgrohe";
    }

    datosBasicos() {
        return `${this.nombre} (${this.codigoUCI})`;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `<ul><li>Director deportivo: ${this.director}</li><li>Categoría: ${this.categoria}</li></ul>`;
    }

    getPaginaWeb() {
        const seccion = document.querySelector("main > section");
        const parrafo = document.createElement("p");
        parrafo.insertAdjacentHTML("beforeend", `Ficha del equipo en La Vuelta: <a href="${this.paginaWeb}" title="Ficha de ${this.nombre} en la web oficial de La Vuelta">${this.paginaWeb}</a>`);
        seccion.appendChild(parrafo);
    }

    async leerEquipo() {
        const respuesta = await fetch("js/lavuelta.json");
        const datos = await respuesta.json();
        const miEquipo = datos.equipos.find(equipo => equipo.codigo_uci === this.codigoUCI);
        this.alinearCiclistas(miEquipo);
    }

    alinearCiclistas(equipoLeido) {
        this.alineacion = [];
        equipoLeido.corredores.forEach(corredor => {
            const ciclista = new Ciclista(corredor.dorsal, corredor.nombre, corredor.apellidos,
                corredor.fecha_nacimiento, corredor.nacionalidad, corredor.nacionalidad_codigo);
            this.alineacion.push(ciclista);
        })
    }

    mostrarAlineacion() {
        const seccionAlineacion = document.querySelector("main > section:last-of-type");
        this.alineacion.sort((a, b) => a.dorsal - b.dorsal);
        this.alineacion.forEach(ciclista => {
            const articulo = `<article>
                <h4>${ciclista.getNombreCompleto()}</h4>
                <img src="multimedia/iconoCiclista128.png" alt="Icono del ciclista ${ciclista.getNombreCompleto()}" width="128" height="128" />
                <p>Dorsal ${ciclista.getDorsal()}</p>
                <p>${ciclista.getInformacionAdicional()}</p>
            </article>`;
            seccionAlineacion.insertAdjacentHTML("beforeend", articulo);
        });
    }
}

const equipo = new Equipo("Red Bull-BORA-hansgrohe", "RBH", "Alemania");
equipo.rellenarAtributos();

const seccion = document.createElement("section");
seccion.insertAdjacentHTML("beforeend", `<h3>${equipo.datosBasicos()}, ${equipo.getPais()}</h3>`);
seccion.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

const titulo = document.querySelector("main > h2");
titulo.insertAdjacentElement("afterend", seccion);

equipo.getPaginaWeb();
equipo.leerEquipo().then(() => equipo.mostrarAlineacion());
