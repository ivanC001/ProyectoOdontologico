import type { SVGAttributes } from 'react';

/**
 * Provisional logo mark (stylized tooth). Replace it when the clinic's
 * definitive brand is available.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            viewBox="0 0 32 32"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            {...props}
        >
            <path
                d="M16 7.2c-1.9-1.6-4-2.4-6.2-2.2C6.4 5.3 4.5 8.2 4.8 12c.2 2.6 1.2 4.6 2.1 6.8.8 2 1.2 4.3 1.6 6.5.3 1.6 1.2 2.6 2.4 2.6 1.4 0 2-1.2 2.4-3l.7-3.4c.3-1.3 1-2 2-2s1.7.7 2 2l.7 3.4c.4 1.8 1 3 2.4 3 1.2 0 2.1-1 2.4-2.6.4-2.2.8-4.5 1.6-6.5.9-2.2 1.9-4.2 2.1-6.8.3-3.8-1.6-6.7-5-7-2.2-.2-4.3.6-6.2 2.2Z"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinejoin="round"
            />
            <path
                d="M11.5 10.5c1.4-.9 3-1 4.5-.3"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
            />
        </svg>
    );
}
