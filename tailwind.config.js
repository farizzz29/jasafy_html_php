/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./public/**/*.{html,js,php}'],
  theme: {
  extend: {
    keyframes: {
      slide: {
        '0%, 45%': { transform: 'translateX(0)' },
        '50%, 95%': { transform: 'translateX(-100vw)' },
        '100%': { transform: 'translateX(0)' },
      }
    },
    animation: {
      slide: 'slide 8s infinite'
    }
  }
},
    extend: {},
  plugins: [],
}

