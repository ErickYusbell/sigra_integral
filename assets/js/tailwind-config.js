tailwind.config = {
  theme: {
    extend: {
      colors: {
        blue: {
          50: '#eef5f6', 100: '#d8e8ea', 200: '#b4d1d5', 300: '#86b3ba',
          400: '#57929c', 500: '#3a7884', 600: '#2b616c', 700: '#244e58',
          800: '#1d4049', 900: '#12333b', 950: '#0a242a'
        },
        yellow: {
          50: '#fbf6ea', 100: '#f5e9cc', 200: '#ecd39b', 300: '#dfb763',
          400: '#d09f3e', 500: '#b9852a', 600: '#9a6a1f', 700: '#7b511b',
          800: '#66431b', 900: '#57391a', 950: '#321f0b'
        },
        gray: {
          50: '#faf9f6', 100: '#f1efe9', 200: '#e3e0d7', 300: '#cbc7bb',
          400: '#a3a095', 500: '#7c7a70', 600: '#5f5d55', 700: '#4b4a44',
          800: '#33332f', 900: '#232320', 950: '#161614'
        },
        green: {
          50: '#eef5f0', 100: '#d8e9dd', 200: '#b3d3bd', 300: '#86b595',
          400: '#5b9670', 500: '#3f7a55', 600: '#2f6244', 700: '#284f39',
          800: '#223f2f', 900: '#1c3428', 950: '#102018'
        },
        red: {
          50: '#fbefee', 100: '#f6dcda', 200: '#eeb9b5', 300: '#e08d87',
          400: '#cd625b', 500: '#b3433b', 600: '#99322b', 700: '#7f2924',
          800: '#68231f', 900: '#551e1b', 950: '#33100e'
        },
        amber: {
          50: '#fcf6ea', 100: '#f8ead0', 200: '#f0d39e', 300: '#e5b767',
          400: '#d69b3d', 500: '#bd7f22', 600: '#a0651b', 700: '#814f19',
          800: '#6b411a', 900: '#5a3719', 950: '#321f0b'
        },
        // Los acentos fríos se alinean con el petróleo institucional.
        sky: {
          50: '#eff5f6', 100: '#dcebed', 200: '#bbd8dc', 300: '#8ebcc3',
          400: '#5f9aa4', 500: '#417e89', 600: '#336670', 700: '#2b535c',
          800: '#26454d', 900: '#213b42', 950: '#10252a'
        },
        cyan: {
          50: '#eff5f6', 100: '#dcebed', 200: '#bbd8dc', 300: '#8ebcc3',
          400: '#5f9aa4', 500: '#417e89', 600: '#336670', 700: '#2b535c',
          800: '#26454d', 900: '#213b42', 950: '#10252a'
        },
        emerald: {
          50: '#eef5f0', 100: '#d8e9dd', 200: '#b3d3bd', 300: '#86b595',
          400: '#5b9670', 500: '#3f7a55', 600: '#2f6244', 700: '#284f39',
          800: '#223f2f', 900: '#1c3428', 950: '#102018'
        },
        // Sustituye los morados por un gris azulado institucional.
        purple: {
          50: '#f2f4f6', 100: '#e3e8ec', 200: '#c6d0d8', 300: '#a3b2be',
          400: '#7d8f9e', 500: '#5f7383', 600: '#4a5d6b', 700: '#3c4c58',
          800: '#333f49', 900: '#2c363e', 950: '#1a2126'
        },
        // El naranja de avisos operativos pasa al ocre municipal.
        orange: {
          50: '#fcf6ea', 100: '#f8ead0', 200: '#f0d39e', 300: '#e5b767',
          400: '#d69b3d', 500: '#bd7f22', 600: '#a0651b', 700: '#814f19',
          800: '#6b411a', 900: '#5a3719', 950: '#321f0b'
        }
      },
      fontFamily: {
        sans: ['"Public Sans"', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
        display: ['Archivo', '"Public Sans"', 'system-ui', 'sans-serif']
      },
      borderRadius: {
        DEFAULT: '3px', md: '4px', lg: '6px', xl: '8px', '2xl': '10px', '3xl': '12px'
      },
      borderColor: {
        DEFAULT: '#e3e0d7'
      },
      divideColor: {
        DEFAULT: '#e3e0d7'
      },
      boxShadow: {
        sm: '0 1px 2px rgba(24,35,38,0.06)',
        DEFAULT: '0 1px 3px rgba(24,35,38,0.08)',
        md: '0 3px 8px -4px rgba(24,35,38,0.12)',
        lg: '0 8px 20px -12px rgba(24,35,38,0.18)',
        xl: '0 16px 32px -20px rgba(24,35,38,0.25)'
      }
    }
  }
};
