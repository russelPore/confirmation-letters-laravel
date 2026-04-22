/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
    './resources/**/*.vue',
  ],
  // Safelist dynamic color classes used by status badges
  safelist: [
    { pattern: /bg-(yellow|green|blue|red|orange|purple|gray|indigo)-(100|200|50)/ },
    { pattern: /text-(yellow|green|blue|red|orange|purple|gray|indigo)-(700|800|600)/ },
    { pattern: /border-(yellow|green|blue|red|orange|purple|gray|indigo)-(200|300)/ },
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
      },
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
  ],
};
