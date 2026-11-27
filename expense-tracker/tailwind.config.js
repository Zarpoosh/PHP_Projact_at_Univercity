/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./app/helpers.php', './app/Views/**/*.php', './public/assets/js/app.js'],
  theme: {
    extend: {
      fontFamily: { sans: ['Vazirmatn', 'Tahoma', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
    },
  },
  plugins: [],
};
