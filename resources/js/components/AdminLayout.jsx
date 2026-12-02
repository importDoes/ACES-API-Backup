import React, { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import {
    LayoutGrid,
    Users,
    ClipboardList,
    ChevronDown,
    ChevronRight,
    UserPlus,
    LogOut,
} from 'lucide-react';
import { AdminBrandBadge } from './BrandLogo';

export default function AdminLayout({ children, showFooter = false }) {
    const location = useLocation();
    const navigate = useNavigate();
    const isDashboard = location.pathname === '/admin' || location.pathname === '/admin/dashboard';
    const isRegister = location.pathname === '/admin/register';
    const [assessmentsOpen, setAssessmentsOpen] = useState(isDashboard);

    return (
        <div className="flex min-h-screen bg-[#F3F4EF] text-[#1A1A1A]">
            {/* Dark Forest Sidebar */}
            <aside className="flex w-56 shrink-0 flex-col justify-between bg-[#18231D] px-3.5 py-4 text-white">
                <div>
                    {/* Workspace Pill */}
                    <div className="mb-5">
                        <div className="flex w-full items-center justify-center rounded-md bg-[#176444] px-3 py-2 text-[11px] font-semibold uppercase tracking-widest text-white">
                            ADMIN WORKSPACE
                        </div>
                    </div>

                    {/* Navigation */}
                    <nav className="space-y-1">
                        <Link
                            to="/admin"
                            className={`flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-medium transition-colors ${
                                isDashboard
                                    ? 'bg-[#F8FAFC] text-[#18231D] font-semibold shadow-sm'
                                    : 'text-[#B7C4BC] hover:bg-white/5 hover:text-white'
                            }`}
                        >
                            <LayoutGrid
                                className={`h-4 w-4 ${
                                    isDashboard ? 'text-[#D9A726]' : 'text-[#8FA396]'
                                }`}
                            />
                            <span>Dashboard</span>
                        </Link>

                        <Link
                            to="/admin"
                            className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-medium text-[#B7C4BC] hover:bg-white/5 hover:text-white transition-colors"
                        >
                            <Users className="h-4 w-4 text-[#8FA396]" />
                            <span>Students</span>
                        </Link>

                        {/* Assessments Expandable */}
                        <div>
                            <button
                                type="button"
                                onClick={() => setAssessmentsOpen((prev) => !prev)}
                                className="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-xs font-medium text-[#B7C4BC] hover:bg-white/5 hover:text-white transition-colors"
                            >
                                <span className="flex items-center gap-3">
                                    <ClipboardList className="h-4 w-4 text-[#8FA396]" />
                                    <span>Assessments</span>
                                </span>
                                {assessmentsOpen ? (
                                    <ChevronDown className="h-3.5 w-3.5 text-[#8FA396]" />
                                ) : (
                                    <ChevronRight className="h-3.5 w-3.5 text-[#8FA396]" />
                                )}
                            </button>

                            {assessmentsOpen && (
                                <div className="mt-1 space-y-1 pl-9 pr-1">
                                    <Link
                                        to="/processing"
                                        className="block rounded-md px-2.5 py-1.5 text-[11px] text-[#A3B3AA] hover:bg-white/5 hover:text-white transition-colors"
                                    >
                                        All Submissions
                                    </Link>
                                    <Link
                                        to="/roadmap"
                                        className="flex items-center justify-between rounded-md px-2.5 py-1.5 text-[11px] text-[#A3B3AA] hover:bg-white/5 hover:text-white transition-colors"
                                    >
                                        <span>Guidance Queue</span>
                                        <span className="inline-flex items-center justify-center rounded-full bg-[#F1D65C] px-1.5 py-0.5 text-[10px] font-bold leading-none text-[#18231D]">
                                            15
                                        </span>
                                    </Link>
                                </div>
                            )}
                        </div>

                        <Link
                            to="/admin/register"
                            className={`flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-medium transition-colors ${
                                isRegister
                                    ? 'bg-[#F8FAFC] text-[#18231D] font-semibold shadow-sm'
                                    : 'text-[#B7C4BC] hover:bg-white/5 hover:text-white'
                            }`}
                        >
                            <UserPlus
                                className={`h-4 w-4 ${
                                    isRegister ? 'text-[#D9A726]' : 'text-[#8FA396]'
                                }`}
                            />
                            <span>Register Student</span>
                        </Link>
                    </nav>
                </div>

                {/* Bottom Logout */}
                <button
                    type="button"
                    onClick={() => navigate('/')}
                    className="flex w-full items-center gap-2.5 rounded-lg bg-[#176444] px-3.5 py-2.5 text-xs font-medium text-white hover:bg-[#135338] transition-colors cursor-pointer"
                >
                    <LogOut className="h-4 w-4" />
                    <span>Logout</span>
                </button>
            </aside>

            {/* Right Main Area */}
            <div className="flex flex-1 flex-col min-w-0">
                {/* Top Header */}
                <header className="flex h-14 items-center justify-between border-b border-[#E2E4DC] bg-white px-7">
                    <div className="flex items-center gap-2.5">
                        <AdminBrandBadge />
                        <span className="text-sm font-semibold text-[#1A1A1A]">
                            ALS Career Evaluator System
                        </span>
                    </div>

                    <Link
                        to="/"
                        className="text-[11px] font-semibold uppercase tracking-wider text-[#1A1A1A] hover:text-[#176444] transition-colors"
                    >
                        SCHOOL / STUDENT PORTAL
                    </Link>
                </header>

                {/* Page Content */}
                <main className="flex-1 px-8 py-6">{children}</main>

                {showFooter && (
                    <footer className="flex flex-wrap items-center justify-between gap-2 border-t border-[#E2E4DC] bg-white px-8 py-3 text-[11px] text-[#6B7280]">
                        <span>
                            &copy; 2026 CareerFlow Assessment Platform. Adheres to National Career Assessment Criteria.
                        </span>
                        <span>Admin Support: guidance@deped.gov.ph</span>
                    </footer>
                )}
            </div>
        </div>
    );
}
