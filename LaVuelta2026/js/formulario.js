"use strict";

class Formulario{
    constructor(){
        this.puntuacion = 0;
        this.dificultad = "";
        this.descripcion = "";
        this.usuario = "";

        const clickBotton = document.querySelector("form button[type='submit'], form input[type='submit']");
        if(clickBotton){
            clickBotton.addEventListener("click", (evento) => this.analizar(evento));
        }
    }

    analizar(evento){
        evento.preventDefault();

        const formulario = evento.target.form || document.querySelector("form");

        this.puntuacion = 0;

        //comporbacion de respuestas
        //1
        const inputEtapa = formulario.querySelector("input[name='etapa']");
        if(inputEtapa && parseInt(inputEtapa.value) === 13){
            this.puntuacion++;
        }
        //2
        const inputFecha = formulario.querySelector("input[name='fecha-etapa']");
        if(inputFecha && inputFecha.value === "2026-09-17"){
            this.puntuacion++;
        }
        //3
        const inputCiudadSalida = formulario.querySelector("select[name='ciudad-salida']");
        if(inputCiudadSalida && inputCiudadSalida.value === "Mónaco"){
            this.puntuacion++;
        }
        //4
        const selectCiudadMeta = formulario.querySelector("select[name='ciudad-meta']");
        if(selectCiudadMeta && selectCiudadMeta.value === "Granada"){
            this.puntuacion++;
        }
        //5
        const radioTipo = formulario.querySelector("input[name='tipo_etapa']:checked");
        if(radioTipo && radioTipo.value === "montaña"){
            this.puntuacion++;
        }
        //6
        const checkboxHitos = formulario.querySelector("input[name='hitos']:checked");
        if(checkboxHitos && checkboxHitos.value === "puerto_montaña"){
            this.puntuacion++;
        }
        //7
        const inputDureza = formulario.querySelector("input[name='dificultad']");
        if (inputDureza) {
            this.dificultad = inputDureza.value;
        }
        //8
        const inputLongitud = formulario.querySelector("input[name='longitud']");
        if(inputLongitud && parseFloat(inputLongitud.value) === 150.5){
            this.puntuacion++;
        }
        //9
        const inputDesnivel = formulario.querySelector("input[name='desnivel']");
        if(inputDesnivel && parseFloat(inputDesnivel.value) === 2500){
            this.puntuacion++;
        }
        //10
        const textareaDescripcion = formulario.querySelector("textarea[name='descripcion']");
        if(textareaDescripcion){
        this.descripcion = textareaDescripcion.value;
        }
         //usuario
        const inputUsusario = formulario.querySelector("input[name='nombre-participante']");
        if(inputUsusario){
        this.usuario = inputUsusario.value;
        }

        this.calificar(formulario);
    }
    calificar(formulario){
        const parrafoResultado = document.createElement('p');
        parrafoResultado.id = "resultado-calificacion";

        parrafoResultado.textContent = this.usuario + " has obtenido " + this.puntuacion +" puntos, la dureza que has asignado a la etapa es "+ this.dificultad +" y tu descripción "+ this.descripcion;

        //eliminamo el anteriore a nosotros si ya existia
        const parrafoAnterior = document.getElementById("resultado-calificacion");
        if(parrafoAnterior){
            parrafoAnterior.remove();
        }

        formulario.insertAdjacentElement("afterend", parrafoResultado);
    }
}

document.addEventListener("DOMContentLoaded", () => {new Formulario();})