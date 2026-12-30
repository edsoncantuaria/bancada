import Alpine from "alpinejs";
import { initTema } from "./tema";
import { initOverlays } from "./overlays";
import { initCombobox } from "./combobox";
import { initCampos } from "./campos";
import { initPagina } from "./pagina";
import { registrarDadosAlpine } from "./alpine-dados";

window.Alpine = Alpine;
registrarDadosAlpine(Alpine);

document.addEventListener("DOMContentLoaded", () => {
    initTema();
    initOverlays();
    initCombobox();
    initCampos();
    initPagina();
});

Alpine.start();

if ("serviceWorker" in navigator) {
    window.addEventListener("load", () => {
        navigator.serviceWorker.register("/sw.js").catch(() => {});
    });
}
