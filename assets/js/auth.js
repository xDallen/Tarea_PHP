/**
 * assets/js/auth.js
 * Helpers compartidos por todas las páginas.
 * ─────────────────────────────────────────────────────────────────────
 * postJSON(url, body)  — POST con Content-Type: application/json
 * fetchJSON(url)       — GET, devuelve JSON
 * showAlert(el, msg, type) — Muestra/oculta alertas
 */

'use strict';

/**
 * Realiza un POST JSON y devuelve el objeto de respuesta.
 * @param {string} url
 * @param {object} body
 * @returns {Promise<object>}
 */
async function postJSON(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
        credentials: 'same-origin',   // Incluye la cookie de sesión
    });

    let data;
    try {
        data = await response.json();
    } catch (_) {
        // Si el servidor devuelve HTML (error PHP) crear un mensaje genérico
        data = { success: false, message: `Error del servidor (HTTP ${response.status}).` };
    }
    return data;
}

/**
 * Realiza un GET y devuelve el objeto JSON.
 * @param {string} url
 * @returns {Promise<object>}
 */
async function fetchJSON(url) {
    const response = await fetch(url, {
        method: 'GET',
        credentials: 'same-origin',
    });

    let data;
    try {
        data = await response.json();
    } catch (_) {
        data = { success: false, message: `Error del servidor (HTTP ${response.status}).` };
    }
    return data;
}

/**
 * Muestra un mensaje en el elemento de alerta.
 * @param {HTMLElement} el    — El div.alert
 * @param {string}      msg   — Texto del mensaje
 * @param {string}      type  — 'success' | 'error' | '' (ocultar)
 */
function showAlert(el, msg, type) {
    el.textContent = msg;
    el.className   = 'alert';
    if (type) {
        el.classList.add(type, 'show');
    }
}
