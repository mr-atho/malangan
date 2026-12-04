import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Skala abu-abu bernuansa biru untuk teks, garis, dan permukaan.
const neutral = { 50: '#F4F9FC', 100: '#E6F0F5', 200: '#D3E1E9', 300: '#B3C5D0', 400: '#617582', 500: '#516471', 600: '#40515C', 700: '#303E48', 800: '#212C34', 900: '#151B22', 950: '#0B0F13' };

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
                sans: ['Plus Jakarta Sans', 'Inter', ...defaultTheme.fontFamily.sans],
                display: ['Montserrat', ...defaultTheme.fontFamily.sans],
            },
            fontSize: { xs: ['0.8125rem', '1.125rem'], sm: ['0.9375rem', '1.375rem'] },
            spacing: { 4.5: '1.125rem' },
            colors: {
                // Netral & aksen bawaan Tailwind disamakan dengan palet tema
                gray: neutral,
                zinc: neutral,
                emerald: { 50: '#EAF6EE', 100: '#D5EDDD', 200: '#ACD5B5', 300: '#7DBB8C', 400: '#4FB377', 500: '#2EAA61', 600: '#1E874A', 700: '#14663A', 800: '#11532F', 900: '#0D3F24', 950: '#072616' },
                amber: { 50: '#FDF3EA', 100: '#FBE4D1', 200: '#F5C9A4', 300: '#EFAC75', 400: '#E98F4F', 500: '#E37832', 600: '#A34E12', 700: '#8F440F', 800: '#74370C', 900: '#5A2B0A', 950: '#331705' },
                // Warna status, dilembutkan agar serasi
                blue: { 50: '#EEF8FE', 100: '#DCEDF6', 200: '#C5DCE8', 300: '#9FC3D7', 400: '#6E9FBB', 500: '#3B7092', 600: '#2F617F', 700: '#245270', 800: '#1D435C', 900: '#163447' },
                indigo: { 50: '#EEF2EE', 100: '#D5DFDD', 200: '#B8C9C6', 300: '#94ABA8', 400: '#6F8B88', 500: '#55726F', 600: '#455F5C', 700: '#3B504E', 800: '#304240', 900: '#263433' },
                purple: { 50: '#F6F0EC', 100: '#EBDFD6', 200: '#D8C3B3', 300: '#C0A18A', 400: '#A57F64', 500: '#8A6549', 600: '#70503A', 700: '#5F4432', 800: '#4D3829', 900: '#3C2C21' },
                'gold-dk': '#6E4615',
                navy: '#3B7092', // Biru baja
                gold: '#8A5A1E', // Emas label
                'cod-gray': '#1A1F18', // Zinc-900
                'spicy-pink': '#B0936B', // Muted Dark Gold
                'cream': '#E7F0EB', // Mint terang
            },
        },
    },

    safelist: [
        { pattern: /bg-(yellow|blue|indigo|green|red|gray|emerald|amber|purple)-100/ },
        { pattern: /text-(yellow|blue|indigo|green|red|gray|emerald|amber|purple)-700/ },
        { pattern: /text-(yellow|blue|indigo|green|red|gray|emerald|amber|purple)-600/ },
        { pattern: /border-(yellow|blue|indigo|green|red|gray|emerald|amber|purple)-200/ },
    ],

    plugins: [forms],
};
