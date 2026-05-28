/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js,ts,jsx,tsx}',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {
                /* Brand royal-blue / indigo — match logo MovadOne "Movad" wordmark. */
                brand: {
                    50:  '#eef0ff',
                    100: '#dde2ff',
                    200: '#bcc4ff',
                    300: '#919dff',
                    400: '#6471f9',
                    500: '#4347ee',
                    600: '#3331d8',
                    700: '#2926b3',   // primary
                    800: '#252293',   // hero solid (deep indigo)
                    900: '#211f74',
                    950: '#15124a',
                },
                /* Accent violet/purple — match logo "M" gradient + "WORK CONNECTED" stroke. */
                accent: {
                    50:  '#f7f1ff',
                    100: '#ede0ff',
                    200: '#dbc4ff',
                    300: '#c198ff',
                    400: '#a665fc',
                    500: '#8c3df5',
                    600: '#7c2aed',   // primary purple
                    700: '#6a1ed3',
                    800: '#591eaa',
                    900: '#491c8b',
                    950: '#2d0a5e',
                },
                surface: {
                    DEFAULT: '#f7f8fb',
                    soft:    '#eef2f9',
                    card:    '#ffffff',
                },
            },
            backgroundImage: {
                /* MovadOne signature gradient: indigo → violet. */
                'brand-gradient':      'linear-gradient(135deg, #2926b3 0%, #4347ee 50%, #7c2aed 100%)',
                'brand-gradient-soft': 'linear-gradient(135deg, #eef0ff 0%, #ffffff 50%, #f7f1ff 100%)',
                /* Header bar gradients utk card. */
                'header-blue':   'linear-gradient(135deg, #2926b3 0%, #3331d8 100%)',
                'header-purple': 'linear-gradient(135deg, #7c2aed 0%, #6a1ed3 100%)',
            },
            boxShadow: {
                soft: '0 6px 24px -8px rgba(41, 38, 179, 0.20)',
                card: '0 2px 8px -2px rgba(41, 38, 179, 0.08)',
            },
            borderRadius: {
                'xl2': '1.25rem',
            },
        },
    },
    plugins: [],
};
