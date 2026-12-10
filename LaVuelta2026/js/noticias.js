"use strict";

class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
    }

    buscar() {
        const apiKey = "CRSTZDemmMGlIuChD1X35bdi51KWo5HCY6t2x9EA";
        const endpoint = `${this.url}?api_token=${encodeURIComponent(apiKey)}&search=${encodeURIComponent(this.busqueda)}&language=es`;

        return fetch(endpoint)
            .then((respuesta) => {
                if (!respuesta.ok) {
                    throw new Error(`Error HTTP: ${respuesta.status}`);
                }
                return respuesta.json();
            });
    }

    procesarInformacion(datosJSON) {
        const articulos = datosJSON && Array.isArray(datosJSON.data) ? datosJSON.data : [];

        const seccionNoticias = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Noticias";
        seccionNoticias.appendChild(titulo);

       for (const noticia of articulos) {
            const itemNoticia = document.createElement("div");

            const titular = document.createElement("h4");
            titular.textContent = noticia.title || "";
            itemNoticia.appendChild(titular);

            const entradilla = document.createElement("p");
            entradilla.textContent = noticia.description || noticia.snippet || "";
            itemNoticia.appendChild(entradilla);

            if (noticia.url) {
                const enlace = document.createElement("a");
                enlace.href = noticia.url;
                enlace.target = "_blank";
                enlace.rel = "noopener noreferrer";
                enlace.textContent = noticia.source || "Leer noticia";
                itemNoticia.appendChild(enlace);
            }

            seccionNoticias.appendChild(itemNoticia);
        }

        const main = document.querySelector("main");
        if (main) {
            main.appendChild(seccionNoticias);
        }
    }
}

const noticias = new Noticias("La Vuelta Visma Lease a Bike");
noticias.buscar()
    .then((datos) => {
        noticias.procesarInformacion(datos);
    });