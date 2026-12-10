"use strict";

// Ciclista -----------------------------------------------------------------

class Ciclista {
    constructor(dorsal, nacionalidad, nacionalidad_codigo, nombre, apellidos, fechaNacimiento) {
        this.dorsal = dorsal;
        this.nacionalidad = nacionalidad;
        this.nacionalidad_codigo = nacionalidad_codigo;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
    }

    getNombreCompleto() {
        return this.nombre + " - " + this.apellidos;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return this.fechaNacimiento + ", " + this.nacionalidad;
    }
}

//Equipo --------------------------------------------------------------------------

class Equipo {
    constructor (nombreEquipo, codigoUCI, paisRepresenta){
        this.nombreEquipo = nombreEquipo;
        this.codigoUCI = codigoUCI;
        this.paisRepresenta = paisRepresenta;
    }
    
    rellenarAtributos(nombreDirector, categoria, direccionWeb){
        this.nombreDirector = nombreDirector;
        this.categoria = categoria;
        this.direccionWeb = direccionWeb;
    }

    datosBasicos(){
        return "Nombre: " + this.nombreEquipo + ", Código UCI: " + this.codigoUCI;
    }

    getPais(){
        return this.paisRepresenta;
    }

    getInformacionSecundaria(){
        let listaHtmlEquipo = `
            <ul>
                <li>Director: ${this.nombreDirector}</li>
                <li>Categoría: ${this.categoria}</li>
            </ul>
        `;
        return listaHtmlEquipo;
    }

    getPaginaWeb(){
        const mensaje = document.createElement("p");
        mensaje.innerHTML = `Página web oficial: <a href="${this.direccionWeb}" target="_blank">${this.direccionWeb}</a>`;
        
        const nuevaSeccion = document.querySelector("section");
        nuevaSeccion.appendChild(mensaje);
    }


    async leerEquipo(){
        try {
            // fetch para pedir el JSON
            let respuesta = await fetch("lavuelta.json");
            let datos = await respuesta.json();

            // buscamo el equipo
            let equipoFiltrado = datos.equipos.find(equipo => equipo.codigo_uci === this.codigoUCI);

            if (equipoFiltrado) {
                this.alinearCiclistas(equipoFiltrado.corredores);
            } else {
                console.error("No se ha encontrado el equipo con codigo UCI: " + this.codigoUCI);
            }
        } catch (error) {
            console.error("Error al leer el fichero JSON:", error);
        }
    }

   alinearCiclistas(corredoresJson){
        this.corredores = [];

        for (let c of corredoresJson) {
            let ciclista = new Ciclista(
                c.dorsal, 
                c.nacionalidad, 
                c.nacionalidad_codigo, 
                c.nombre, 
                c.apellidos, 
                c.fecha_nacimiento
            );
            this.corredores.push(ciclista);
        }
    }
}

let equipo = new Equipo("Team Visma-Lease a Bike", "TVL", "Países Bajos");
equipo.rellenarAtributos("Director del equipo", "UCI WorldTeam", "https://www.lavuelta.es/es/equipo/TVL/team-visma-lease-a-bike");

const nuevaSection = document.createElement("section");
const encabezadoH3 = document.createElement("h3");
encabezadoH3.textContent = equipo.datosBasicos() + ", País: " + equipo.getPais();

nuevaSection.appendChild(encabezadoH3);
nuevaSection.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

const encabezadoH2 = document.querySelector("h2");
if(encabezadoH2){
    encabezadoH2.insertAdjacentElement("afterend", nuevaSection);
}

equipo.getPaginaWeb();

equipo.leerEquipo();


