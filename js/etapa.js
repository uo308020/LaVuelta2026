class Etapa {

    constructor() {
        const selector = document.querySelector("input#archivoXML");
        selector.addEventListener("change", function (evento) {
            this.cargarArchivo(evento.target.files);
        }.bind(this));
    }

    cargarArchivo(files) {
        const archivo = files[0];
        const lector = new FileReader();
        lector.onload = function () {
            this.xml = new DOMParser().parseFromString(lector.result, "application/xml");
            this.procesarXML();
        }.bind(this);
        lector.readAsText(archivo);
    }

    procesarXML() {
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();
        const cargador = new CargadorKML("xml/etapa.kml");
        cargador.leerArchivoKML();
        this.limpiarSelector();
    }

    actualizarTitulo() {
        const numero = this.xml.querySelector("numero").textContent;
        const salida = this.xml.querySelector("salida > lugar").textContent;
        const meta = this.xml.querySelector("meta > lugar").textContent;
        const partes = this.xml.querySelector("fecha").textContent.split("-");
        const fecha = partes[2] + "/" + partes[1] + "/" + partes[0];
        document.querySelector("main > h2").textContent = "Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")";
    }

    textoPunto(punto) {
        const lugar = this.xml.querySelector(punto + " > lugar").textContent;
        const longitud = this.xml.querySelector(punto + " longitud_geo").textContent;
        const latitud = this.xml.querySelector(punto + " latitud").textContent;
        const altitud = this.xml.querySelector(punto + " altitud").textContent;
        return lugar + " (longitud: " + longitud + "°, latitud: " + latitud + "°, altitud: " + altitud + " m)";
    }

    generarInformacionGeneral() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Datos"));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Longitud: " + this.xml.querySelector("longitud").textContent + " km"));
        lista.append($("<li></li>").text("Desnivel: " + this.xml.querySelector("desnivel").textContent + " m"));
        lista.append($("<li></li>").text("Tiempo del ganador: " + this.xml.querySelector("tiempo_ganador").textContent));
        lista.append($("<li></li>").text("Salida: " + this.textoPunto("salida")));
        lista.append($("<li></li>").text("Meta: " + this.textoPunto("meta")));
        seccion.append(lista);

        seccion.append($("<h4></h4>").text("Referencias"));
        const referencias = $("<ul></ul>");
        $("referencia", this.xml).each(function () {
            const url = $(this).text();
            const enlace = $("<a></a>")
                .attr("href", url)
                .attr("target", "_blank")
                .attr("title", "Abrir la referencia en una nueva pestaña")
                .text(url);
            referencias.append($("<li></li>").append(enlace));
        });
        seccion.append(referencias);

        $("main").append(seccion);
    }

    generarClasificacion(titulo, etiqueta, nombre) {
        const elementos = [];
        elementos.push($("<h4></h4>").text(titulo));
        const lista = $("<ol></ol>");
        $(etiqueta, this.xml).each(function (i) {
            const participante = $(nombre, this).text();
            const diferencia = $("diferencia", this).text();
            if (i === 0) {
                lista.append($("<li></li>").text(participante));
            } else {
                lista.append($("<li></li>").text(participante + " (+" + diferencia + ")"));
            }
        });
        elementos.push(lista);
        return elementos;
    }

    generarClasificaciones() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Clasificaciones"));
        seccion.append(this.generarClasificacion("Clasificación de la etapa", "clasificacion_etapa > clasificado", "ciclista"));
        seccion.append(this.generarClasificacion("Clasificación general", "clasificacion_general > clasificado", "ciclista"));
        seccion.append(this.generarClasificacion("Clasificación general por equipos", "clasificacion_equipos > equipo_clasificado", "equipo"));
        $("main").append(seccion);
    }

    generarMultimedia() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        $("fotografia", this.xml).each(function (i) {
            const imagen = $("<img />")
                .attr("src", $(this).text())
                .attr("alt", "Fotografía " + (i + 1) + " de la etapa Jaén a Sierra de la Pandera");
            seccion.append(imagen);
        });

        $("video", this.xml).each(function () {
            const video = $("<video></video>").attr("controls", "controls");
            video.append($("<source />").attr("src", $(this).text()).attr("type", "video/mp4"));
            seccion.append(video);
        });

        $("podcast", this.xml).each(function () {
            const audio = $("<audio></audio>").attr("controls", "controls");
            audio.append($("<source />").attr("src", $(this).text()).attr("type", "audio/mpeg"));
            seccion.append(audio);
        });

        $("main").append(seccion);
    }

    generarAltimetria() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        const imagen = $("<img />")
            .attr("src", "xml/altimetria.svg")
            .attr("alt", "Gráfico de la altimetría de la etapa Jaén a Sierra de la Pandera");
        seccion.append(imagen);
        $("main").append(seccion);
    }

    limpiarSelector() {
        document.querySelector("main > label").remove();
        document.querySelector("main > input").remove();
    }
}

class CargadorKML {

    constructor(ruta_kml) {
        this.ruta_kml = ruta_kml;
    }

    leerArchivoKML() {
        fetch(this.ruta_kml)
            .then(function (respuesta) {
                return respuesta.text();
            })
            .then(function (texto) {
                this.xml = new DOMParser().parseFromString(texto, "application/xml");
                this.procesarArchivoKML();
                this.insertarCapaKML();
            }.bind(this));
    }

    procesarArchivoKML() {
        this.puntos_kml = [];
        const coordenadas = this.xml.querySelector("LineString > coordinates").textContent.trim().split("\n");
        coordenadas.forEach(function (linea) {
            const valores = linea.trim().split(",");
            this.puntos_kml.push([parseFloat(valores[1]), parseFloat(valores[0])]);
        }.bind(this));
        this.salida = this.puntos_kml[0];
    }

    insertarCapaKML() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Mapa dinámico"));
        const contenedor = $("<div></div>");
        seccion.append(contenedor);
        $("main").append(seccion);

        const mapa = L.map(contenedor[0]);
        const zoom = mapa.getBoundsZoom(L.latLngBounds(this.puntos_kml)) - 1;
        mapa.setView(this.salida, zoom);
        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(mapa);

        L.marker(this.salida).addTo(mapa).bindPopup("Salida de la etapa: Jaén");
        L.polyline(this.puntos_kml, { color: "red", weight: 4 }).addTo(mapa);
    }
}

const etapa = new Etapa();
