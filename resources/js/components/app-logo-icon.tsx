import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 48 48"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                d="M24 3 6 10v12c0 11.2 7.7 19.6 18 23 10.3-3.4 18-11.8 18-23V10L24 3Z"
                fill="currentColor"
                opacity="0.18"
            />
            <path
                d="M24 3 6 10v12c0 11.2 7.7 19.6 18 23 10.3-3.4 18-11.8 18-23V10L24 3Z"
                stroke="currentColor"
                strokeWidth="2.4"
                strokeLinejoin="round"
            />
            <path
                d="M24 35V17"
                stroke="currentColor"
                strokeWidth="2.2"
                strokeLinecap="round"
            />
            <path
                d="M24 25c-5.5 0-9-3.4-9-8.5 5.6 0 9 3.3 9 8.5Z"
                fill="currentColor"
            />
            <path
                d="M24 30c5.5 0 9-3.4 9-8.5-5.6 0-9 3.3-9 8.5Z"
                fill="currentColor"
            />
        </svg>
    );
}
