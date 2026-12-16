import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
    Users,
    CheckCircle2,
    Compass,
    Sparkles,
    ShieldCheck,
    UserCog,
    RefreshCw,
} from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

function formatDate(ts) {
    if (!ts) return '—';
    const parsed = new Date(ts);
    if (Number.isNaN(parsed.getTime())) return '—';
    return parsed.toLocaleDateString('en-PH', {
        timeZone: 'Asia/Manila',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

export default function SuperadminDashboardPage() {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [overview, setOverview] = useState(null);
    const [showAllSessions, setShowAllSessions] = useState(false);

    const loadOverview = async () => {
        try {
            setLoading(true);
            setError(null);
            const res = await api.get('/superadmin/overview');
            setOverview(res.data?.data || null);
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to load superadmin overview.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadOverview();
    }, []);

    const users = overview?.users || { total: 0, active: 0, inactive: 0, by_role: [] };
    const assessments = overview?.assessments || {
        route_sessions_total: 0,
        route_sessions_completed: 0,
        route_sessions_in_progress: 0,
        completion_rate: 0,
        recommendations_total: 0,
        learner_roadmaps_total: 0,
        learner_reports_total: 0,
        guidance_reviews_total: 0,
    };
    const ai = overview?.ai || { total: 0, completed: 0, failed: 0, pending: 0, by_provider: [] };
    const topRoutes = overview?.top_routes || [];
    const recentSessions = overview?.recent_sessions || [];
    const visibleSessions = showAllSessions ? recentSessions : recentSessions.slice(0, 5);

    const maxRoleCount = Math.max(1, ...users.by_role.map((r) => r.total || 0));
    const maxRouteCount = Math.max(1, ...topRoutes.map((r) => r.total || 0));

    return (
        <AdminLayout showFooter>
            {/* Header */}
            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                        SUPERADMIN &nbsp;/&nbsp; OVERVIEW
                    </p>
                    <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                        Superadmin Dashboard
                    </h1>
                    <p className="mt-1 text-xs text-[#6B7280]">
                        Platform-wide analytics across user roles, route assessments, recommendations, and AI generation.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <Link
                        to="/superadmin/users"
                        className="inline-flex items-center gap-1.5 rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-semibold text-[#1A1A1A] hover:border-[#176444] hover:text-[#176444] transition-colors"
                    >
                        <UserCog className="h-3.5 w-3.5" />
                        Manage Users
                    </Link>
                    <Link
                        to="/superadmin/rbac"
                        className="inline-flex items-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] transition-colors"
                    >
                        <ShieldCheck className="h-3.5 w-3.5" />
                        Roles &amp; Permissions
                    </Link>
                    <button
                        type="button"
                        onClick={loadOverview}
                        disabled={loading}
                        className="inline-flex items-center gap-1.5 rounded-full border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#374151] hover:border-[#176444] hover:text-[#176444] transition-colors cursor-pointer disabled:opacity-60"
                    >
                        <RefreshCw className={`h-3.5 w-3.5 ${loading ? 'animate-spin' : ''}`} />
                        Refresh
                    </button>
                </div>
            </div>

            {error && (
                <div className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                    {error}
                </div>
            )}

            {/* KPI Cards */}
            <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Total Users</span>
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                            <Users className="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">
                            {loading ? '...' : users.total}
                        </span>
                        <span className="text-[11px] font-medium text-[#176444]">
                            {users.active} active · {users.inactive} inactive
                        </span>
                    </div>
                </div>

                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Route Assessments</span>
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                            <CheckCircle2 className="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">
                            {loading ? '...' : assessments.route_sessions_completed}
                        </span>
                        <span className="text-[11px] font-medium text-[#176444]">
                            {assessments.completion_rate}% of {assessments.route_sessions_total}
                        </span>
                    </div>
                </div>

                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Recommendations &amp; Roadmaps</span>
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#FEF9C3] text-[#CA8A04]">
                            <Compass className="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">
                            {loading ? '...' : assessments.recommendations_total}
                        </span>
                        <span className="text-[11px] font-medium text-[#6B7280]">
                            {assessments.learner_roadmaps_total} roadmaps
                        </span>
                    </div>
                </div>

                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">AI Explanations</span>
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                            <Sparkles className="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">
                            {loading ? '...' : ai.completed}
                        </span>
                        <span className="text-[11px] font-medium text-[#6B7280]">
                            {ai.total} total · {ai.failed} failed
                        </span>
                    </div>
                </div>
            </div>

            {/* Role Distribution & Top Routes */}
            <div className="mb-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex items-center justify-between">
                        <div>
                            <h2 className="text-base font-bold text-[#1A1A1A]">Users by Role</h2>
                            <p className="mt-0.5 text-xs text-[#6B7280]">
                                Distribution across all system roles
                            </p>
                        </div>
                        <Link
                            to="/superadmin/users"
                            className="text-xs font-semibold text-[#176444] hover:underline"
                        >
                            View directory
                        </Link>
                    </div>

                    <div className="space-y-3">
                        {users.by_role.length === 0 ? (
                            <p className="py-4 text-xs text-[#6B7280]">No role data available.</p>
                        ) : (
                            users.by_role.map((role, idx) => {
                                const widthPct = Math.round(((role.total || 0) / maxRoleCount) * 100);
                                return (
                                    <div key={role.slug}>
                                        <div className="mb-1 flex items-center justify-between text-xs">
                                            <span className="font-medium text-[#1A1A1A]">{role.name}</span>
                                            <span className="font-mono text-[11px] text-[#6B7280]">
                                                {role.total}
                                            </span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-[#F1F3EE]">
                                            <div
                                                className={`h-full rounded-full ${
                                                    idx === 0 ? 'bg-[#F1D65C]' : 'bg-[#176444]'
                                                }`}
                                                style={{ width: `${role.total > 0 ? Math.max(6, widthPct) : 0}%` }}
                                            />
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>
                </div>

                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex items-center justify-between">
                        <div>
                            <h2 className="text-base font-bold text-[#1A1A1A]">
                                Top Recommended Routes &amp; AI Stats
                            </h2>
                            <p className="mt-0.5 text-xs text-[#6B7280]">
                                Most recommended career routes and AI provider breakdown
                            </p>
                        </div>
                    </div>

                    <div className="space-y-3">
                        {topRoutes.length === 0 ? (
                            <p className="py-2 text-xs text-[#6B7280]">
                                No route recommendations generated yet.
                            </p>
                        ) : (
                            topRoutes.map((route, idx) => {
                                const widthPct = Math.round(((route.total || 0) / maxRouteCount) * 100);
                                return (
                                    <div key={route.id}>
                                        <div className="mb-1 flex items-center justify-between text-xs">
                                            <span className="font-medium text-[#1A1A1A]">{route.name}</span>
                                            <span className="font-mono text-[11px] text-[#6B7280]">
                                                {route.total}
                                            </span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-[#F1F3EE]">
                                            <div
                                                className={`h-full rounded-full ${
                                                    idx === 0 ? 'bg-[#F1D65C]' : 'bg-[#176444]'
                                                }`}
                                                style={{ width: `${Math.max(6, widthPct)}%` }}
                                            />
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>

                    <hr className="my-4 border-[#E5E7EB]" />

                    <div className="grid grid-cols-3 gap-3 text-center">
                        <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-3">
                            <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                Guidance Reviews
                            </p>
                            <p className="mt-1 text-lg font-bold text-[#1A1A1A]">
                                {loading ? '...' : assessments.guidance_reviews_total}
                            </p>
                        </div>
                        <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-3">
                            <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                Learner Reports
                            </p>
                            <p className="mt-1 text-lg font-bold text-[#1A1A1A]">
                                {loading ? '...' : assessments.learner_reports_total}
                            </p>
                        </div>
                        <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-3">
                            <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                AI Pending
                            </p>
                            <p className="mt-1 text-lg font-bold text-[#1A1A1A]">
                                {loading ? '...' : ai.pending}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {/* Recent Assessment Activity Table */}
            <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                <div className="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-base font-bold text-[#1A1A1A]">
                            Recent Assessment Activity
                        </h2>
                        <p className="mt-0.5 text-xs text-[#6B7280]">
                            Latest route assessment sessions across the platform
                        </p>
                    </div>
                    {recentSessions.length > 5 && (
                        <button
                            type="button"
                            onClick={() => setShowAllSessions((prev) => !prev)}
                            className="rounded-full border border-[#D1D5DB] bg-white px-4 py-1.5 text-xs font-semibold text-[#1A1A1A] hover:border-[#176444] hover:text-[#176444] transition-colors cursor-pointer"
                        >
                            {showAllSessions ? 'Show Less' : 'View All'}
                        </button>
                    )}
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left">
                        <thead>
                            <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                <th className="pb-3 pr-4">LEARNER</th>
                                <th className="pb-3 px-3">LRN</th>
                                <th className="pb-3 px-3">TOP TRACK</th>
                                <th className="pb-3 px-3">STATUS</th>
                                <th className="pb-3 pl-3 text-right">UPDATED</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#F1F3EE] text-xs">
                            {loading ? (
                                <tr>
                                    <td colSpan={5} className="py-6 text-center text-xs text-[#6B7280]">
                                        Loading platform activity...
                                    </td>
                                </tr>
                            ) : visibleSessions.length === 0 ? (
                                <tr>
                                    <td colSpan={5} className="py-6 text-center text-xs text-[#6B7280]">
                                        No assessment sessions recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                visibleSessions.map((session) => {
                                    const studentName =
                                        session.learner?.user?.user_details?.name ||
                                        `Learner #${session.learner_id ?? session.id}`;
                                    const lrn = session.learner?.lrn || '—';
                                    const topTrack =
                                        session.evaluation?.recommendations?.[0]?.recommendation_route?.name ||
                                        'Pending Track';
                                    const isDone = Boolean(session.evaluation);
                                    const updatedAt = formatDate(
                                        session.evaluation?.evaluated_at ||
                                            session.evaluation?.created_at ||
                                            session.updated_at ||
                                            session.created_at
                                    );

                                    return (
                                        <tr key={session.id} className="hover:bg-[#FAFBF8] transition-colors">
                                            <td className="py-3.5 pr-4 font-semibold text-[#1A1A1A]">
                                                {studentName}
                                            </td>
                                            <td className="py-3.5 px-3 font-mono text-[11px] text-[#6B7280]">
                                                {lrn}
                                            </td>
                                            <td className="py-3.5 px-3 text-[#374151]">{topTrack}</td>
                                            <td className="py-3.5 px-3">
                                                {isDone ? (
                                                    <span className="inline-flex items-center rounded-full bg-[#176444] px-3 py-0.5 text-[11px] font-medium text-white">
                                                        Done
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center rounded-full border border-[#E5E7EB] bg-[#F3F4F6] px-3 py-0.5 text-[11px] font-medium text-[#374151]">
                                                        In Progress
                                                    </span>
                                                )}
                                            </td>
                                            <td className="py-3.5 pl-3 text-right text-[11px] text-[#6B7280]">
                                                {updatedAt}
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AdminLayout>
    );
}
