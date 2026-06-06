import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // Enable class-based dark mode — toggled by adding/removing 'dark' on <html>
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Outfit', 'Figtree', ...defaultTheme.fontFamily.sans],
            },

            // ── Shikshara Brand Palette ────────────────────────────────────
            colors: {
                brand: {
                    indigo: {
                        DEFAULT: '#3730A3',
                        50:  '#EEF2FF',
                        100: '#E0E7FF',
                        200: '#C7D2FE',
                        300: '#A5B4FC',
                        400: '#818CF8',
                        500: '#6366F1',
                        600: '#4F46E5',
                        700: '#4338CA',
                        800: '#3730A3',  // Primary
                        900: '#312E81',
                        950: '#1E1B4B',
                    },
                    teal: {
                        DEFAULT: '#0D9488',
                        50:  '#F0FDFA',
                        100: '#CCFBF1',
                        200: '#99F6E4',
                        300: '#5EEAD4',
                        400: '#2DD4BF',
                        500: '#14B8A6',
                        600: '#0D9488',  // Secondary
                        700: '#0F766E',
                        800: '#115E59',
                        900: '#134E4A',
                    },
                    cyan: {
                        DEFAULT: '#06B6D4',
                        50:  '#ECFEFF',
                        100: '#CFFAFE',
                        200: '#A5F3FC',
                        300: '#67E8F9',
                        400: '#22D3EE',
                        500: '#06B6D4',  // Accent
                        600: '#0891B2',
                        700: '#0E7490',
                        800: '#155E75',
                        900: '#164E63',
                    },
                },

                // Glass surface colours (used as CSS vars too)
                glass: {
                    light:  'rgba(255, 255, 255, 0.15)',
                    medium: 'rgba(255, 255, 255, 0.25)',
                    heavy:  'rgba(255, 255, 255, 0.40)',
                    dark:   'rgba(0,   0,   0,   0.35)',
                    darker: 'rgba(0,   0,   0,   0.55)',
                },
            },

            // ── Glassmorphism backdrop blurs ───────────────────────────────
            backdropBlur: {
                xs:  '4px',
                sm:  '8px',
                md:  '16px',
                lg:  '24px',
                xl:  '40px',
                '2xl': '64px',
            },

            // ── Box shadows with glow ──────────────────────────────────────
            boxShadow: {
                'glass':       '0 8px 32px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255,255,255,0.2)',
                'glass-lg':    '0 20px 60px rgba(0, 0, 0, 0.20), inset 0 1px 0 rgba(255,255,255,0.15)',
                'glow-indigo': '0 0 24px rgba(55, 48, 163, 0.45)',
                'glow-teal':   '0 0 24px rgba(13, 148, 136, 0.45)',
                'glow-cyan':   '0 0 24px rgba(6,  182, 212, 0.45)',
            },

            // ── Gradient backgrounds ───────────────────────────────────────
            backgroundImage: {
                'brand-gradient':     'linear-gradient(135deg, #3730A3 0%, #0D9488 50%, #06B6D4 100%)',
                'brand-gradient-alt': 'linear-gradient(135deg, #312E81 0%, #134E4A 50%, #164E63 100%)',
                'btn-gradient':       'linear-gradient(135deg, #0D9488 0%, #06B6D4 100%)',
                'btn-gradient-hover': 'linear-gradient(135deg, #0F766E 0%, #0891B2 100%)',
                'sidebar-gradient':   'linear-gradient(180deg, #1e1b4b 0%, #0f2027 50%, #134e4a 100%)',
                'sidebar-gradient-light': 'linear-gradient(180deg, rgba(55,48,163,0.12) 0%, rgba(13,148,136,0.08) 100%)',
            },

            // ── Animation ─────────────────────────────────────────────────
            animation: {
                'float':       'float 6s ease-in-out infinite',
                'glow-pulse':  'glow-pulse 2s ease-in-out infinite',
                'slide-in-left': 'slide-in-left 0.3s cubic-bezier(0.16,1,0.3,1)',
                'fade-in-up':  'fade-in-up 0.25s cubic-bezier(0.16,1,0.3,1)',
            },
            keyframes: {
                float: {
                    '0%, 100%': { transform: 'translateY(0px)' },
                    '50%':      { transform: 'translateY(-10px)' },
                },
                'glow-pulse': {
                    '0%, 100%': { boxShadow: '0 0 5px rgba(6,182,212,0.4)' },
                    '50%':      { boxShadow: '0 0 20px rgba(6,182,212,0.8)' },
                },
                'slide-in-left': {
                    from: { opacity: '0', transform: 'translateX(-8px)' },
                    to:   { opacity: '1', transform: 'translateX(0)' },
                },
                'fade-in-up': {
                    from: { opacity: '0', transform: 'translateY(8px)' },
                    to:   { opacity: '1', transform: 'translateY(0)' },
                },
            },
        },
    },

    plugins: [forms],
};
