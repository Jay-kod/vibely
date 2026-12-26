import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                forest: {
                    dark: '#101512',
                    card: '#171e1a',
                    border: '#2d3a32',
                    oled: '#000000',
                    surface: '#171e1a',
                    deep: '#126443',
                },
                brand: {
                    DEFAULT: '#167a52',
                    hover: '#126443',
                }
            }
        },
    },

    plugins: [forms],
};
