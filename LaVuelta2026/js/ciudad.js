class Ciudad {
    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
    }

    rellenarAtributos() {
        this.poblacion = 112119;
        this.coordenadas = { latitud: 37.769220, longitud: -3.790280 };
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `<ul><li>Gentilicio: ${this.gentilicio}</li><li>Población: ${this.poblacion}</li></ul>`;
    }

    getMeteorologia() {
        const apikey = "1f4e90102520a75ea3aed52cdbe656c8";
        const url = "https://api.openweathermap.org/data/2.5/weather?lat=" + this.coordenadas.latitud +
            "&lon=" + this.coordenadas.longitud + "&mode=xml&units=metric&lang=es&appid=" + apikey;
        $.ajax({
            dataType: "xml",
            url: url,
            method: "GET",
            success: function (datos) {
                this.procesarXML(datos);
            }.bind(this),
            error: function () {
                const seccion = $("<section></section>");
                seccion.append($("<h3></h3>").text(this.tituloMeteorologia()));
                seccion.append($("<p></p>").text("No se ha podido obtener la información meteorológica de OpenWeatherMap."));
                $("main").append(seccion);
            }.bind(this)
        });
    }

    procesarXML(datos) {
        this.meteorologia = {
            temperatura: $("temperature", datos).attr("value"),
            sensacion: $("feels_like", datos).attr("value"),
            humedad: $("humidity", datos).attr("value"),
            presion: $("pressure", datos).attr("value"),
            velocidadViento: $("speed", datos).attr("value"),
            direccionViento: $("direction", datos).attr("value"),
            nombreDireccionViento: $("direction", datos).attr("name"),
            amanecer: new Date($("sun", datos).attr("rise") + "Z").toLocaleTimeString("es-ES"),
            atardecer: new Date($("sun", datos).attr("set") + "Z").toLocaleTimeString("es-ES"),
            icono: $("weather", datos).attr("icon"),
            descripcion: $("weather", datos).attr("value")
        };
        this.mostrarMeteorologia();
    }

    tituloMeteorologia() {
        const hoy = new Date().toLocaleDateString("es-ES", { day: "2-digit", month: "2-digit", year: "numeric" });
        return "El tiempo meteorológico hoy (" + hoy + ")";
    }

    mostrarMeteorologia() {
        const m = this.meteorologia;
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text(this.tituloMeteorologia()));
        seccion.append($("<img />")
            .attr("src", "https://openweathermap.org/img/wn/" + m.icono + "@2x.png")
            .attr("alt", "Icono del tiempo: " + m.descripcion)
            .attr("width", "100")
            .attr("height", "100"));
        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Temperatura: " + m.temperatura + " ºC"));
        lista.append($("<li></li>").text("Sensación térmica: " + m.sensacion + " ºC"));
        lista.append($("<li></li>").text("Humedad: " + m.humedad + " %"));
        lista.append($("<li></li>").text("Presión atmosférica: " + m.presion + " hPa"));
        lista.append($("<li></li>").text("Velocidad del viento: " + m.velocidadViento + " m/s"));
        lista.append($("<li></li>").text("Dirección del viento: " + m.direccionViento + " grados (" + m.nombreDireccionViento + ")"));
        lista.append($("<li></li>").text("Salida del sol: " + m.amanecer));
        lista.append($("<li></li>").text("Puesta del sol: " + m.atardecer));
        seccion.append(lista);
        $("main").append(seccion);
    }

    escribeCoordenadas() {
        const seccion = document.querySelector("main > section");
        const parrafo = document.createElement("p");
        parrafo.textContent = `Coordenadas del centro: latitud ${this.coordenadas.latitud}, longitud ${this.coordenadas.longitud}`;
        seccion.appendChild(parrafo);
    }
}

const ciudad = new Ciudad("Jaén", "España", "jiennense");
ciudad.rellenarAtributos();

const seccion = document.createElement("section");
seccion.insertAdjacentHTML("beforeend", `<h3>${ciudad.getCiudad()}, ${ciudad.getPais()}</h3>`);
seccion.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

const titulo = document.querySelector("main > h2");
titulo.insertAdjacentElement("afterend", seccion);

ciudad.escribeCoordenadas();
ciudad.getMeteorologia();
