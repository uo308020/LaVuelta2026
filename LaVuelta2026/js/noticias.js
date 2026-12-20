class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apikey = "nAdQL3r6NW5OkS8AukC4fzwJXe0bUgIr2sh2MsBT";
    }

    buscar() {
        const peticion = this.url + "?api_token=" + this.apikey +
            "&search=" + encodeURIComponent(this.busqueda) +
            "&language=es,en&sort=published_at&limit=3";
        fetch(peticion)
            .then(function (respuesta) {
                return respuesta.json();
            })
            .then(function (json) {
                if (json.data === undefined) {
                    this.mostrarError();
                } else {
                    this.procesarInformacion(json);
                }
            }.bind(this))
            .catch(function () {
                this.mostrarError();
            }.bind(this));
    }

    procesarInformacion(json) {
        this.noticias = [];
        $.each(json.data, function (i, noticia) {
            this.noticias.push({
                titular: noticia.title,
                entradilla: noticia.description !== "" ? noticia.description : noticia.snippet,
                enlace: noticia.url,
                fuente: noticia.source
            });
        }.bind(this));
        this.mostrarNoticias();
    }

    mostrarNoticias() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Noticias"));
        if (this.noticias.length === 0) {
            seccion.append($("<p></p>").text("No se han encontrado noticias."));
        }
        $.each(this.noticias, function (i, noticia) {
            const articulo = $("<article></article>");
            articulo.append($("<h4></h4>").text(noticia.titular));
            articulo.append($("<p></p>").text(noticia.entradilla));
            const enlace = $("<a></a>").attr("href", noticia.enlace).attr("title", "Leer la noticia en " + noticia.fuente).text("Leer la noticia en " + noticia.fuente);
            articulo.append($("<p></p>").append(enlace));
            seccion.append(articulo);
        });
        $("main").append(seccion);
    }

    mostrarError() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Noticias"));
        seccion.append($("<p></p>").text("No se han podido obtener las noticias de TheNewsApi."));
        $("main").append(seccion);
    }
}

const noticias = new Noticias('"Vuelta a España" + ("Red Bull" | Roglic)');
noticias.buscar();
