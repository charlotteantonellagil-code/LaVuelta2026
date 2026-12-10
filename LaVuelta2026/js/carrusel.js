"use strict";

class Carrusel {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
    }

    getFotografias() {
        const flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";
        $.getJSON(flickrAPI, {
            tags: this.busqueda,
            tagmode: "any",
            format: "json"
        }).done((datos) => {
            this.procesarJSONFotografias(datos);
            this.mostrarFotografias();
        });
    }

    procesarJSONFotografias(datos) {
        this.fotografias = [];
        if (datos && Array.isArray(datos.items)) {
            for (let i = 0; i < datos.items.length && this.fotografias.length <= this.maximo; i++) {
                const item = datos.items[i];
                const url640 = item.media.m.replace("_m.jpg", "_z.jpg");
                this.fotografias.push({
                    titulo: item.title || "Fotografía de La Vuelta 2026",
                    url: url640
                });
            }
        }
    }

    mostrarFotografias() {
        if (this.fotografias.length === 0) {
            return;
        }

        const articulo = $("<article></article>");
        const encabezado = $("<h2></h2>").text("Instantáneas de LaVuelta");
        const imagen = $("<img>")
            .attr("src", this.fotografias[this.actual].url)
            .attr("alt", this.fotografias[this.actual].titulo);

        articulo.append(encabezado, imagen);
        $("main").append(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        if (this.fotografias.length === 0) {
            return;
        }

        this.actual = (this.actual + 1) % this.fotografias.length;
        const fotoActual = this.fotografias[this.actual];

        $("main article h2 + img")
            .attr("src", fotoActual.url)
            .attr("alt", fotoActual.titulo);
    }
}