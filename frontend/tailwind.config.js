/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,ts,jsx,tsx}'],
  theme: {
    extend: {
      colors: {
        primary: {
          50: '#fff4eb',
          100: '#ffe4cc',
          200: '#ffc999',
          300: '#ffad66',
          400: '#ff9133',
          500: '#ff6a00',
          600: '#e65f00',
          700: '#cc5500',
          800: '#b34a00',
          900: '#993f00',
          950: '#662900',
          main: '#ff6a00',
          contrastText: '#ffffff',
        },

        secondary: {
          50: '#f7f8f8',
          100: '#edeef1',
          200: '#d8dbdf',
          300: '#b6bac3',
          400: '#8e95a2',
          500: '#6b7280',
          600: '#5b616e',
          700: '#4a4e5a',
          800: '#40444c',
          900: '#383a42',
          950: '#25272c',
        },
      },

      animation: {
        fall: 'fall 10s linear infinite',
      },

      keyframes: {
        fall: {
          '0%': {
            transform: 'translateY(-100%)',
            opacity: '0',
          },
          '25%': {
            opacity: '1',
          },
          '100%': {
            transform: 'translateY(100vh)',
            opacity: '0',
          },
        },
      },
    },
  },

  plugins: [],
};