"use strict";

class Etapa {
    constructor() {
        this.xml = null;
        this.xmlDoc = null;

        const inputArchivo = document.getElementById("archivoXML");
        if (inputArchivo) {
            inputArchivo.addEventListener("change", (evento) => {
                this.cargarArchivo(evento);
            });
        }
    }

    cargarArchivo(evento) {
        const archivo = evento.target.files[0];
        if (!archivo) {
            return;
        }

        const lector = new FileReader();
        lector.onload = (e) => {
            this.xml = e.target.result;
            const parser = new DOMParser();
            this.xmlDoc = parser.parseFromString(this.xml, "application/xml");
            this.procesarXML();
        };
        lector.readAsText(archivo);
    }

    procesarXML() {
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();
        this.limpiarSelector();

        const cargadorKML = new CargadorKML("xml/etapa.kml");
        cargadorKML.leerArchivoKML();
    }

    actualizarTitulo() {
        const numEtapa = this.xmlDoc.querySelector("numero_etapa")?.textContent?.trim() || "";
        const salidaEtapa = this.xmlDoc.querySelector("salida ciudad")?.textContent?.trim() || "";
        const metaEtapa = this.xmlDoc.querySelector("meta ciudad")?.textContent?.trim() || "";
        const fechaEtapa = this.xmlDoc.querySelector("fecha")?.textContent?.trim() || "";
        const h2 = document.querySelector("main h2");

        if (h2) {
            h2.textContent = `Etapa ${numEtapa}: ${salidaEtapa} a ${metaEtapa} (${fechaEtapa})`;
        }
    }

    generarInformacionGeneral() {
        const main = document.querySelector("main");
        if (!main) {
            return;
        }

        const seccion = document.createElement("section");
        const titulo = document.createElement("h3");
        titulo.textContent = "Datos";
        seccion.appendChild(titulo);

        const lista = document.createElement("ul");

        const agregarItem = (texto) => {
            const li = document.createElement("li");
            li.textContent = texto;
            lista.appendChild(li);
        };

        const longitud = this.xmlDoc.querySelector("longitud");
        if (longitud) {
            const u = longitud.getAttribute("unidades");
            agregarItem(`Longitud: ${longitud.textContent}${u ? " " + u : ""}`);
        }

        const desnivel = this.xmlDoc.querySelector("desnivel");
        if (desnivel) {
            const u = desnivel.getAttribute("unidades");
            agregarItem(`Desnivel: ${desnivel.textContent}${u ? " " + u : ""}`);
        }

        const salidaLon = this.xmlDoc.querySelector("salida longitud")?.textContent;
        const salidaLat = this.xmlDoc.querySelector("salida latitud")?.textContent;
        const salidaAlt = this.xmlDoc.querySelector("salida altitud")?.textContent;
        if (salidaLon || salidaLat) {
            agregarItem(
                `Coordenadas de la salida: longitud ${salidaLon || ""}, latitud ${salidaLat || ""}${salidaAlt ? ", altitud " + salidaAlt + " m" : ""}`
            );
        }

        const metaLon = this.xmlDoc.querySelector("meta longitud")?.textContent;
        const metaLat = this.xmlDoc.querySelector("meta latitud")?.textContent;
        const metaAlt = this.xmlDoc.querySelector("meta altitud")?.textContent;
        if (metaLon || metaLat) {
            agregarItem(
                `Coordenadas de la meta: longitud ${metaLon || ""}, latitud ${metaLat || ""}${metaAlt ? ", altitud " + metaAlt + " m" : ""}`
            );
        }

        const tiempoGanador = this.xmlDoc.querySelector("tiempo")?.textContent;
        if (tiempoGanador) {
            agregarItem(`Tiempo del ganador: ${tiempoGanador}`);
        }

        seccion.appendChild(lista);

        const refs = this.xmlDoc.querySelectorAll("referencias referencia");
        if (refs.length > 0) {
            const subtituloRefs = document.createElement("h4");
            subtituloRefs.textContent = "Referencias";
            seccion.appendChild(subtituloRefs);

            const listaRefs = document.createElement("ul");
            for (const ref of refs) {
                const url = ref.textContent.trim();
                const li = document.createElement("li");
                const enlace = document.createElement("a");
                enlace.href = url;
                enlace.textContent = url;
                enlace.target = "_blank";
                enlace.rel = "noopener noreferrer";
                li.appendChild(enlace);
                listaRefs.appendChild(li);
            }
            seccion.appendChild(listaRefs);
        }

        main.appendChild(seccion);
    }

    generarClasificaciones() {
        const main = document.querySelector("main");
        if (!main) {
            return;
        }

        const seccion = document.createElement("section");
        const titulo = document.createElement("h3");
        titulo.textContent = "Clasificaciones";
        seccion.appendChild(titulo);

        const grupos = [
            ["Clasificación de la etapa", ["ganador_etapa", "segundo_etapa", "tercero_etapa"]],
            ["Clasificación general", ["lider_general", "segundo_general", "tercero_general"]],
            ["Clasificación por equipos", ["primero_equipo", "segundo_equipo", "tercero_equipo"]]
        ];

        for (const [subtituloTexto, etiquetas] of grupos) {
            const subtitulo = document.createElement("h4");
            subtitulo.textContent = subtituloTexto;
            seccion.appendChild(subtitulo);

            const lista = document.createElement("ol");
            for (const etiqueta of etiquetas) {
                const elem = this.xmlDoc.querySelector(etiqueta);
                if (elem) {
                    const diferencia = elem.getAttribute("diferencia");
                    const li = document.createElement("li");
                    li.textContent = diferencia
                        ? `${elem.textContent} (diferencia: ${diferencia})`
                        : elem.textContent;
                    lista.appendChild(li);
                }
            }
            seccion.appendChild(lista);
        }

        main.appendChild(seccion);
    }

    generarMultimedia() {
        const main = document.querySelector("main");
        if (!main) {
            return;
        }

        const seccion = document.createElement("section");
        const titulo = document.createElement("h3");
        titulo.textContent = "Multimedia";
        seccion.appendChild(titulo);

        const fotos = this.xmlDoc.querySelectorAll("galeria_de_fotografias fotografia");
        for (const foto of fotos) {
            const nombreFoto = foto.textContent.trim();
            const img = document.createElement("img");
            img.src = `multimedia/${nombreFoto}`;
            img.alt = nombreFoto;
            seccion.appendChild(img);
        }

        const videos = this.xmlDoc.querySelectorAll("galeria_de_videos video");
        for (const vid of videos) {
            const nombreVideo = vid.textContent.trim();
            const video = document.createElement("video");
            video.src = `multimedia/${nombreVideo}`;
            video.controls = true;
            seccion.appendChild(video);
        }

        const sonidos = this.xmlDoc.querySelectorAll("galeria_de_sonidos sonido");
        for (const snd of sonidos) {
            const nombreSonido = snd.textContent.trim();
            const audio = document.createElement("audio");
            audio.src = `multimedia/${nombreSonido}`;
            audio.controls = true;
            seccion.appendChild(audio);
        }

        main.appendChild(seccion);
    }

    generarAltimetria() {
        const main = document.querySelector("main");
        if (!main) {
            return;
        }

        const seccion = document.createElement("section");
        const titulo = document.createElement("h3");
        titulo.textContent = "Altimetría";
        seccion.appendChild(titulo);

        const imgSvg = document.createElement("img");
        imgSvg.src = "xml/altimetria.svg";
        imgSvg.alt = "Perfil de altimetría de la etapa";
        seccion.appendChild(imgSvg);

        main.appendChild(seccion);
    }

    limpiarSelector() {
        const input = document.getElementById("archivoXML");
        const label = document.querySelector('label[for="archivoXML"]') || document.querySelector('label[for="archivoxXML"]');
        if (label) {
            label.remove();
        }
        if (input) {
            input.remove();
        }
    }

}

class CargadorKML {
    constructor(rutaKML = "xml/etapa.kml") {
        this.ruta_kml = rutaKML;
        this.xml = null;
        this.puntos_kml = [];
        this.salida = null;
    }

    async leerArchivoKML() {
        try {
            const respuesta = await fetch(`${this.ruta_kml}?t=${Date.now()}`); // es que  me carga una vercion anterior que tenia una error
            // const respuesta = await fetch(this.ruta_kml);
            if (!respuesta.ok) {
                throw new Error(`Error al cargar ${this.ruta_kml}: ${respuesta.status}`);
            }
            this.xml = await respuesta.text();
            this.procesarArchivoKML();
            this.insertarCapaKML();
        } catch (error) {
            console.error(error);
        }
    }

    procesarArchivoKML() {
        if (!this.xml) {
            return;
        }

        const parser = new DOMParser();
        const kmlDoc = parser.parseFromString(this.xml, "application/xml");

        const lineaCoords = kmlDoc.querySelector("LineString coordinates")?.textContent.trim();
        const fuenteTexto = lineaCoords || [...kmlDoc.querySelectorAll("Point coordinates")]
            .map((n) => n.textContent.trim())
            .join("\n");

        const puntos = [];
        for (const bloque of fuenteTexto.split(/\s+/)) {
            if (!bloque) {
                continue;
            }
            const [lonStr, latStr] = bloque.split(",");
            const lat = Number.parseFloat(latStr);
            const lon = Number.parseFloat(lonStr);
            if (!Number.isNaN(lat) && !Number.isNaN(lon)) {
                puntos.push([lat, lon]);
            }
        }

        this.puntos_kml = puntos;

        const salidaCoords = kmlDoc.querySelector("Placemark Point coordinates")?.textContent.trim();
        if (salidaCoords) {
            const [lonSalida, latSalida] = salidaCoords.split(",").map(Number.parseFloat);
            if (!Number.isNaN(latSalida) && !Number.isNaN(lonSalida)) {
                this.salida = [latSalida, lonSalida];
            }
        }

        if (!this.salida && this.puntos_kml.length > 0) {
            this.salida = this.puntos_kml[0];
        }
    }

    insertarCapaKML() {
        const main = document.querySelector("main");
        if (!main || this.puntos_kml.length === 0 || typeof L === "undefined") {
            return;
        }

        const seccion = document.createElement("section");
        const h3 = document.createElement("h3");
        h3.textContent = "Mapa dinámico";
        seccion.appendChild(h3);

        const divMapa = document.createElement("div");
        divMapa.id = "mapaDinamico";
        seccion.appendChild(divMapa);
        main.appendChild(seccion);

        const centro = this.salida || this.puntos_kml[0];
        const mapa = L.map(divMapa).setView(centro, 10);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(mapa);

        if (this.salida) {
            L.marker(this.salida)
                .addTo(mapa)
                .bindPopup("Salida: Almuñécar");
        }

        const recorrido = L.polyline(this.puntos_kml).addTo(mapa);
        mapa.fitBounds(recorrido.getBounds());
    }
    
}

window.addEventListener("DOMContentLoaded", () => {
    new Etapa();
});
