const colors = require('tailwindcss/colors');

// Warm neutral palette. Legacy cyan/primary/neutral class names stay in the
// codebase and resolve to these (or orange) shades, so no renaming is needed.
const gray = {
    50: 'hsl(30, 33%, 97%)',
    100: 'hsl(30, 20%, 91%)',
    200: 'hsl(28, 18%, 82%)',
    300: 'hsl(26, 15%, 65%)',
    400: 'hsl(24, 12%, 53%)',
    500: 'hsl(24, 12%, 43%)',
    600: 'hsl(23, 14%, 37%)',
    700: 'hsl(20, 14%, 24%)',
    800: 'hsl(22, 16%, 18%)',
    900: 'hsl(24, 20%, 12%)',
};

module.exports = {
    content: [
        './resources/scripts/**/*.{js,ts,tsx}',
    ],
    theme: {
        extend: {
            fontFamily: {
                header: ['"Plus Jakarta Sans"', '"Inter"', 'system-ui', 'sans-serif'],
                body: ['"Plus Jakarta Sans"', '"Inter"', 'system-ui', 'sans-serif'],
            },
            colors: {
                black: '#17100c',
                // Legacy names are kept intentionally: everything that used
                // cyan/blue now renders as the FazzLab orange accent.
                primary: colors.orange,
                fazz: colors.orange,
                gray: gray,
                neutral: gray,
                cyan: colors.orange,
                orange: colors.orange,
                // Semantic statuses are separate from the orange brand accent.
                success: colors.emerald,
                warning: colors.amber,
                danger: colors.red,
                info: colors.sky,
            },
            fontSize: {
                '2xs': '0.625rem',
            },
            transitionDuration: {
                250: '250ms',
            },
            borderColor: theme => ({
                default: theme('colors.neutral.400', 'currentColor'),
            }),
        },
    },
    plugins: [
        require('@tailwindcss/line-clamp'),
        require('@tailwindcss/forms')({
            strategy: 'class',
        }),
    ]
};
