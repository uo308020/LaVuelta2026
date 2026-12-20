class Carrusel {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
    }

    getFotografias() {
        const flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";
        $.getJSON(flickrAPI,
            {
                tags: this.busqueda,
                tagmode: "any",
                format: "json"
            })
            .done(function (data) {
                this.procesarJSONFotografias(data);
            }.bind(this));
    }

    procesarJSONFotografias(data) {
        this.fotografias = [];
        $.each(data.items, function (i, item) {
            this.fotografias.push({
                titulo: item.title,
                url: item.media.m.replace("_m.", "_z.")
            });
            if (i === this.maximo) {
                return false;
            }
        }.bind(this));
        this.mostrarFotografias();
    }

    mostrarFotografias() {
        const foto = this.fotografias[this.actual];
        const articulo = $("<article></article>");
        const titulo = $("<h2></h2>").text("Instantáneas de LaVuelta");
        const imagen = $("<img />").attr("src", foto.url).attr("alt", this.textoAlternativo(foto));

        articulo.append(titulo);
        articulo.append(imagen);
        $("main > h2").after(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        if (this.actual < this.maximo) {
            this.actual++;
        } else {
            this.actual = 0;
        }
        const foto = this.fotografias[this.actual];
        $("article h2 + img").attr("src", foto.url).attr("alt", this.textoAlternativo(foto));
    }

    textoAlternativo(foto) {
        if (foto.titulo.trim() === "") {
            return "Fotografía de La Vuelta";
        }
        return foto.titulo;
    }
}

const carrusel = new Carrusel("lavuelta,vuelta2026,lavuelta2026");
carrusel.getFotografias();
