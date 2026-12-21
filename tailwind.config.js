import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * "The khata, kept kindly."
 *
 * Structure comes from the Nepali ledger book: ruled rows, figures aligned in
 * a column, running totals. Colour is the client's pastel palette, kept — with
 * a deeper shade of each hue added so text and controls can actually meet
 * contrast on a pastel ground.
 *
 * Radii and shadows are scales, not single values: a page section, a ledger
 * row and a control should not all be equally round or equally raised.
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                // Mukta (Ek Type) is Devanagari-first with a harmonised Latin,
                // so a Nepali date and a rupee figure set as one system.
                sans: ['Mukta', ...defaultTheme.fontFamily.sans],
                nepali: ['Mukta', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', 'Mukta', ...defaultTheme.fontFamily.sans],
            },

            fontSize: {
                // 16px floor on anything typed into, so iOS does not zoom.
                input: ['1rem', { lineHeight: '1.5rem' }],
            },

            colors: {
                butter: {
                    50: '#FFFDF4',
                    100: '#FEF8E0',
                    200: '#FDEFBD',
                    300: '#FBE49A',
                    400: '#F7D46B',
                    500: '#EFC04A',
                    700: '#8A6410',
                },
                blush: {
                    50: '#FFF7F9',
                    100: '#FFEAF0',
                    200: '#FFD4E0',
                    300: '#FFBACD',
                    400: '#F998B3',
                    500: '#EE7A9B',
                    700: '#B23A63',
                },
                cream: {
                    50: '#FFFDFA',
                    100: '#FDF8F1',
                    200: '#F5EDE1',
                    300: '#E8DACA',
                },
                peach: {
                    100: '#FFF1E6',
                    200: '#FFDFC7',
                    300: '#FFC9A3',
                    400: '#FDAE7B',
                    700: '#A3481F',
                },
                lavender: {
                    50: '#FAF8FF',
                    100: '#F1ECFB',
                    200: '#E2D9F6',
                    300: '#CDBEEE',
                    400: '#B29FE0',
                    700: '#5B4694',
                },
                sage: {
                    100: '#EAF6EE',
                    200: '#CFEBD9',
                    300: '#A8D8B9',
                    400: '#7FC49A',
                    500: '#5CA97C',
                    700: '#2F6847',
                },

                // Plum-grey, tinted toward the cream ground. The low end is
                // darker than before so small labels clear contrast.
                ink: {
                    50: '#FFFDFA',
                    100: '#FDF8F1',
                    200: '#F5EDE1',
                    300: '#E8DACA',
                    400: '#8A8094',
                    500: '#6B6278',
                    600: '#534B5F',
                    700: '#3E3749',
                    800: '#2A2433',
                    900: '#1B1622',
                },

                // Semantic aliases onto the pastels.
                brand: {
                    50: '#FFF7F9',
                    100: '#FFEAF0',
                    200: '#FFD4E0',
                    300: '#FFBACD',
                    400: '#F998B3',
                    500: '#EE7A9B',
                    600: '#D2547D',
                    700: '#B23A63',
                    800: '#8E2C4D',
                },
                positive: {
                    50: '#F3FAF6',
                    100: '#EAF6EE',
                    200: '#CFEBD9',
                    300: '#A8D8B9',
                    500: '#5CA97C',
                    600: '#428760',
                    700: '#2F6847',
                },
                negative: {
                    50: '#FFF5F1',
                    100: '#FFE7DC',
                    200: '#FFCDB6',
                    300: '#FDAE7B',
                    500: '#EE8A5C',
                    600: '#C86038',
                    700: '#A3481F',
                },
                warning: {
                    50: '#FFFDF4',
                    100: '#FEF8E0',
                    200: '#FDEFBD',
                    300: '#FBE49A',
                    500: '#EFC04A',
                    600: '#B98B18',
                    700: '#8A6410',
                },
            },

            // Concentric: a section contains rows contains controls.
            borderRadius: {
                section: '1.25rem',
                row: '0.625rem',
                control: '0.5rem',
            },

            // Layered — ambient spread plus a tighter direct shadow.
            boxShadow: {
                raised: '0 1px 2px -1px rgba(63, 48, 72, 0.12), 0 4px 12px -4px rgba(63, 48, 72, 0.10)',
                float: '0 2px 4px -2px rgba(63, 48, 72, 0.14), 0 12px 28px -8px rgba(63, 48, 72, 0.16)',
                inset_soft: 'inset 0 1px 2px rgba(63, 48, 72, 0.06)',
            },

            keyframes: {
                // One orchestrated entrance for the page's single hero moment.
                'rise': {
                    '0%': { opacity: '0', transform: 'translateY(8px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'grow-x': {
                    '0%': { transform: 'scaleX(0)' },
                    '100%': { transform: 'scaleX(1)' },
                },
            },

            animation: {
                rise: 'rise 0.42s cubic-bezier(0.22, 1, 0.36, 1) both',
                'grow-x': 'grow-x 0.7s cubic-bezier(0.22, 1, 0.36, 1) both',
            },
        },
    },

    plugins: [forms],
};
