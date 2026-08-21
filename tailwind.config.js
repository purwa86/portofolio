import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ["Figtree", ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Token semantik dark theme InvestTrack, dipusatkan di sini
                // supaya konsisten di seluruh view (bukan hardcode gray-900
                // dkk tersebar). Diambil dari referensi visual user.
                invest: {
                    bg: "#0a0a0b", // Latar belakang utama halaman
                    surface: "#18181b", // Latar belakang card
                    "surface-2": "#232326", // Card sekunder / hover state
                    border: "#2a2a2e", // Garis pembatas antar elemen
                    text: "#f4f4f5", // Teks utama
                    muted: "#8b8b93", // Teks label/sekunder
                    green: "#22c55e", // Positif: BUY, Deposit, gain
                    "green-dim": "#16a34a", // Hover/border varian hijau
                    red: "#ef4444", // Negatif: SELL, Withdraw, loss
                    "red-dim": "#dc2626",
                    amber: "#f59e0b", // Dividen
                    purple: "#a855f7", // Benchmark IHSG
                    blue: "#3b82f6", // Aksen netral/informasi
                },
            },
        },
    },

    plugins: [forms],
};
