import './bootstrap';
import './highlight';

import Alpine from 'alpinejs';
import Hls from 'hls.js';
import Plyr from 'plyr';
import Sortable from 'sortablejs';

import 'plyr/dist/plyr.css';

// Alpine.js: Livewire 3 ładuje Alpine automatycznie na widokach Livewire.
// Dla czystych widoków Blade (jak /register, /login, layout guest) startujemy Alpine,
// jeśli Livewire nie wystartował go wcześniej.
if (!window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}

// Biblioteki współdzielone przez odtwarzacz i zarządzanie kolejnością kategorii
window.Hls = Hls;
window.Plyr = Plyr;
window.Sortable = Sortable;

/**
 * Globalna funkcja kopiowania do schowka z fallbackiem.
 */
window.myTubeCopy = function (text) {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
    }

    const input = document.createElement('textarea');
    input.value = text;
    input.style.position = 'fixed';
    input.style.opacity = '0';
    document.body.appendChild(input);
    input.focus();
    input.select();
    try {
        document.execCommand('copy');
    } catch (e) {}
    document.body.removeChild(input);
    return Promise.resolve();
};
