import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                salvia: {
                    50: '#F2F7F3',
                    100: '#E1EFE4',
                    200: '#C4DFCA',
                    300: '#9BC8A5',
                    400: '#73B080',
                    500: '#589E67',
                    600: '#458353',
                    700: '#376943',
                    800: '#2E5437',
                    900: '#26452E',
                    950: '#132618',
                },
                arena: {
                    50: '#FAF8F3',
                    100: '#F3EEE2',
                    200: '#E6DBC3',
                    300: '#D4C19A',
                    400: '#C4AA78',
                    500: '#B3935B',
                    600: '#987746',
                    700: '#7B5E39',
                },
                institucional: {
                    dark: '#0F1412',
                    header: '#111816',
                    surface: '#F7F9F8',
                },
            },
        },
    },

    plugins: [forms],
};
