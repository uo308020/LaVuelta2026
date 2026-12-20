class Buscador {
    constructor() {
        this.lupa = document.querySelector("search > label > img");
        this.entrada = document.querySelector("search > input");
        this.lupa.addEventListener("click", this.buscar.bind(this));
        this.entrada.addEventListener("keypress", (event) => {
            if (event.key === "Enter") {
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();
        const resultados = [];
        const texto = this.entrada.value.trim();

        if (texto !== "") {
            // Se escapan los caracteres especiales para buscar el texto literal
            const textoEscapado = texto.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
            const regexp = new RegExp(textoEscapado, "gi");

            const nodos = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);
            let nodo = nodos.nextNode();
            while (nodo) {
                regexp.lastIndex = 0;
                const padre = nodo.parentElement;
                const excluido = padre.closest("search, option, textarea, script, style");
                if (!excluido && regexp.test(nodo.textContent)) {
                    resultados.push(nodo);
                }
                nodo = nodos.nextNode();
            }

            resultados.forEach(node => {
                const new_text = this.escaparHTML(node.textContent).replaceAll(regexp, "<mark>$&</mark>");
                // Solo se sustituye el nodo de texto para no perder otros elementos hermanos (enlaces, etc.)
                node.replaceWith(document.createRange().createContextualFragment(new_text));
            });

            
            if (resultados.length === 0) {
                alert("No se han encontrado resultados para \"" + texto + "\" en esta página.");
            }

            if (resultados.length > 0) {
                setTimeout(() => document.querySelector("mark").scrollIntoView(), 0);
            }
        }
    }

    escaparHTML(texto) {
        return texto.replaceAll("&", "&amp;").replaceAll("<", "&lt;").replaceAll(">", "&gt;");
    }

    limpiar_busqueda() {
        document.querySelectorAll("mark").forEach(marca => {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });
        document.querySelector("body").normalize();
    }
}

const buscador = new Buscador();
