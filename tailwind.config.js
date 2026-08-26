import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Funkcja pomocnicza do obsługi przezroczystości (opacity) w Tailwind CSS
 * z wykorzystaniem zmiennych CSS definiowanych w formacie `R, G, B`.
 */
const withOpacity = (variableName) => ({ opacityValue }) => {
    if (opacityValue !== undefined) {
        return `rgba(var(${variableName}), ${opacityValue})`;
    }
    return `rgb(var(${variableName}))`;
};

/**
 * Design system z obsługą motywów:
 * - Dark (Midnight cinema / AgentQL - domyślny)
 * - Light (Studio Daylight)
 * - High Contrast Dark (WCAG 2.x AAA)
 * - High Contrast Light (WCAG 2.x AAA)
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
                // ---- Powierzchnie (elewacja rośnie w dół listy) ----
                void: withOpacity('--color-void'),          // poziom 0 – dno stosu, pola formularzy, belka
                abyss: withOpacity('--color-abyss'),         // poziom 1 – płótno strony
                'deep-sea': withOpacity('--color-deep-sea'),    // poziom 2 – karty, panele
                cobalt: withOpacity('--color-cobalt'),        // poziom 3 – wyróżnienie, hover, aktywna pozycja
                ink: withOpacity('--color-ink'),           // letterbox wideo, kontrastowe elementy

                // ---- Typografia ----
                quartz: withOpacity('--color-quartz'),        // tekst podstawowy (najwyższy kontrast)
                ash: withOpacity('--color-ash'),           // tekst drugorzędny
                mist: withOpacity('--color-mist'),          // tekst trzeciorzędny, opisy
                slate: withOpacity('--color-slate'),         // stany disabled, wyciszone detale

                // ---- Obrysy ----
                'obsidian-edge': withOpacity('--color-obsidian-edge'), // podstawowy obrys kart i przycisków
                inkline: withOpacity('--color-inkline'),         // subtelniejszy obrys zagnieżdżony
                sapphire: withOpacity('--color-sapphire'),        // separatory sekcji
                'cobalt-edge': withOpacity('--color-cobalt-edge'),   // obrys karty wyróżnionej
                steel: withOpacity('--color-steel'),           // obrys przycisku ghost

                // ---- Akcenty ----
                'frosted-lilac': withOpacity('--color-frosted-lilac'), // czytelny akcent tekstu i ikon
                'signal-blue': withOpacity('--color-signal-blue'),   // wypełnienia, aktywne wskaźniki
                'pulse-violet': withOpacity('--color-pulse-violet'),
                'aurora-purple': withOpacity('--color-aurora-purple'),
                'plasma-pink': withOpacity('--color-plasma-pink'),

                // ---- Składnia kodu ----
                'code-string': withOpacity('--color-code-string'),
                'code-comment': withOpacity('--color-code-comment'),

                // ---- Statusy ----
                danger: withOpacity('--color-danger'),
                success: withOpacity('--color-success'),
                warning: withOpacity('--color-warning'),
            },

            fontFamily: {
                // Inter niesie cały UI.
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                // Figtree dla stopni pisma >= 28px (display register).
                display: ['Figtree', 'DM Sans', ...defaultTheme.fontFamily.sans],
                // IBM Plex Mono dla kodu.
                mono: ['"IBM Plex Mono"', ...defaultTheme.fontFamily.mono],
            },

            fontSize: {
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
                feature: '16px',  // duże sekcje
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
                card: 'var(--shadow-card, rgba(0, 0, 0, 0.5) 0px 4px 30px 0px)',
                float: 'var(--shadow-float, rgba(0, 0, 0, 0.34) 0px 20px 35px 0px, rgba(0, 0, 0, 0.25) 0px 4px 13px 0px)',
                link: 'rgba(0, 0, 0, 0.2) 0px 3px 16px 0px',
                'inner-glow': 'rgba(255, 255, 255, 0.35) 0px 2px 14px 0px',
                hairline: 'rgba(0, 0, 0, 0.15) 0px 0px 0px 1px',
            },

            backgroundImage: {
                aurora: 'var(--bg-aurora)',
                'aurora-soft': 'var(--bg-aurora-soft)',
                'accent-gradient': 'var(--bg-accent-gradient)',
            },
        },
    },

    plugins: [forms],
};
