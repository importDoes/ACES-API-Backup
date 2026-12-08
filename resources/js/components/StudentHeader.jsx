import React from 'react';
import { Link } from 'react-router-dom';
import { StudentBrandLogo } from './BrandLogo';

export default function StudentHeader({
    title = 'ALS Career Evaluator System',
    showBadge = true,
}) {
    return (
        <header className="w-full border-b border-[#E2E4DC] bg-[#F3F4EF]">
            <div className="mx-auto flex h-14 max-w-6xl items-center justify-between px-6">
                <Link to="/student" className="flex items-center gap-2.5 group">
                    <StudentBrandLogo className="h-7 w-9" />
                    <span className="text-sm font-semibold tracking-tight text-[#1A1A1A] group-hover:text-[#176444] transition-colors">
                        {title}
                    </span>
                </Link>

                <div className="flex items-center gap-3" />
            </div>
        </header>
    );
}
