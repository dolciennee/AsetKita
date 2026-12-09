/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            colors: {
                gold: {
                    50:  '#FDFBE3',
                    100: '#F8F5D3',
                    200: '#F2EEC2',
                    300: '#E6DEAD',
                    400: '#D9CC97',
                    500: '#CDB775',
                    600: '#C39E4A',
                    700: '#B88A2F',
                    800: '#AE7B2A',
                    900: '#9A6723',
                    950: '#5C3D14',
                },
            },
        },
    },
    plugins: [],
};
