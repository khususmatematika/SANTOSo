import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import containerQueries from '@tailwindcss/container-queries';

const cssVar = (nama) => `rgb(var(${nama}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    // Kelas "dark:" milik modul Bank Soal sengaja tidak diaktifkan (SANTOSO hanya tema terang).
    darkMode: ['class', '.santoso-gelap-tidak-dipakai'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,ts,js}',
    ],
    theme: {
        extend: {
            fontFamily: { sans: ['Inter', ...defaultTheme.fontFamily.sans] },
            colors: {
                primary: {
                    50: '#eff4ff', 100: '#dde1ff', 200: '#b8c4ff', 300: '#93a5ff', 400: '#5570e0',
                    500: '#3755c3', 600: '#1e40af', 700: '#173bab', 800: '#0d2f8e', 900: '#00288e',
                },
                success: { DEFAULT: '#10B981', 50: '#ecfdf5', 500: '#10b981', 700: '#047857' },
                danger: { DEFAULT: '#EF4444', 50: '#fff1f2', 500: '#e11d48', 600: '#be123c', 700: '#9f1239' },
                warning: { DEFAULT: '#F59E0B', 50: '#fffbeb', 500: '#f59e0b', 700: '#b45309' },
                accent: { 50: '#e6f7f4', 100: '#c2ece5', 500: '#0f9d8a', 600: '#0c8574', 700: '#0a6b5e' },
                // Token modul Bank Soal (nilai diisi oleh .bs-app di bank-soal.css)
                canvas: cssVar('--c-canvas'),
                surface: cssVar('--c-surface'),
                'surface-2': cssVar('--c-surface-2'),
                line: cssVar('--c-line'),
                ink: { DEFAULT: cssVar('--c-ink'), soft: cssVar('--c-ink-soft'), faint: cssVar('--c-ink-faint') },
            },
            boxShadow: {
                card: '0 1px 3px 0 rgba(0,0,0,0.06), 0 1px 2px -1px rgba(0,0,0,0.06)',
                'card-hover': '0 4px 12px -2px rgba(0,0,0,0.08), 0 2px 4px -2px rgba(0,0,0,0.05)',
                soft: '0 1px 2px rgb(15 23 42 / 0.04), 0 4px 16px rgb(15 23 42 / 0.06)',
                pop: '0 10px 40px rgb(15 23 42 / 0.18)',
            },
            borderRadius: { xl: '0.875rem', card: '1rem' },
        },
    },
    plugins: [forms, containerQueries],
};
