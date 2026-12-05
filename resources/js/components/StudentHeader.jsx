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

                <div className="flex items-center gap-3">
                    {showBadge && (
                        <Link
                            to="/admin"
                            title="Switch to Admin Workspace"
                            className="rounded border border-[#DCE0D5] bg-white px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-[#4B5563] hover:border-[#176444] hover:text-[#176444] transition-colors"
                        >
                            STUDENT ACCESS
                        </Link>
                    )}
                </div>
            </div>
        </header>
    );
}
