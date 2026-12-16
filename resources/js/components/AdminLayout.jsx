import React, { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import {
    LayoutGrid,
    Users,
    ChevronLeft,
    ChevronRight,
    UserPlus,
    LogOut,
    ShieldCheck,
    UserCog,
    Layers,
    ClipboardCheck,
    Activity,
} from 'lucide-react';
import { AdminBrandBadge } from './BrandLogo';

export default function AdminLayout({ children, showFooter = false }) {
    const location = useLocation();
    const navigate = useNavigate();
    const isSuperadminArea = location.pathname.startsWith('/superadmin');
    const isDashboard = location.pathname === '/admin' || location.pathname === '/admin/dashboard';
    const isRegister = location.pathname === '/admin/register';
    const isStudents = location.pathname === '/admin/students';
    const [collapsed, setCollapsed] = useState(() => {
        return localStorage.getItem('aces_admin_sidebar_collapsed') === 'true';
    });

    const toggleCollapsed = () => {
        setCollapsed((prev) => {
            const next = !prev;
            localStorage.setItem('aces_admin_sidebar_collapsed', String(next));
            return next;
        });
    };

    const navItems = isSuperadminArea
        ? [
              {
                  label: 'Overview',
                  to: '/superadmin',
                  icon: LayoutGrid,
                  active: location.pathname === '/superadmin',
              },
              {
                  label: 'Users & Accounts',
                  to: '/superadmin/users',
                  icon: UserCog,
                  active: location.pathname.startsWith('/superadmin/users'),
              },
              {
                  label: 'Roles & Permissions',
                  to: '/superadmin/rbac',
                  icon: ShieldCheck,
                  active: location.pathname.startsWith('/superadmin/rbac'),
              },
              {
                  label: 'Content Management',
                  to: '/superadmin/content',
                  icon: Layers,
                  active: location.pathname.startsWith('/superadmin/content'),
              },
              {
                  label: 'AI & Oversight',
                  to: '/superadmin/oversight',
                  icon: ClipboardCheck,
                  active: location.pathname.startsWith('/superadmin/oversight'),
              },
              {
                  label: 'System Health',
                  to: '/superadmin/system',
                  icon: Activity,
                  active: location.pathname.startsWith('/superadmin/system'),
              },
          ]
        : [
              {
                  label: 'Dashboard',
                  to: '/admin',
                  icon: LayoutGrid,
                  active: isDashboard,
              },
              {
                  label: 'Register Student',
                  to: '/admin/register',
                  icon: UserPlus,
                  active: isRegister,
              },
              {
                  label: 'Students',
                  to: '/admin/students',
                  icon: Users,
                  active: isStudents,
              },
          ];

    return (
        <div className="flex min-h-screen bg-[#F3F4EF] text-[#1A1A1A]">
            {/* Collapsible Dark Forest Sidebar Drawer */}
            <aside
                className={`sticky top-0 flex h-screen shrink-0 flex-col justify-between bg-[#121613] py-5 text-white transition-all duration-200 ${
                    collapsed ? 'w-20 px-3' : 'w-60 px-4'
                }`}
            >
                <div className="flex min-h-0 flex-1 flex-col">
                    {/* Brand + Drawer Toggle */}
                    <div
                        className={`mb-6 flex flex-col items-center ${
                            collapsed ? 'gap-3' : 'gap-2'
                        }`}
                    >
                        <div className="flex w-full items-center justify-between">
                            <div
                                className={`flex items-center gap-2 ${
                                    collapsed ? 'mx-auto' : ''
                                }`}
                            >
                                <AdminBrandBadge />
                            </div>
                            {!collapsed && (
                                <button
                                    type="button"
                                    onClick={toggleCollapsed}
                                    aria-label="Collapse sidebar"
                                    className="flex h-7 w-7 items-center justify-center rounded-full text-[#9CA3AF] hover:bg-white/10 hover:text-white transition-colors cursor-pointer"
                                >
                                    <ChevronLeft className="h-4 w-4" />
                                </button>
                            )}
                        </div>

                        {!collapsed ? (
                            <p className="w-full text-center text-xs font-semibold tracking-tight text-white">
                                ALS Career Evaluator System
                            </p>
                        ) : (
                            <button
                                type="button"
                                onClick={toggleCollapsed}
                                aria-label="Expand sidebar"
                                className="flex h-7 w-7 items-center justify-center rounded-full text-[#9CA3AF] hover:bg-white/10 hover:text-white transition-colors cursor-pointer"
                            >
                                <ChevronRight className="h-4 w-4" />
                            </button>
                        )}
                    </div>

                    {/* Scrollable Navigation */}
                    <nav className="flex-1 space-y-2 overflow-y-auto pr-0.5">
                        {navItems.map((item) => {
                            const Icon = item.icon;
                            return (
                                <Link
                                    key={item.to}
                                    to={item.to}
                                    title={collapsed ? item.label : undefined}
                                    className={`flex items-center transition-colors ${
                                        collapsed
                                            ? 'justify-center rounded-2xl p-2'
                                            : 'gap-3 rounded-full px-3 py-2 text-xs font-medium'
                                    } ${
                                        item.active
                                            ? 'bg-white text-[#18231D] font-semibold shadow-sm'
                                            : 'text-[#B7C4BC] hover:bg-white/5 hover:text-white'
                                    }`}
                                >
                                    <span
                                        className={`flex shrink-0 items-center justify-center rounded-full ${
                                            item.active
                                                ? 'h-8 w-8 bg-[#F1D65C] text-[#18231D]'
                                                : 'h-7 w-7 text-[#9CA3AF]'
                                        }`}
                                    >
                                        <Icon className="h-4 w-4" />
                                    </span>
                                    {!collapsed && <span>{item.label}</span>}
                                </Link>
                            );
                        })}
                    </nav>
                </div>

                {/* Fixed Bottom Logout */}
                <div className="pt-4">
                    <button
                        type="button"
                        onClick={() => {
                            localStorage.removeItem('aces_access_token');
                            navigate('/login', { replace: true });
                        }}
                        title={collapsed ? 'Logout' : undefined}
                        className={`flex w-full items-center rounded-full bg-[#176444] text-xs font-medium text-white hover:bg-[#135338] transition-colors cursor-pointer ${
                            collapsed ? 'justify-center p-3' : 'gap-2.5 px-4 py-2.5'
                        }`}
                    >
                        <LogOut className="h-4 w-4 shrink-0" />
                        {!collapsed && <span>Logout</span>}
                    </button>
                </div>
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
