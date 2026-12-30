import type { SVGAttributes } from 'react';
import { cn } from '@/lib/utils';

/**
 * The app's logo: an envelope cut into shares. Same drawing as
 * public/favicon.svg and the home screen icons, inline so that its colours
 * follow the theme chosen in the app.
 */
export default function AppLogoIcon({
    className,
    ...props
}: SVGAttributes<SVGElement>) {
    return (
        <svg
            viewBox="0 0 32 32"
            aria-hidden="true"
            {...props}
            className={cn('aspect-square', className)}
        >
            <path
                className="fill-[#f2c14e]"
                d="M0 5.5A5.5 5.5 0 0 1 5.5 0h21A5.5 5.5 0 0 1 32 5.5v.1a.8.8 0 0 1-.32.64L17.8 16.65a3 3 0 0 1-3.6 0L.32 6.24A.8.8 0 0 1 0 5.6z"
            />
            <path
                className="fill-[#006b4b] dark:fill-white"
                d="M0 11.35a.8.8 0 0 1 1.28-.64l11.12 8.34a6 6 0 0 0 7.2 0l.12-.09a.8.8 0 0 1 1.28.64v11.6a.8.8 0 0 1-.8.8H5.5A5.5 5.5 0 0 1 0 26.5z"
            />
            <path
                className="fill-[#249a6e] dark:fill-[#9ee3c4]"
                d="M24 16.15a.8.8 0 0 1 .32-.64l6.4-4.8a.8.8 0 0 1 1.28.64V26.5a5.5 5.5 0 0 1-5.5 5.5h-1.7a.8.8 0 0 1-.8-.8z"
            />
        </svg>
    );
}
