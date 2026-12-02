import React from 'react';

export function StudentBrandLogo({ className = 'h-7 w-auto' }) {
    return (
        <svg
            viewBox="0 0 40 32"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            className={className}
            aria-hidden="true"
        >
            {/* Outer laurel / chevron wings */}
            <path
                d="M11 6C6.5 9.5 4 14.5 4 19.5C4 23.5 6 26.5 9.5 28L12.5 24C10.5 22.8 9.5 21 9.5 18.8C9.5 15.2 11.5 11.8 14.5 9.5L11 6Z"
                fill="#176444"
            />
            <path
                d="M29 6C33.5 9.5 36 14.5 36 19.5C36 23.5 34 26.5 30.5 28L27.5 24C29.5 22.8 30.5 21 30.5 18.8C30.5 15.2 28.5 11.8 25.5 9.5L29 6Z"
                fill="#176444"
            />
            {/* Center upward arrow / figure */}
            <path
                d="M20 4L26.5 18.5H22.2V26.5H17.8V18.5H13.5L20 4Z"
                fill="#18231D"
            />
            <circle cx="20" cy="11.5" r="2.6" fill="#F1D65C" />
        </svg>
    );
}

export function AdminBrandBadge({ className = 'h-7 w-7' }) {
    return (
        <span
            className={`inline-flex items-center justify-center rounded-full bg-[#176444] text-white font-bold text-xs tracking-tight select-none ${className}`}
        >
            C
        </span>
    );
}
