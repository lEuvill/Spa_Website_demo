module.exports = {
  content: ["./**/*.php", "./**/*.html"],
  theme: {
    extend: {
      colors: {
        spaGreen: '#0e3f37',
        spaGold: '#d4b26a',
        spaIvory: '#f8f5ef',
        spaWhite: '#ffffff',
        spaAccent: '#e2d4c3'
      },
      fontFamily: {
        heading: ['"Playfair Display"', 'serif'],
        body: ['Inter', 'sans-serif']
      }
    }
  },
  plugins: [],
}
