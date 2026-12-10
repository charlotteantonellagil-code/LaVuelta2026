"use strict";

class Buscador {
    constructor() {
        const lupa = document.querySelector("search label img");
        const entrada = document.querySelector("search input[type='search']");

        if (lupa) {
            lupa.addEventListener("click", this.buscar.bind(this));
        }

        if (entrada) {
            entrada.addEventListener("keypress", (evento) => {
                if (evento.key === "Enter") {
                    this.buscar();
                }
            });
        }
    }

    limpiar_busqueda() {
        const marcas = document.querySelectorAll("mark");
        marcas.forEach((marca) => {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });
        document.body.normalize(); // para fusionar
    }

    buscar() {
    this.limpiar_busqueda();

    const entrada = document.querySelector("search input[type='search']");
    if (!entrada) {
        return;
    }

    const textoBuscar = entrada.value;
    if (textoBuscar.trim() === "") {
        return;
    }

    const textoEscapado = textoBuscar.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
    const expresionPrueba = new RegExp(textoEscapado, "i");
    const expresionPartir = new RegExp(`(${textoEscapado})`, "gi");

    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    const resultados = [];

    let nodo = walker.nextNode();
    while (nodo) {
        if (expresionPrueba.test(nodo.textContent)) {
            resultados.push(nodo);
        }
        nodo = walker.nextNode();
    }

    resultados.forEach((node) => {
        const partes = node.textContent.split(expresionPartir);
        node.replaceWith(...partes.map((parte, indice) => {
            if (indice % 2 === 0) {
                return document.createTextNode(parte);
            }
            const marca = document.createElement("mark");
            marca.textContent = parte;
            return marca;
        }));
    });
    }
}

document.addEventListener("DOMContentLoaded", () => {
    new Buscador();
});