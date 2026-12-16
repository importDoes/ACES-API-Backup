import React, { useEffect, useState } from 'react';
import { Database, Cpu, Server, Clock, RefreshCw } from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

function formatDateTime(ts) {
    if (!ts) return 'No activity yet';
    const d = new Date(ts);
    if (Number.isNaN(d.getTime())) return '—';
    return d.toLocaleString('en-PH', {
        timeZone: 'Asia/Manila',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

export default function SuperadminSystemPage() {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [health, setHealth] = useState(null);

    const loadHealth = async () => {
        try {
            setLoading(true);
            setError(null);
            const res = await api.get('/superadmin/system-health');
            setHealth(res.data?.data || null);
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to load system health status.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadHealth();
    }, []);

    const dbOk = health?.database?.status === 'ok';
    const activeProvider = health?.ai?.active_provider || 'openai';

    return (
        <AdminLayout showFooter>
            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                        SUPERADMIN &nbsp;/&nbsp; SYSTEM HEALTH
                    </p>
                    <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                        System Health &amp; Configuration
                    </h1>
                    <p className="mt-1 text-xs text-[#6B7280]">
                        Read-only infrastructure status, AI provider readiness, and recent platform activity.
                    </p>
                </div>

                <button
                    type="button"
                    onClick={loadHealth}
                    disabled={loading}
                    className="inline-flex items-center gap-1.5 rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-semibold text-[#1A1A1A] hover:border-[#176444] hover:text-[#176444] cursor-pointer disabled:opacity-60"
                >
                    <RefreshCw className={`h-3.5 w-3.5 ${loading ? 'animate-spin' : ''}`} />
                    Refresh Status
                </button>
            </div>

            {error && (
                <div className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                    {error}
                </div>
            )}

            <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                {/* Database Card */}
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex items-center justify-between">
                        <div className="flex items-center gap-2.5">
                            <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                                <Database className="h-4 w-4" />
                            </span>
                            <div>
                                <h2 className="text-sm font-bold text-[#1A1A1A]">Database</h2>
                                <p className="text-[11px] text-[#6B7280]">Connectivity &amp; migrations</p>
                            </div>
                        </div>
                        <span
                            className={`inline-flex rounded-full px-3 py-0.5 text-[11px] font-semibold ${
                                dbOk ? 'bg-[#176444] text-white' : 'bg-red-100 text-red-700'
                            }`}
                        >
                            {loading ? 'Checking...' : dbOk ? 'Connected' : 'Error'}
                        </span>
                    </div>

                    <div className="space-y-2 rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4 text-xs">
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">Driver</span>
                            <span className="font-mono font-semibold text-[#1A1A1A]">{health?.database?.connection || '—'}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">Migrations Ran</span>
                            <span className="font-mono font-semibold text-[#1A1A1A]">{health?.database?.migrations_ran ?? '—'}</span>
                        </div>
                    </div>
                </div>

                {/* Runtime & Drivers Card */}
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex items-center gap-2.5">
                        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#FEF9C3] text-[#854D0E]">
                            <Server className="h-4 w-4" />
                        </span>
                        <div>
                            <h2 className="text-sm font-bold text-[#1A1A1A]">Runtime &amp; Drivers</h2>
                            <p className="text-[11px] text-[#6B7280]">Application, cache &amp; queue</p>
                        </div>
                    </div>

                    <div className="space-y-2 rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4 text-xs">
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">Environment</span>
                            <span className="font-mono font-semibold text-[#1A1A1A]">{health?.app?.environment || '—'}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">PHP / Laravel</span>
                            <span className="font-mono font-semibold text-[#1A1A1A]">
                                {health?.app?.php_version || '—'} / {health?.app?.laravel_version || '—'}
                            </span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">Cache / Queue</span>
                            <span className="font-mono font-semibold text-[#1A1A1A]">
                                {health?.cache_driver || '—'} / {health?.queue_connection || '—'}
                            </span>
                        </div>
                    </div>
                </div>

                {/* AI Provider Card */}
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex items-center justify-between">
                        <div className="flex items-center gap-2.5">
                            <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                                <Cpu className="h-4 w-4" />
                            </span>
                            <div>
                                <h2 className="text-sm font-bold text-[#1A1A1A]">AI Provider Readiness</h2>
                                <p className="text-[11px] text-[#6B7280]">
                                    Active provider: <span className="font-mono font-semibold">{activeProvider}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="space-y-3 text-xs">
                        {['openai', 'groq'].map((prov) => {
                            const cfg = health?.ai?.[prov];
                            const configured = Boolean(cfg?.key_configured);
                            return (
                                <div key={prov} className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-3.5">
                                    <div className="flex items-center justify-between">
                                        <span className="font-bold uppercase text-[#1A1A1A]">{prov}</span>
                                        <span
                                            className={`inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold ${
                                                configured
                                                    ? 'bg-[#176444] text-white'
                                                    : 'bg-[#F3F4F6] text-[#6B7280]'
                                            }`}
                                        >
                                            {configured ? 'Configured' : 'Not Configured'}
                                        </span>
                                    </div>
                                    <p className="mt-1 font-mono text-[11px] text-[#6B7280]">
                                        Model: {cfg?.model || '—'} · Timeout: {cfg?.timeout ?? '—'}s
                                    </p>
                                </div>
                            );
                        })}
                    </div>
                </div>

                {/* Recent Activity Card */}
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex items-center gap-2.5">
                        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                            <Clock className="h-4 w-4" />
                        </span>
                        <div>
                            <h2 className="text-sm font-bold text-[#1A1A1A]">Recent Platform Activity</h2>
                            <p className="text-[11px] text-[#6B7280]">Latest recorded timestamps</p>
                        </div>
                    </div>

                    <div className="space-y-2 rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4 text-xs">
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">Latest Assessment Session</span>
                            <span className="font-medium text-[#1A1A1A]">
                                {formatDateTime(health?.recent_activity?.latest_session_at)}
                            </span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">Latest Route Evaluation</span>
                            <span className="font-medium text-[#1A1A1A]">
                                {formatDateTime(health?.recent_activity?.latest_evaluation_at)}
                            </span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-[#6B7280]">Latest AI Generation</span>
                            <span className="font-medium text-[#1A1A1A]">
                                {formatDateTime(health?.recent_activity?.latest_ai_generated_at)}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
