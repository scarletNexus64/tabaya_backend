import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                'tabaya': {
                    'gold': {
                        50: '#FEF9E7',
                        100: '#FDF2C8',
                        200: '#FBE68D',
                        300: '#F9D952',
                        400: '#F7CD27',
                        500: '#D4AF37', // Jaune doré principal
                        600: '#B8941F',
                        700: '#8F7318',
                        800: '#6B5512',
                        900: '#4A3A0D',
                    },
                    'green': {
                        50: '#E8F5F1',
                        100: '#C6E5DC',
                        200: '#9FD4C5',
                        300: '#78C3AE',
                        400: '#51B297',
                        500: '#1B4D3E', // Vert sombre principal
                        600: '#163D32',
                        700: '#112E26',
                        800: '#0D221C',
                        900: '#081713',
                    },
                    'red': {
                        50: '#FEF2F2',
                        100: '#FEE2E2',
                        200: '#FECACA',
                        300: '#FCA5A5',
                        400: '#F87171',
                        500: '#DC2626', // Rouge principal
                        600: '#B91C1C',
                        700: '#991B1B',
                        800: '#7F1D1D',
                        900: '#5C1A1A',
                    },
                },
            },
        },
    },

    plugins: [forms],
};
