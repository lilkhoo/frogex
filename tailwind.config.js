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
                brand: {
                    50:  '#eff6ff',
                    100: '#dbeafe',
                    200: '#bfdbfe',
                    300: '#93c5fd',
                    400: '#60a5fa',
                    500: '#3b82f6',
                    600: '#2563eb',
                    700: '#1d4ed8',
                    800: '#1e40af',
                    900: '#1e3a8a',
                    950: '#172554',
                },
                surface: {
                    DEFAULT: '#f6f9ff',
                    soft:    '#eaf1ff',
                    card:    '#ffffff',
                },
            },
            boxShadow: {
                soft: '0 6px 24px -8px rgba(30, 64, 175, 0.15)',
                card: '0 2px 8px -2px rgba(30, 64, 175, 0.08)',
            },
            borderRadius: {
                'xl2': '1.25rem',
            },
        },
    },
    plugins: [],
};
