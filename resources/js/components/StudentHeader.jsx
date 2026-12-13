import React from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { LogOut } from 'lucide-react';
import { StudentBrandLogo } from './BrandLogo';

export default function StudentHeader({
    title = 'ALS Career Evaluator System',
    showBadge = true,
    showLogout = false,
}) {
    const navigate = useNavigate();

    const handleLogout = () => {
        localStorage.removeItem('aces_access_token');
        navigate('/login', { replace: true });
    };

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
                    {showLogout && (
                        <button
                            type="button"
                            onClick={handleLogout}
                            className="flex items-center gap-2 rounded-full bg-[#176444] px-4 py-2 text-xs font-medium text-white hover:bg-[#135338] transition-colors cursor-pointer"
                        >
                            <LogOut className="h-4 w-4 shrink-0" />
                            <span>Logout</span>
                        </button>
                    )}
                </div>
            </div>
        </header>
    );
}
