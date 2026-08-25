import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Design system: „AgentQL — Aurora glow over a midnight terminal" (patrz style.md).
 *
 * Zasada naczelna: interfejs jest achromatyczny (biel + chlodne szarosci na
 * granatowo-czarnym plotnie). Kolor pelni tylko dwie role:
 *   1. warstwy powierzchni  — void → abyss → deep-sea → cobalt (elewacja bez cieni),
 *   2. akcent interakcyjny  — frosted-lilac dla linkow/ikon, signal-blue dla wypelnien.
 *
 * Poswiaty aurory (purpura + roz) sa wylacznie tlem powloki aplikacji i sekcji hero —
 * nigdy wewnatrz kart.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
        './app/View/Components/**/*.php',
        './vendor/livewire/livewire/src/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                // ---- Powierzchnie (elewacja rosnie w dol listy) ----
                void: '#0b0c0e',          // poziom 0 – dno stosu, pola formularzy, belka
                abyss: '#0e111b',         // poziom 1 – plotno strony
                'deep-sea': '#0d172b',    // poziom 2 – karty, panele
                cobalt: '#12244f',        // poziom 3 – wyroznienie, hover, aktywna pozycja
                ink: '#050606',           // tekst na bieli (primary CTA), letterbox wideo

                // ---- Typografia ----
                quartz: '#ffffff',        // tekst podstawowy
                ash: '#abaebb',           // tekst drugorzedny  (najczestszy neutral po bieli)
                mist: '#c7c9d1',          // tekst trzeciorzedny, opisy
                slate: '#3c3f44',         // stany disabled, numery linii

                // ---- Obrysy ----
                'obsidian-edge': '#172540', // podstawowy obrys kart i przyciskow
                inkline: '#151e32',         // subtelniejszy obrys zagniezdzony
                sapphire: '#24375a',        // separatory sekcji
                'cobalt-edge': '#1e2b48',   // obrys karty wyroznionej
                steel: '#777a88',           // obrys przycisku ghost

                // ---- Akcent ----
                // frosted-lilac to jedyny akcent dopuszczony dla tekstu: na plotnie
                // #0e111b daje 7.8:1, podczas gdy signal-blue tylko 3.4:1 (ponizej AA).
                'frosted-lilac': '#85a6e9',
                'signal-blue': '#2862d7',   // wypelnienia, obrysy, stopnie gradientu
                'pulse-violet': '#305fbd',
                'aurora-purple': '#625fff', // wylacznie poswiata tla
                'plasma-pink': '#ff7dda',   // poswiata tla + slowa kluczowe w kodzie

                // ---- Skladnia kodu ----
                'code-string': '#28b6ff',
                'code-comment': '#8798c1',

                // ---- Statusy (poza paleta bazowa, celowo przygaszone) ----
                danger: '#f2647c',
                success: '#46c69a',
                warning: '#e8b464',
            },

            fontFamily: {
                // Inter niesie caly UI. Waga 300–400 na ciemnym tle czyta sie
                // jako precyzja, nie slabosc — stad niskie wagi w body.
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                // Figtree wylacznie dla stopni pisma >= 28px (display register).
                display: ['Figtree', 'DM Sans', ...defaultTheme.fontFamily.sans],
                // IBM Plex Mono tylko dla kodu — buduje tozsamosc narzedzia deweloperskiego.
                mono: ['"IBM Plex Mono"', ...defaultTheme.fontFamily.mono],
            },

            fontSize: {
                // Skala typograficzna: litery zaciskaja sie wraz ze wzrostem stopnia pisma.
                caption: ['12px', { lineHeight: '1.45' }],
                'body-sm': ['14px', { lineHeight: '1.5', letterSpacing: '-0.2px' }],
                body: ['16px', { lineHeight: '1.5', letterSpacing: '-0.32px' }],
                subheading: ['20px', { lineHeight: '1.38', letterSpacing: '-0.54px' }],
                'heading-sm': ['28px', { lineHeight: '1.25', letterSpacing: '-0.56px' }],
                heading: ['36px', { lineHeight: '1.13', letterSpacing: '-0.72px' }],
                'heading-lg': ['48px', { lineHeight: '1.13', letterSpacing: '-0.96px' }],
                display: ['64px', { lineHeight: '1', letterSpacing: '-1.28px' }],
            },

            borderRadius: {
                card: '12px',     // karty, panele, bloki kodu
                feature: '16px',  // duze plachty sekcji
                pill: '9999px',   // przyciski, tagi, badge
                nav: '8px',       // pozycje nawigacji, pola formularzy
            },

            maxWidth: {
                page: '1200px',
                prose: '640px',
            },

            spacing: {
                section: '80px',
            },

            boxShadow: {
                // Glebia buduje sie ciezkim ciemnym cieniem, nigdy poswiata.
                card: 'rgba(0, 0, 0, 0.5) 0px 4px 30px 0px',
                float: 'rgba(0, 0, 0, 0.34) 0px 20px 35px 0px, rgba(0, 0, 0, 0.25) 0px 4px 13px 0px',
                link: 'rgba(0, 0, 0, 0.2) 0px 3px 16px 0px',
                'inner-glow': 'rgba(255, 255, 255, 0.35) 0px 2px 14px 0px',
                hairline: 'rgba(0, 0, 0, 0.15) 0px 0px 0px 1px',
            },

            backgroundImage: {
                // Para poswiat aurory: purpura splywa z gory, roz podchodzi z prawego dolu.
                // `aurora` – pelna sila wg style.md, dla sekcji hero.
                aurora:
                    'radial-gradient(79.43% 95.88% at 38.94% -53.46%, rgba(98, 95, 255, 0.38) 0px, rgba(0, 0, 0, 0)), ' +
                    'radial-gradient(27.99% 22.08% at 72.13% 103.46%, rgba(255, 125, 218, 0.33) 0px, rgba(0, 0, 0, 0))',
                // `aurora-soft` – powloka aplikacji. Poswiata towarzyszy uzytkownikowi caly
                // czas, wiec jest przygaszona, zeby tresc pozostala czytelna.
                'aurora-soft':
                    'radial-gradient(79.43% 95.88% at 38.94% -53.46%, rgba(98, 95, 255, 0.22) 0px, rgba(0, 0, 0, 0)), ' +
                    'radial-gradient(27.99% 22.08% at 72.13% 103.46%, rgba(255, 125, 218, 0.13) 0px, rgba(0, 0, 0, 0))',
                // Jedyny chromatyczny CTA w systemie.
                'accent-gradient': 'linear-gradient(90deg, #305fbd, #625fff)',
            },
        },
    },

    plugins: [forms],
};
