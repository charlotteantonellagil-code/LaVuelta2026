
"use strict";
class Ciudad {
    constructor (nombreCiudad, pais, gentilicion){
        this.nombreCiudad=nombreCiudad;
        this.pais=pais;
        this.gentilicion=gentilicion;
    }
    rellenarAtributos(cantidadPoblacion, coordenadasPuntoCiudad) {
        this.cantidadPoblacion = cantidadPoblacion;
        this.coordenadasPuntoCiudad = coordenadasPuntoCiudad;
    }

    getCiudad(){
        return this.nombreCiudad;
            
    }
    getPais(){
        return this.pais;
    }

    getInformacionSecundaria(){
        let htmlListaCiudad =`
            <ul>
                <li>Gentilicion: ${this.gentilicion}</li>
                <li>Poblacion: ${this.cantidadPoblacion}</li>
            </ul>
            `;
            return htmlListaCiudad;
        }

    escribeCoordenadas(){
            const primeraSeccion = document.querySelector("section");
        if (primeraSeccion) {
            const mensaje = document.createElement("p");
            mensaje.textContent = "Coordenadas de un punto en el centro: " + this.coordenadasPuntoCiudad;
            primeraSeccion.appendChild(mensaje);
        }
    }
    getMeteorologia() {
        const apiKey = "cce9c144994477da5358023cbe74c198";
        const url = `https://api.openweathermap.org/data/2.5/weather?q=${encodeURIComponent(this.nombreCiudad)},${encodeURIComponent(this.pais)}&mode=xml&units=metric&lang=es&appid=${apiKey}`;

        $.ajax({
            url: url,
            method: "GET",
            dataType: "xml",
            success: (datosXML) => {
                this.procesarXML(datosXML);
            }
        });
    }

    procesarXML(datosXML) {
        const $xml = $(datosXML);

        const temperatura = $xml.find("temperature").attr("value");
        const sensacionTermica = $xml.find("feels_like").attr("value");
        const humedad = $xml.find("humidity").attr("value");
        const presion = $xml.find("pressure").attr("value");
        const velocidadViento = $xml.find("wind speed").attr("value");
        const direccionViento = $xml.find("wind direction").attr("code") || $xml.find("wind direction").attr("value");
        const amanecer = $xml.find("sun").attr("rise");
        const ocaso = $xml.find("sun").attr("set");
        const icono = $xml.find("weather").attr("icon");
        const descripcion = $xml.find("weather").attr("value");

        const ahora = new Date();
        const fechaHoy = `${String(ahora.getDate()).padStart(2, "0")}/${String(ahora.getMonth() + 1).padStart(2, "0")}/${ahora.getFullYear()}`;

        const seccionMeteo = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = `El tiempo meteorológico hoy (${fechaHoy})`;
        seccionMeteo.appendChild(titulo);

        const imgIcono = document.createElement("img");
        imgIcono.src = `https://openweathermap.org/img/wn/${icono}@2x.png`;
        imgIcono.alt = descripcion;
        seccionMeteo.appendChild(imgIcono);

        const lista = document.createElement("ul");
        const datos = [
            `Temperatura actual: ${temperatura} °C`,
            `Sensación térmica: ${sensacionTermica} °C`,
            `Humedad: ${humedad} %`,
            `Presión atmosférica: ${presion} hPa`,
            `Velocidad del viento: ${velocidadViento} m/s`,
            `Dirección del viento: ${direccionViento}`,
            `Salida del sol: ${amanecer}`,
            `Puesta del sol: ${ocaso}`
        ];

        for (const item of datos) {
            const li = document.createElement("li");
            li.textContent = item;
            lista.appendChild(li);
        }

        seccionMeteo.appendChild(lista);

        const main = document.querySelector("main");
        if (main) {
            main.appendChild(seccionMeteo);
        }
    }
}

let ciudad = new Ciudad("Almuñécar", "España", "almuñequero/a");
ciudad.rellenarAtributos(27544, "Latitud: 36.7328, Longitud: -3.6896");

const nuevaSection = document.createElement("section");
const encabezadoH3 = document.createElement("h3");
encabezadoH3.textContent = "" + ciudad.getCiudad() + ", " + ciudad.getPais();

nuevaSection.appendChild(encabezadoH3);
nuevaSection.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

const encabezadoH2 = document.querySelector("h2");
if(encabezadoH2){
    encabezadoH2.insertAdjacentElement("afterend",nuevaSection)
}

ciudad.escribeCoordenadas();
ciudad.getMeteorologia();