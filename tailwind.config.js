const path = require("path");

/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    path.resolve(__dirname, "./frontend/**/*.php"),
    path.resolve(__dirname, "./*.php"),
    path.resolve(__dirname, "./**/*.html"),
    path.resolve(__dirname, "./**/*.js"),
  ],
  theme: {
    extend: {},
  },
  plugins: [],
};
