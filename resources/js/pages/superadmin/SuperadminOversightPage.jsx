import React, { useCallback, useEffect, useState } from 'react';
import {
    Search,
    Eye,
    RotateCcw,
    X,
    ChevronLeft,
    ChevronRight,
} from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

const TABS = [
    { id: 'evaluations', label: 'Route Evaluations' },
    { id: 'guidance-reviews', label: 'Guidance Reviews' },
    { id: 'learner-reports', label: 'Learner Reports' },
    { id: 'ai-contents', label: 'AI Content Audit' },
];

function formatDateTime(ts) {
    if (!ts) return '—';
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

export default function SuperadminOversightPage() {
    const [activeTab, setActiveTab] = useState('evaluations');
    const [items, setItems] = useState([]);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('');

    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [notice, setNotice] = useState(null);
    const [retryingId, setRetryingId] = useState(null);
    const [inspectItem, setInspectItem] = useState(null);

    const loadData = useCallback(async () => {
        try {
            setLoading(true);
            setError(null);
            const params = {
                page,
                per_page: 15,
                search: search.trim() || undefined,
                status: statusFilter || undefined,
            };

            const res = await api.get(`/superadmin/oversight/${activeTab}`, { params });
            const paged = res.data?.data;
            setItems(Array.isArray(paged?.data) ? paged.data : []);
            setPagination({
                current_page: paged?.current_page ?? 1,
                last_page: paged?.last_page ?? 1,
                total: paged?.total ?? 0,
            });
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to load oversight records.');
        } finally {
            setLoading(false);
        }
    }, [activeTab, page, search, statusFilter]);

    useEffect(() => {
        loadData();
    }, [loadData]);

    const handleTabChange = (tabId) => {
        setActiveTab(tabId);
        setPage(1);
        setStatusFilter('');
        setSearch('');
        setError(null);
        setNotice(null);
    };

    const handleRetryAi = async (aiContent) => {
        setError(null);
        setNotice(null);
        try {
            setRetryingId(aiContent.id);
            const res = await api.post(`/superadmin/oversight/ai-contents/${aiContent.id}/retry`);
            setNotice(res.data?.message || 'AI content regenerated successfully.');
            loadData();
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to regenerate AI content.');
        } finally {
            setRetryingId(null);
        }
    };

    return (
        <AdminLayout showFooter>
            {/* Header */}
            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                        SUPERADMIN &nbsp;/&nbsp; OVERSIGHT
                    </p>
                    <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                        Evaluations, Guidance &amp; AI Oversight
                    </h1>
                    <p className="mt-1 text-xs text-[#6B7280]">
                        Audit route evaluations, guidance reviews, learner reports, and AI-generated career explanations.
                    </p>
                </div>

                <div className="inline-flex flex-wrap rounded-full border border-[#E2E4DC] bg-white p-1">
                    {TABS.map((tab) => (
                        <button
                            key={tab.id}
                            type="button"
                            onClick={() => handleTabChange(tab.id)}
                            className={`rounded-full px-4 py-1.5 text-xs font-semibold transition-colors cursor-pointer ${
                                activeTab === tab.id
                                    ? 'bg-[#176444] text-white'
                                    : 'text-[#6B7280] hover:text-[#1A1A1A]'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>
            </div>

            {notice && (
                <div className="mb-4 flex items-center justify-between rounded-xl border border-[#BBF7D0] bg-[#ECFDF5] px-4 py-2.5 text-xs font-medium text-[#176444]">
                    <span>{notice}</span>
                    <button type="button" onClick={() => setNotice(null)} className="cursor-pointer">
                        <X className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}

            {error && (
                <div className="mb-4 flex items-center justify-between rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-700">
                    <span>{error}</span>
                    <button type="button" onClick={() => setError(null)} className="cursor-pointer">
                        <X className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}

            {/* Search & Status Filter */}
            <div className="mb-5 flex flex-col gap-3 rounded-2xl border border-[#E2E4DC] bg-white p-4 sm:flex-row sm:items-center">
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9CA3AF]" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            setPage(1);
                        }}
                        placeholder="Search learner name, LRN, RIASEC, O*NET code, or provider..."
                        className="w-full rounded-full border border-[#DCE0D5] py-2 pl-10 pr-4 text-xs focus:border-[#176444] focus:outline-none"
                    />
                </div>

                {activeTab === 'ai-contents' && (
                    <select
                        value={statusFilter}
                        onChange={(e) => {
                            setStatusFilter(e.target.value);
                            setPage(1);
                        }}
                        className="rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-medium text-[#374151] focus:border-[#176444] focus:outline-none"
                    >
                        <option value="">All AI Statuses</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                        <option value="pending">Pending</option>
                    </select>
                )}

                {activeTab === 'evaluations' && (
                    <select
                        value={statusFilter}
                        onChange={(e) => {
                            setStatusFilter(e.target.value);
                            setPage(1);
                        }}
                        className="rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-medium text-[#374151] focus:border-[#176444] focus:outline-none"
                    >
                        <option value="">All Statuses</option>
                        <option value="recommended">Recommended</option>
                        <option value="tie">Tie / Review</option>
                    </select>
                )}
            </div>

            {/* Data Table */}
            <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                <div className="mb-4 flex items-center justify-between">
                    <h2 className="text-base font-bold text-[#1A1A1A]">
                        {TABS.find((t) => t.id === activeTab)?.label} ({pagination.total})
                    </h2>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left text-xs">
                        <thead>
                            {activeTab === 'evaluations' && (
                                <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    <th className="pb-3 pr-4">LEARNER</th>
                                    <th className="pb-3 px-3">RECOMMENDED ROUTE</th>
                                    <th className="pb-3 px-3">RIASEC / O*NET</th>
                                    <th className="pb-3 px-3">STATUS</th>
                                    <th className="pb-3 px-3">EVALUATED</th>
                                    <th className="pb-3 pl-3 text-right">INSPECT</th>
                                </tr>
                            )}
                            {activeTab === 'guidance-reviews' && (
                                <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    <th className="pb-3 pr-4">LEARNER</th>
                                    <th className="pb-3 px-3">GUIDANCE PERSONNEL</th>
                                    <th className="pb-3 px-3">REVIEW STATUS</th>
                                    <th className="pb-3 px-3">REVIEWED AT</th>
                                    <th className="pb-3 pl-3 text-right">INSPECT</th>
                                </tr>
                            )}
                            {activeTab === 'learner-reports' && (
                                <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    <th className="pb-3 pr-4">LEARNER</th>
                                    <th className="pb-3 px-3">GENERATED BY</th>
                                    <th className="pb-3 px-3">FILE PATH</th>
                                    <th className="pb-3 pl-3 text-right">GENERATED AT</th>
                                </tr>
                            )}
                            {activeTab === 'ai-contents' && (
                                <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    <th className="pb-3 pr-4">LEARNER</th>
                                    <th className="pb-3 px-3">PROVIDER / MODEL</th>
                                    <th className="pb-3 px-3">STATUS</th>
                                    <th className="pb-3 px-3">GENERATED AT</th>
                                    <th className="pb-3 pl-3 text-right">ACTIONS</th>
                                </tr>
                            )}
                        </thead>

                        <tbody className="divide-y divide-[#F1F3EE]">
                            {loading ? (
                                <tr>
                                    <td colSpan={6} className="py-6 text-center text-[#6B7280]">
                                        Loading records...
                                    </td>
                                </tr>
                            ) : items.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="py-6 text-center text-[#6B7280]">
                                        No records found.
                                    </td>
                                </tr>
                            ) : (
                                items.map((item) => {
                                    if (activeTab === 'evaluations') {
                                        const learnerName =
                                            item.session?.learner?.user?.user_details?.name ||
                                            `Session #${item.route_assessment_session_id}`;
                                        return (
                                            <tr key={item.id} className="hover:bg-[#FAFBF8]">
                                                <td className="py-3 pr-4 font-semibold text-[#1A1A1A]">{learnerName}</td>
                                                <td className="py-3 px-3 text-[#374151]">
                                                    {item.recommended_route?.name || '—'}
                                                </td>
                                                <td className="py-3 px-3 font-mono text-[11px] text-[#6B7280]">
                                                    {item.riasec_profile || '—'} {item.selected_onet_soc_code ? `· ${item.selected_onet_soc_code}` : ''}
                                                </td>
                                                <td className="py-3 px-3">
                                                    <span className="inline-flex rounded-full bg-[#176444] px-2.5 py-0.5 text-[11px] font-medium text-white">
                                                        {item.evaluation_status || 'evaluated'}
                                                    </span>
                                                </td>
                                                <td className="py-3 px-3 text-[11px] text-[#6B7280]">
                                                    {formatDateTime(item.evaluated_at || item.created_at)}
                                                </td>
                                                <td className="py-3 pl-3 text-right">
                                                    <button
                                                        type="button"
                                                        onClick={() => setInspectItem({ kind: 'evaluation', data: item })}
                                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                    >
                                                        <Eye className="h-3 w-3" /> View
                                                    </button>
                                                </td>
                                            </tr>
                                        );
                                    }

                                    if (activeTab === 'guidance-reviews') {
                                        return (
                                            <tr key={item.id} className="hover:bg-[#FAFBF8]">
                                                <td className="py-3 pr-4 font-semibold text-[#1A1A1A]">
                                                    {item.evaluation?.learner?.user?.user_details?.name || `Eval #${item.evaluation_id}`}
                                                </td>
                                                <td className="py-3 px-3 text-[#374151]">
                                                    {item.guidance_personnel?.user?.user_details?.name || `Personnel #${item.guidance_personnel_id}`}
                                                </td>
                                                <td className="py-3 px-3">
                                                    <span className="inline-flex rounded-full border border-[#DCE0D5] bg-[#FAFBF8] px-2.5 py-0.5 text-[11px] font-medium">
                                                        {item.review_status}
                                                    </span>
                                                </td>
                                                <td className="py-3 px-3 text-[11px] text-[#6B7280]">
                                                    {formatDateTime(item.reviewed_at || item.created_at)}
                                                </td>
                                                <td className="py-3 pl-3 text-right">
                                                    <button
                                                        type="button"
                                                        onClick={() => setInspectItem({ kind: 'review', data: item })}
                                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                    >
                                                        <Eye className="h-3 w-3" /> View
                                                    </button>
                                                </td>
                                            </tr>
                                        );
                                    }

                                    if (activeTab === 'learner-reports') {
                                        return (
                                            <tr key={item.id} className="hover:bg-[#FAFBF8]">
                                                <td className="py-3 pr-4 font-semibold text-[#1A1A1A]">
                                                    {item.evaluation?.learner?.user?.user_details?.name || `Eval #${item.evaluation_id}`}
                                                </td>
                                                <td className="py-3 px-3 text-[#374151]">
                                                    {item.generated_by?.user_details?.name || `User #${item.generated_by}`}
                                                </td>
                                                <td className="py-3 px-3 font-mono text-[11px] text-[#6B7280]">
                                                    {item.file_path}
                                                </td>
                                                <td className="py-3 pl-3 text-right text-[11px] text-[#6B7280]">
                                                    {formatDateTime(item.generated_at || item.created_at)}
                                                </td>
                                            </tr>
                                        );
                                    }

                                    // ai-contents
                                    const learnerName =
                                        item.evaluation?.session?.learner?.user?.user_details?.name ||
                                        `Evaluation #${item.route_evaluation_id}`;
                                    const isFailed = item.generation_status === 'failed';

                                    return (
                                        <tr key={item.id} className="hover:bg-[#FAFBF8]">
                                            <td className="py-3 pr-4 font-semibold text-[#1A1A1A]">{learnerName}</td>
                                            <td className="py-3 px-3 font-mono text-[11px] text-[#374151]">
                                                {item.provider} / {item.model}
                                            </td>
                                            <td className="py-3 px-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium ${
                                                        item.generation_status === 'completed'
                                                            ? 'bg-[#176444] text-white'
                                                            : isFailed
                                                            ? 'bg-red-100 text-red-700'
                                                            : 'bg-[#FEF9C3] text-[#854D0E]'
                                                    }`}
                                                >
                                                    {item.generation_status}
                                                </span>
                                            </td>
                                            <td className="py-3 px-3 text-[11px] text-[#6B7280]">
                                                {formatDateTime(item.generated_at || item.created_at)}
                                            </td>
                                            <td className="py-3 pl-3 text-right">
                                                <div className="inline-flex gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => setInspectItem({ kind: 'ai', data: item })}
                                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                    >
                                                        <Eye className="h-3 w-3" /> Inspect
                                                    </button>
                                                    {isFailed && (
                                                        <button
                                                            type="button"
                                                            disabled={retryingId === item.id}
                                                            onClick={() => handleRetryAi(item)}
                                                            className="inline-flex items-center gap-1 rounded-full bg-[#176444] px-3 py-1 text-[11px] font-medium text-white hover:bg-[#135338] disabled:opacity-50 cursor-pointer"
                                                        >
                                                            <RotateCcw className="h-3 w-3" />
                                                            {retryingId === item.id ? 'Retrying...' : 'Retry'}
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {pagination.last_page > 1 && (
                    <div className="mt-4 flex items-center justify-between border-t border-[#E5E7EB] pt-3 text-xs text-[#6B7280]">
                        <span>Page {pagination.current_page} of {pagination.last_page}</span>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                disabled={page <= 1}
                                onClick={() => setPage((p) => Math.max(1, p - 1))}
                                className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 disabled:opacity-40 cursor-pointer"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" /> Prev
                            </button>
                            <button
                                type="button"
                                disabled={page >= pagination.last_page}
                                onClick={() => setPage((p) => Math.min(pagination.last_page, p + 1))}
                                className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 disabled:opacity-40 cursor-pointer"
                            >
                                Next <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                )}
            </div>

            {/* Inspection Modal */}
            {inspectItem && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" onClick={() => setInspectItem(null)}>
                    <div className="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl" onClick={(e) => e.stopPropagation()}>
                        <div className="flex items-start justify-between">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                                    AUDIT RECORD
                                </p>
                                <h3 className="mt-1 text-lg font-bold text-[#1A1A1A]">
                                    {inspectItem.kind.toUpperCase()} #{inspectItem.data.id}
                                </h3>
                            </div>
                            <button type="button" onClick={() => setInspectItem(null)} className="cursor-pointer text-[#6B7280]">
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <hr className="my-3 border-[#E5E7EB]" />

                        <div className="max-h-96 space-y-3 overflow-y-auto text-xs">
                            {inspectItem.kind === 'evaluation' && (
                                <>
                                    <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4">
                                        <p><strong>Route:</strong> {inspectItem.data.recommended_route?.name || '—'}</p>
                                        <p className="mt-1"><strong>RIASEC Profile:</strong> {inspectItem.data.riasec_profile || '—'}</p>
                                        <p className="mt-1"><strong>Selected O*NET:</strong> {inspectItem.data.selected_onet_soc_code || '—'}</p>
                                    </div>
                                    <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4">
                                        <p className="font-semibold text-[#1A1A1A]">Explanation</p>
                                        <p className="mt-1 whitespace-pre-wrap text-[#374151]">{inspectItem.data.explanation || '—'}</p>
                                    </div>
                                </>
                            )}

                            {inspectItem.kind === 'review' && (
                                <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4 space-y-2">
                                    <p><strong>Status:</strong> {inspectItem.data.review_status}</p>
                                    <p><strong>Comments:</strong> {inspectItem.data.comments || '—'}</p>
                                    <p><strong>Adjustment Reason:</strong> {inspectItem.data.adjustment_reason || '—'}</p>
                                </div>
                            )}

                            {inspectItem.kind === 'ai' && (
                                <>
                                    <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4">
                                        <p><strong>Provider:</strong> {inspectItem.data.provider} ({inspectItem.data.model})</p>
                                        <p className="mt-1"><strong>Status:</strong> {inspectItem.data.generation_status}</p>
                                    </div>
                                    <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] p-4">
                                        <p className="font-semibold text-[#1A1A1A]">AI Explanation</p>
                                        <p className="mt-1 whitespace-pre-wrap text-[#374151]">
                                            {inspectItem.data.explanation || 'No explanation generated.'}
                                        </p>
                                    </div>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
