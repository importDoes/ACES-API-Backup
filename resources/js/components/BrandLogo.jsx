import React from 'react';
import logoImg from '../assets/logo.png';

export function StudentBrandLogo({ className = 'h-7 w-auto' }) {
    return (
        <img
            src={logoImg}
            alt="ALS Career Evaluator System"
            className={`object-contain ${className}`}
        />
    );
}

export function AdminBrandBadge({ className = 'h-7 w-7' }) {
    return (
        <img
            src={logoImg}
            alt="ALS Career Evaluator System"
            className={`object-contain ${className}`}
        />
    );
}
