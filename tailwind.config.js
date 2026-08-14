const path = require("path");

/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    path.resolve(__dirname, "./frontend/**/*.php"),
    path.resolve(__dirname, "./backend/**/*.php"),
    path.resolve(__dirname, "./router/**/*.php"),
    path.resolve(__dirname, "./*.php"),
    path.resolve(__dirname, "./frontend/**/*.html"),
    path.resolve(__dirname, "./frontend/**/*.js"),
  ],
  theme: {
    extend: {
      colors: {
        emerald: {
          50: "#ecfdf5",
          100: "#d1fae5",
          200: "#a7f3d0",
          300: "#6ee7b7",
          400: "#34d399",
          500: "#10b981",
          600: "#059669",
          700: "#047857",
          800: "#065f46",
          900: "#064e3b",
          950: "#022c22",
        },
        "glass-dark": "#0b1220",
        "glass-line": "rgba(255,255,255,0.12)",
      },
      fontFamily: {
        sans: ["Inter", "system-ui", "sans-serif"],
      },
      backdropBlur: {
        xs: "2px",
      },
      boxShadow: {
        // Skeuomorphic: raised glass with inner top highlight
        glass: "0 20px 60px -12px rgba(2,6,23,0.55), inset 0 1px 0 rgba(255,255,255,0.22)",
        "glass-lg": "0 32px 90px -20px rgba(2,6,23,0.65), inset 0 1px 0 rgba(255,255,255,0.25)",
        // Recessed (inset) field — a "depressed" glass input
        inset: "inset 0 2px 6px rgba(2,6,23,0.25), inset 0 1px 0 rgba(255,255,255,0.08)",
        // Beveled glossy button bottom depth
        bevel: "0 1px 0 rgba(255,255,255,0.28) inset, 0 -3px 8px rgba(0,0,0,0.35) inset, 0 10px 24px -8px rgba(5,150,105,0.55)",
        glow: "0 0 0 1px rgba(16,185,129,0.35), 0 0 24px rgba(16,185,129,0.45)",
      },
      animation: {
        "orb-1": "orb1 14s ease-in-out infinite",
        "orb-2": "orb2 18s ease-in-out infinite",
        "orb-3": "orb3 22s ease-in-out infinite",
        shimmer: "shimmer 2.5s linear infinite",
        "float-slow": "float 7s ease-in-out infinite",
      },
      keyframes: {
        orb1: {
          "0%,100%": { transform: "translate(0,0) scale(1)" },
          "50%": { transform: "translate(6rem,-3rem) scale(1.15)" },
        },
        orb2: {
          "0%,100%": { transform: "translate(0,0) scale(1)" },
          "50%": { transform: "translate(-5rem,4rem) scale(0.9)" },
        },
        orb3: {
          "0%,100%": { transform: "translate(0,0) scale(1)" },
          "50%": { transform: "translate(3rem,5rem) scale(1.1)" },
        },
        shimmer: {
          "0%": { backgroundPosition: "200% 0" },
          "100%": { backgroundPosition: "-200% 0" },
        },
      },
    },
  },
  plugins: [],
};

