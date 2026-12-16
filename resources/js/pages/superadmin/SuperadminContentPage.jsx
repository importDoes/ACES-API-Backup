import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
    Plus,
    Pencil,
    Trash2,
    Search,
    X,
    ChevronLeft,
    ChevronRight,
    ListChecks,
} from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

const TABS = [
    { id: 'route-assessments', label: 'Route Assessments' },
    { id: 'dimensions-riasec', label: 'Dimensions & RIASEC' },
    { id: 'pathways-onet', label: 'Pathways & O*NET' },
    { id: 'roadmaps', label: 'Roadmaps & Steps' },
];

export default function SuperadminContentPage() {
    const [activeTab, setActiveTab] = useState('route-assessments');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [notice, setNotice] = useState(null);

    // Tab 1: Route Assessments
    const [routes, setRoutes] = useState([]);
    const [questions, setQuestions] = useState([]);
    const [routeFilter, setRouteFilter] = useState('');
    const [questionSearch, setQuestionSearch] = useState('');

    // Tab 2: Dimensions & RIASEC
    const [dimensions, setDimensions] = useState([]);
    const [riasecTypes, setRiasecTypes] = useState([]);

    // Tab 3: Pathways & O*NET
    const [pathways, setPathways] = useState([]);
    const [onetList, setOnetList] = useState([]);
    const [onetSearch, setOnetSearch] = useState('');
    const [onetPage, setOnetPage] = useState(1);
    const [onetPagination, setOnetPagination] = useState({ current_page: 1, last_page: 1, total: 0 });

    // Tab 4: Roadmaps
    const [templates, setTemplates] = useState([]);

    // Generic Form Modal: { kind, mode: 'create'|'edit', item }
    const [formModal, setFormModal] = useState(null);
    const [formState, setFormState] = useState({});
    const [formSubmitting, setFormSubmitting] = useState(false);
    const [formError, setFormError] = useState(null);

    // Option & O*NET Detail Modals
    const [optionQuestion, setOptionQuestion] = useState(null);
    const [newOption, setNewOption] = useState({ option_label: '', score_value: 1, order_number: 1 });
    const [onetDetail, setOnetDetail] = useState(null);
    const [newTaskText, setNewTaskText] = useState('');
    const [newJobTitle, setNewJobTitle] = useState('');

    // Roadmap Steps Modal
    const [stepsTemplate, setStepsTemplate] = useState(null);
    const [newStep, setNewStep] = useState({ step_number: 1, title: '', stage: '', description: '' });

    // Delete Confirmation Modal: { title, endpoint, onDeleted }
    const [deleteModal, setDeleteModal] = useState(null);
    const [deleteSubmitting, setDeleteSubmitting] = useState(false);
    const [deleteError, setDeleteError] = useState(null);

    const loadTabData = useCallback(async () => {
        try {
            setLoading(true);
            setError(null);

            if (activeTab === 'route-assessments') {
                const [routesRes, questionsRes] = await Promise.all([
                    api.get('/superadmin/route-content/routes'),
                    api.get('/superadmin/route-content/questions'),
                ]);
                setRoutes(routesRes.data?.data || []);
                setQuestions(questionsRes.data?.data || []);
            } else if (activeTab === 'dimensions-riasec') {
                const [dimRes, riasecRes] = await Promise.all([
                    api.get('/assessment-dimensions'),
                    api.get('/riasec-types'),
                ]);
                setDimensions(dimRes.data?.data?.data || dimRes.data?.data || []);
                setRiasecTypes(riasecRes.data?.data?.data || riasecRes.data?.data || []);
            } else if (activeTab === 'pathways-onet') {
                const [pathRes, onetRes] = await Promise.all([
                    api.get('/career-pathways'),
                    api.get('/superadmin/onet-occupations', {
                        params: {
                            page: onetPage,
                            per_page: 10,
                            search: onetSearch.trim() || undefined,
                        },
                    }),
                ]);
                setPathways(pathRes.data?.data?.data || pathRes.data?.data || []);
                const paged = onetRes.data?.data;
                setOnetList(paged?.data || []);
                setOnetPagination({
                    current_page: paged?.current_page ?? 1,
                    last_page: paged?.last_page ?? 1,
                    total: paged?.total ?? 0,
                });
            } else if (activeTab === 'roadmaps') {
                const [tplRes, routesRes, pathRes] = await Promise.all([
                    api.get('/roadmap-templates'),
                    api.get('/superadmin/route-content/routes'),
                    api.get('/career-pathways'),
                ]);
                setTemplates(tplRes.data?.data?.data || tplRes.data?.data || []);
                setRoutes(routesRes.data?.data || []);
                setPathways(pathRes.data?.data?.data || pathRes.data?.data || []);
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to load content data.');
        } finally {
            setLoading(false);
        }
    }, [activeTab, onetPage, onetSearch]);

    useEffect(() => {
        loadTabData();
    }, [loadTabData]);

    const filteredQuestions = useMemo(() => {
        const q = questionSearch.trim().toLowerCase();
        return questions.filter((item) => {
            const matchesRoute = !routeFilter || String(item.recommendation_route_id) === String(routeFilter);
            const matchesSearch =
                !q ||
                item.question_text?.toLowerCase().includes(q) ||
                item.dimension_code?.toLowerCase().includes(q);
            return matchesRoute && matchesSearch;
        });
    }, [questions, routeFilter, questionSearch]);

    const openCreateModal = (kind, initial = {}) => {
        setFormError(null);
        setFormState(initial);
        setFormModal({ kind, mode: 'create', item: null });
    };

    const openEditModal = (kind, item, initial = {}) => {
        setFormError(null);
        setFormState(initial);
        setFormModal({ kind, mode: 'edit', item });
    };

    const handleFormSubmit = async (e) => {
        e.preventDefault();
        if (!formModal) return;
        setFormError(null);

        try {
            setFormSubmitting(true);
            const { kind, mode, item } = formModal;

            if (kind === 'route') {
                if (mode === 'create') {
                    await api.post('/superadmin/route-content/routes', formState);
                } else {
                    await api.put(`/superadmin/route-content/routes/${item.id}`, formState);
                }
            } else if (kind === 'question') {
                const payload = {
                    ...formState,
                    recommendation_route_id: Number(formState.recommendation_route_id),
                    order_number: Number(formState.order_number || 1),
                };
                if (mode === 'create') {
                    await api.post('/superadmin/route-content/questions', payload);
                } else {
                    await api.put(`/superadmin/route-content/questions/${item.id}`, payload);
                }
            } else if (kind === 'dimension') {
                if (mode === 'create') {
                    await api.post('/assessment-dimensions', formState);
                } else {
                    await api.put(`/assessment-dimensions/${item.id}`, formState);
                }
            } else if (kind === 'pathway') {
                if (mode === 'create') {
                    await api.post('/career-pathways', formState);
                } else {
                    await api.put(`/career-pathways/${item.id}`, formState);
                }
            } else if (kind === 'onet') {
                if (mode === 'create') {
                    await api.post('/superadmin/onet-occupations', formState);
                } else {
                    await api.put(`/superadmin/onet-occupations/${item.id}`, formState);
                }
            } else if (kind === 'template') {
                const payload = {
                    title: formState.title,
                    description: formState.description || null,
                    is_active: Boolean(formState.is_active),
                    recommendation_route_id: formState.recommendation_route_id ? Number(formState.recommendation_route_id) : null,
                    career_pathway_id: formState.career_pathway_id ? Number(formState.career_pathway_id) : null,
                };
                if (mode === 'create') {
                    await api.post('/roadmap-templates', payload);
                } else {
                    await api.put(`/roadmap-templates/${item.id}`, payload);
                }
            }

            setFormModal(null);
            setNotice('Saved successfully.');
            await loadTabData();
        } catch (err) {
            const validationErrors = err.response?.data?.errors;
            const firstErr = validationErrors ? Object.values(validationErrors).flat()[0] : null;
            setFormError(firstErr || err.response?.data?.message || 'Save failed.');
        } finally {
            setFormSubmitting(false);
        }
    };

    const confirmDelete = (label, endpoint) => {
        setDeleteError(null);
        setDeleteModal({ label, endpoint });
    };

    const handleDeleteConfirm = async () => {
        if (!deleteModal) return;
        setDeleteError(null);
        try {
            setDeleteSubmitting(true);
            await api.delete(deleteModal.endpoint);
            setDeleteModal(null);
            setNotice('Deleted successfully.');
            await loadTabData();
        } catch (err) {
            setDeleteError(err.response?.data?.message || 'Cannot delete this item.');
        } finally {
            setDeleteSubmitting(false);
        }
    };

    const handleAddOption = async (e) => {
        e.preventDefault();
        if (!optionQuestion) return;
        try {
            await api.post('/superadmin/route-content/options', {
                route_assessment_question_id: optionQuestion.id,
                option_label: newOption.option_label,
                score_value: Number(newOption.score_value),
                order_number: Number(newOption.order_number || 1),
            });
            setNewOption({ option_label: '', score_value: 1, order_number: 1 });
            await loadTabData();
            const updatedRes = await api.get('/superadmin/route-content/questions');
            const updated = (updatedRes.data?.data || []).find((q) => q.id === optionQuestion.id);
            if (updated) setOptionQuestion(updated);
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to add option.');
        }
    };

    const handleDeleteOption = async (optId) => {
        try {
            await api.delete(`/superadmin/route-content/options/${optId}`);
            await loadTabData();
            const updatedRes = await api.get('/superadmin/route-content/questions');
            const updated = (updatedRes.data?.data || []).find((q) => q.id === optionQuestion.id);
            if (updated) setOptionQuestion(updated);
        } catch (err) {
            setError(err.response?.data?.message || 'Cannot delete option.');
        }
    };

    const openOnetDetail = async (occ) => {
        try {
            const res = await api.get(`/superadmin/onet-occupations/${occ.id}`);
            setOnetDetail(res.data?.data || occ);
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to load occupation details.');
        }
    };

    const handleAddOnetTask = async (e) => {
        e.preventDefault();
        if (!onetDetail || !newTaskText.trim()) return;
        await api.post(`/superadmin/onet-occupations/${onetDetail.id}/tasks`, { task: newTaskText.trim() });
        setNewTaskText('');
        openOnetDetail(onetDetail);
    };

    const handleAddOnetTitle = async (e) => {
        e.preventDefault();
        if (!onetDetail || !newJobTitle.trim()) return;
        await api.post(`/superadmin/onet-occupations/${onetDetail.id}/job-titles`, { job_title: newJobTitle.trim() });
        setNewJobTitle('');
        openOnetDetail(onetDetail);
    };

    const handleAddStep = async (e) => {
        e.preventDefault();
        if (!stepsTemplate) return;
        try {
            await api.post('/roadmap-steps', {
                roadmap_template_id: stepsTemplate.id,
                step_number: Number(newStep.step_number || 1),
                title: newStep.title,
                stage: newStep.stage || null,
                description: newStep.description || null,
            });
            setNewStep({ step_number: (stepsTemplate.steps?.length || 0) + 2, title: '', stage: '', description: '' });
            const res = await api.get(`/roadmap-templates/${stepsTemplate.id}`);
            setStepsTemplate(res.data?.data || stepsTemplate);
            loadTabData();
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to add roadmap step.');
        }
    };

    const handleDeleteStep = async (stepId) => {
        try {
            await api.delete(`/roadmap-steps/${stepId}`);
            const res = await api.get(`/roadmap-templates/${stepsTemplate.id}`);
            setStepsTemplate(res.data?.data || stepsTemplate);
            loadTabData();
        } catch (err) {
            setError(err.response?.data?.message || 'Cannot delete step.');
        }
    };

    return (
        <AdminLayout showFooter>
            {/* Header */}
            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                        SUPERADMIN &nbsp;/&nbsp; CONTENT MANAGEMENT
                    </p>
                    <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                        Assessment &amp; Career Content
                    </h1>
                    <p className="mt-1 text-xs text-[#6B7280]">
                        Manage recommendation routes, assessment questions, RIASEC dimensions, O*NET occupations, and roadmap templates.
                    </p>
                </div>

                {/* Tab Bar */}
                <div className="inline-flex flex-wrap rounded-full border border-[#E2E4DC] bg-white p-1">
                    {TABS.map((tab) => (
                        <button
                            key={tab.id}
                            type="button"
                            onClick={() => setActiveTab(tab.id)}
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

            {/* TAB 1: Route Assessments */}
            {activeTab === 'route-assessments' && (
                <div className="space-y-6">
                    {/* Recommendation Routes */}
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-4 flex items-center justify-between gap-4">
                            <div>
                                <h2 className="text-base font-bold text-[#1A1A1A]">Recommendation Routes</h2>
                                <p className="mt-0.5 text-xs text-[#6B7280]">Career tracks evaluated by the route assessment</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => openCreateModal('route', { code: '', name: '', description: '', is_active: true })}
                                className="inline-flex items-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Add Route
                            </button>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        <th className="pb-3 pr-4">CODE</th>
                                        <th className="pb-3 px-3">NAME</th>
                                        <th className="pb-3 px-3">QUESTIONS</th>
                                        <th className="pb-3 px-3">STATUS</th>
                                        <th className="pb-3 pl-3 text-right">ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#F1F3EE]">
                                    {routes.map((route) => (
                                        <tr key={route.id} className="hover:bg-[#FAFBF8]">
                                            <td className="py-3 pr-4 font-mono text-[11px] text-[#374151]">{route.code}</td>
                                            <td className="py-3 px-3 font-semibold text-[#1A1A1A]">{route.name}</td>
                                            <td className="py-3 px-3 text-[#6B7280]">{route.questions_count ?? 0}</td>
                                            <td className="py-3 px-3">
                                                <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium ${route.is_active ? 'bg-[#176444] text-white' : 'bg-[#F3F4F6] text-[#6B7280]'}`}>
                                                    {route.is_active ? 'Active' : 'Inactive'}
                                                </span>
                                            </td>
                                            <td className="py-3 pl-3 text-right">
                                                <div className="inline-flex gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditModal('route', route, {
                                                            code: route.code,
                                                            name: route.name,
                                                            description: route.description || '',
                                                            is_active: route.is_active,
                                                        })}
                                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                    >
                                                        <Pencil className="h-3 w-3" /> Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => confirmDelete(route.name, `/superadmin/route-content/routes/${route.id}`)}
                                                        className="inline-flex items-center gap-1 rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                                    >
                                                        <Trash2 className="h-3 w-3" /> Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Route Questions */}
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h2 className="text-base font-bold text-[#1A1A1A]">Route Assessment Questions</h2>
                                <p className="mt-0.5 text-xs text-[#6B7280]">Manage questions and scoring options per route</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => openCreateModal('question', {
                                    recommendation_route_id: routes[0]?.id || '',
                                    dimension_code: 'R',
                                    question_text: '',
                                    response_type: 'likert',
                                    order_number: questions.length + 1,
                                    is_required: true,
                                    is_active: true,
                                })}
                                className="inline-flex items-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Add Question
                            </button>
                        </div>

                        <div className="mb-4 flex flex-col gap-3 sm:flex-row">
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9CA3AF]" />
                                <input
                                    type="text"
                                    value={questionSearch}
                                    onChange={(e) => setQuestionSearch(e.target.value)}
                                    placeholder="Search question text or dimension code..."
                                    className="w-full rounded-full border border-[#DCE0D5] py-2 pl-10 pr-4 text-xs focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <select
                                value={routeFilter}
                                onChange={(e) => setRouteFilter(e.target.value)}
                                className="rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-medium text-[#374151] focus:border-[#176444] focus:outline-none"
                            >
                                <option value="">All Routes</option>
                                {routes.map((r) => (
                                    <option key={r.id} value={r.id}>{r.name}</option>
                                ))}
                            </select>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        <th className="pb-3 pr-3">#</th>
                                        <th className="pb-3 px-3">ROUTE</th>
                                        <th className="pb-3 px-3">DIM</th>
                                        <th className="pb-3 px-3">QUESTION</th>
                                        <th className="pb-3 px-3">OPTIONS</th>
                                        <th className="pb-3 pl-3 text-right">ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#F1F3EE]">
                                    {loading ? (
                                        <tr><td colSpan={6} className="py-6 text-center text-[#6B7280]">Loading...</td></tr>
                                    ) : filteredQuestions.length === 0 ? (
                                        <tr><td colSpan={6} className="py-6 text-center text-[#6B7280]">No questions found.</td></tr>
                                    ) : (
                                        filteredQuestions.map((q) => (
                                            <tr key={q.id} className="hover:bg-[#FAFBF8]">
                                                <td className="py-3 pr-3 font-mono text-[11px] text-[#6B7280]">{q.order_number}</td>
                                                <td className="py-3 px-3 text-[#374151]">{q.recommendation_route?.code || '—'}</td>
                                                <td className="py-3 px-3 font-mono font-semibold text-[#176444]">{q.dimension_code}</td>
                                                <td className="py-3 px-3 text-[#1A1A1A]">{q.question_text}</td>
                                                <td className="py-3 px-3">
                                                    <button
                                                        type="button"
                                                        onClick={() => setOptionQuestion(q)}
                                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] bg-[#FAFBF8] px-2.5 py-0.5 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                    >
                                                        <ListChecks className="h-3 w-3" />
                                                        {(q.options || []).length} options
                                                    </button>
                                                </td>
                                                <td className="py-3 pl-3 text-right">
                                                    <div className="inline-flex gap-2">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditModal('question', q, {
                                                                recommendation_route_id: q.recommendation_route_id,
                                                                dimension_code: q.dimension_code,
                                                                question_text: q.question_text,
                                                                response_type: q.response_type,
                                                                order_number: q.order_number,
                                                                is_required: q.is_required,
                                                                is_active: q.is_active,
                                                            })}
                                                            className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                        >
                                                            <Pencil className="h-3 w-3" /> Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => confirmDelete(`Question #${q.id}`, `/superadmin/route-content/questions/${q.id}`)}
                                                            className="inline-flex items-center gap-1 rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                                        >
                                                            <Trash2 className="h-3 w-3" /> Delete
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            )}

            {/* TAB 2: Dimensions & RIASEC */}
            {activeTab === 'dimensions-riasec' && (
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="text-base font-bold text-[#1A1A1A]">Assessment Dimensions</h2>
                            <button
                                type="button"
                                onClick={() => openCreateModal('dimension', { name: '', description: '' })}
                                className="inline-flex items-center gap-1.5 rounded-full bg-[#176444] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer"
                            >
                                <Plus className="h-3.5 w-3.5" /> Add Dimension
                            </button>
                        </div>
                        <div className="divide-y divide-[#F1F3EE] text-xs">
                            {dimensions.map((dim) => (
                                <div key={dim.id} className="flex items-center justify-between gap-4 py-3">
                                    <div>
                                        <p className="font-semibold text-[#1A1A1A]">{dim.name}</p>
                                        <p className="text-[11px] text-[#6B7280]">{dim.description || 'No description'}</p>
                                    </div>
                                    <div className="inline-flex gap-2">
                                        <button
                                            type="button"
                                            onClick={() => openEditModal('dimension', dim, { name: dim.name, description: dim.description || '' })}
                                            className="rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => confirmDelete(dim.name, `/assessment-dimensions/${dim.id}`)}
                                            className="rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <h2 className="mb-4 text-base font-bold text-[#1A1A1A]">RIASEC Types</h2>
                        <div className="divide-y divide-[#F1F3EE] text-xs">
                            {riasecTypes.map((r) => (
                                <div key={r.id} className="py-3">
                                    <div className="flex items-center gap-2">
                                        <span className="rounded-full bg-[#FEF9C3] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#854D0E]">
                                            {r.code}
                                        </span>
                                        <span className="font-semibold text-[#1A1A1A]">{r.name}</span>
                                    </div>
                                    <p className="mt-1 text-[11px] text-[#6B7280]">{r.description || '—'}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {/* TAB 3: Career Pathways & O*NET */}
            {activeTab === 'pathways-onet' && (
                <div className="space-y-6">
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="text-base font-bold text-[#1A1A1A]">Career Pathways</h2>
                            <button
                                type="button"
                                onClick={() => openCreateModal('pathway', { code: '', name: '', description: '', is_active: true })}
                                className="inline-flex items-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer"
                            >
                                <Plus className="h-3.5 w-3.5" /> Add Pathway
                            </button>
                        </div>
                        <div className="divide-y divide-[#F1F3EE] text-xs">
                            {pathways.map((p) => (
                                <div key={p.id} className="flex items-center justify-between gap-4 py-3">
                                    <div>
                                        <span className="mr-2 font-mono text-[11px] text-[#176444]">{p.code}</span>
                                        <span className="font-semibold text-[#1A1A1A]">{p.name}</span>
                                        <p className="text-[11px] text-[#6B7280]">{p.description || '—'}</p>
                                    </div>
                                    <div className="inline-flex gap-2">
                                        <button
                                            type="button"
                                            onClick={() => openEditModal('pathway', p, { code: p.code, name: p.name, description: p.description || '', is_active: p.is_active })}
                                            className="rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => confirmDelete(p.name, `/career-pathways/${p.id}`)}
                                            className="rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h2 className="text-base font-bold text-[#1A1A1A]">O*NET Occupations ({onetPagination.total})</h2>
                                <p className="mt-0.5 text-xs text-[#6B7280]">Occupations used for RIASEC matching and roadmap generation</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => openCreateModal('onet', { onet_soc_code: '', title: '', description: '', is_riasec_eligible: true })}
                                className="inline-flex items-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer"
                            >
                                <Plus className="h-3.5 w-3.5" /> Add O*NET Occupation
                            </button>
                        </div>

                        <div className="relative mb-4">
                            <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9CA3AF]" />
                            <input
                                type="text"
                                value={onetSearch}
                                onChange={(e) => { setOnetSearch(e.target.value); setOnetPage(1); }}
                                placeholder="Search O*NET SOC code or occupation title..."
                                className="w-full rounded-full border border-[#DCE0D5] py-2 pl-10 pr-4 text-xs focus:border-[#176444] focus:outline-none"
                            />
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        <th className="pb-3 pr-3">SOC CODE</th>
                                        <th className="pb-3 px-3">TITLE</th>
                                        <th className="pb-3 px-3">TASKS / TITLES</th>
                                        <th className="pb-3 px-3">ELIGIBLE</th>
                                        <th className="pb-3 pl-3 text-right">ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#F1F3EE]">
                                    {onetList.map((occ) => (
                                        <tr key={occ.id} className="hover:bg-[#FAFBF8]">
                                            <td className="py-3 pr-3 font-mono text-[11px] text-[#374151]">{occ.onet_soc_code}</td>
                                            <td className="py-3 px-3 font-semibold text-[#1A1A1A]">{occ.title}</td>
                                            <td className="py-3 px-3">
                                                <button
                                                    type="button"
                                                    onClick={() => openOnetDetail(occ)}
                                                    className="rounded-full border border-[#DCE0D5] bg-[#FAFBF8] px-2.5 py-0.5 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                >
                                                    {occ.tasks_count ?? 0} tasks · {occ.job_titles_count ?? 0} titles
                                                </button>
                                            </td>
                                            <td className="py-3 px-3">
                                                <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium ${occ.is_riasec_eligible ? 'bg-[#176444] text-white' : 'bg-[#F3F4F6] text-[#6B7280]'}`}>
                                                    {occ.is_riasec_eligible ? 'Yes' : 'No'}
                                                </span>
                                            </td>
                                            <td className="py-3 pl-3 text-right">
                                                <div className="inline-flex gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditModal('onet', occ, {
                                                            onet_soc_code: occ.onet_soc_code,
                                                            title: occ.title,
                                                            description: occ.description || '',
                                                            is_riasec_eligible: occ.is_riasec_eligible,
                                                        })}
                                                        className="rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => confirmDelete(occ.title, `/superadmin/onet-occupations/${occ.id}`)}
                                                        className="rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                                    >
                                                        Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {onetPagination.last_page > 1 && (
                            <div className="mt-4 flex items-center justify-between border-t border-[#E5E7EB] pt-3 text-xs text-[#6B7280]">
                                <span>Page {onetPagination.current_page} of {onetPagination.last_page}</span>
                                <div className="flex gap-2">
                                    <button
                                        type="button"
                                        disabled={onetPage <= 1}
                                        onClick={() => setOnetPage((p) => Math.max(1, p - 1))}
                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 disabled:opacity-40 cursor-pointer"
                                    >
                                        <ChevronLeft className="h-3.5 w-3.5" /> Prev
                                    </button>
                                    <button
                                        type="button"
                                        disabled={onetPage >= onetPagination.last_page}
                                        onClick={() => setOnetPage((p) => Math.min(onetPagination.last_page, p + 1))}
                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] px-3 py-1 disabled:opacity-40 cursor-pointer"
                                    >
                                        Next <ChevronRight className="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            )}

            {/* TAB 4: Roadmaps & Steps */}
            {activeTab === 'roadmaps' && (
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex items-center justify-between">
                        <div>
                            <h2 className="text-base font-bold text-[#1A1A1A]">Roadmap Templates</h2>
                            <p className="mt-0.5 text-xs text-[#6B7280]">Manage templates and their ordered roadmap steps</p>
                        </div>
                        <button
                            type="button"
                            onClick={() => openCreateModal('template', {
                                title: '',
                                description: '',
                                recommendation_route_id: routes[0]?.id || '',
                                career_pathway_id: '',
                                is_active: true,
                            })}
                            className="inline-flex items-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer"
                        >
                            <Plus className="h-3.5 w-3.5" /> Add Template
                        </button>
                    </div>

                    <div className="divide-y divide-[#F1F3EE] text-xs">
                        {templates.map((tpl) => (
                            <div key={tpl.id} className="flex flex-wrap items-center justify-between gap-4 py-3.5">
                                <div>
                                    <p className="font-semibold text-[#1A1A1A]">{tpl.title}</p>
                                    <p className="text-[11px] text-[#6B7280]">{tpl.description || 'No description'}</p>
                                </div>
                                <div className="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setStepsTemplate(tpl);
                                            setNewStep({ step_number: (tpl.steps?.length || 0) + 1, title: '', stage: '', description: '' });
                                        }}
                                        className="rounded-full border border-[#DCE0D5] bg-[#FAFBF8] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                    >
                                        {(tpl.steps || []).length} Steps
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => openEditModal('template', tpl, {
                                            title: tpl.title,
                                            description: tpl.description || '',
                                            recommendation_route_id: tpl.recommendation_route_id || '',
                                            career_pathway_id: tpl.career_pathway_id || '',
                                            is_active: tpl.is_active,
                                        })}
                                        className="rounded-full border border-[#DCE0D5] px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => confirmDelete(tpl.title, `/roadmap-templates/${tpl.id}`)}
                                        className="rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {/* Generic Create/Edit Modal */}
            {formModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" onClick={() => setFormModal(null)}>
                    <div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl" onClick={(e) => e.stopPropagation()}>
                        <div className="flex items-start justify-between">
                            <h3 className="text-lg font-bold text-[#1A1A1A]">
                                {formModal.mode === 'create' ? 'Create' : 'Edit'} {formModal.kind.toUpperCase()}
                            </h3>
                            <button type="button" onClick={() => setFormModal(null)} className="cursor-pointer text-[#6B7280]">
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <hr className="my-3 border-[#E5E7EB]" />

                        {formError && (
                            <div className="mb-3 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                {formError}
                            </div>
                        )}

                        <form onSubmit={handleFormSubmit} className="space-y-3 text-xs">
                            {(formModal.kind === 'route' || formModal.kind === 'pathway') && (
                                <>
                                    <input required placeholder="Code" value={formState.code || ''} onChange={(e) => setFormState({ ...formState, code: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <input required placeholder="Name" value={formState.name || ''} onChange={(e) => setFormState({ ...formState, name: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <textarea rows={3} placeholder="Description" value={formState.description || ''} onChange={(e) => setFormState({ ...formState, description: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <label className="flex items-center gap-2">
                                        <input type="checkbox" checked={Boolean(formState.is_active)} onChange={(e) => setFormState({ ...formState, is_active: e.target.checked })} className="accent-[#176444]" />
                                        Active
                                    </label>
                                </>
                            )}

                            {formModal.kind === 'question' && (
                                <>
                                    <select required value={formState.recommendation_route_id || ''} onChange={(e) => setFormState({ ...formState, recommendation_route_id: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] bg-white px-3 py-2">
                                        {routes.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                                    </select>
                                    <div className="grid grid-cols-2 gap-2">
                                        <input required placeholder="Dimension (e.g. R)" value={formState.dimension_code || ''} onChange={(e) => setFormState({ ...formState, dimension_code: e.target.value })} className="rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                        <input required type="number" min={1} placeholder="Order" value={formState.order_number || 1} onChange={(e) => setFormState({ ...formState, order_number: e.target.value })} className="rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    </div>
                                    <textarea required rows={3} placeholder="Question text" value={formState.question_text || ''} onChange={(e) => setFormState({ ...formState, question_text: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                </>
                            )}

                            {formModal.kind === 'dimension' && (
                                <>
                                    <input required placeholder="Dimension Name" value={formState.name || ''} onChange={(e) => setFormState({ ...formState, name: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <textarea rows={3} placeholder="Description" value={formState.description || ''} onChange={(e) => setFormState({ ...formState, description: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                </>
                            )}

                            {formModal.kind === 'onet' && (
                                <>
                                    <input required placeholder="O*NET SOC Code (e.g. 15-1252.00)" value={formState.onet_soc_code || ''} onChange={(e) => setFormState({ ...formState, onet_soc_code: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <input required placeholder="Occupation Title" value={formState.title || ''} onChange={(e) => setFormState({ ...formState, title: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <textarea rows={3} placeholder="Description" value={formState.description || ''} onChange={(e) => setFormState({ ...formState, description: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <label className="flex items-center gap-2">
                                        <input type="checkbox" checked={Boolean(formState.is_riasec_eligible)} onChange={(e) => setFormState({ ...formState, is_riasec_eligible: e.target.checked })} className="accent-[#176444]" />
                                        RIASEC Eligible
                                    </label>
                                </>
                            )}

                            {formModal.kind === 'template' && (
                                <>
                                    <input required placeholder="Template Title" value={formState.title || ''} onChange={(e) => setFormState({ ...formState, title: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <select value={formState.recommendation_route_id || ''} onChange={(e) => setFormState({ ...formState, recommendation_route_id: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] bg-white px-3 py-2">
                                        <option value="">-- Optional Recommendation Route --</option>
                                        {routes.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                                    </select>
                                    <textarea rows={3} placeholder="Description" value={formState.description || ''} onChange={(e) => setFormState({ ...formState, description: e.target.value })} className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                    <label className="flex items-center gap-2">
                                        <input type="checkbox" checked={Boolean(formState.is_active)} onChange={(e) => setFormState({ ...formState, is_active: e.target.checked })} className="accent-[#176444]" />
                                        Active
                                    </label>
                                </>
                            )}

                            <div className="flex justify-end gap-2 pt-2">
                                <button type="button" onClick={() => setFormModal(null)} className="rounded-full border border-[#DCE0D5] px-4 py-2 font-semibold cursor-pointer">
                                    Cancel
                                </button>
                                <button type="submit" disabled={formSubmitting} className="rounded-full bg-[#176444] px-5 py-2 font-semibold text-white hover:bg-[#135338] disabled:opacity-60 cursor-pointer">
                                    {formSubmitting ? 'Saving...' : 'Save'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Question Options Modal */}
            {optionQuestion && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" onClick={() => setOptionQuestion(null)}>
                    <div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl" onClick={(e) => e.stopPropagation()}>
                        <div className="flex items-start justify-between">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">QUESTION OPTIONS</p>
                                <h3 className="mt-1 text-sm font-bold text-[#1A1A1A]">{optionQuestion.question_text}</h3>
                            </div>
                            <button type="button" onClick={() => setOptionQuestion(null)} className="cursor-pointer text-[#6B7280]"><X className="h-4 w-4" /></button>
                        </div>
                        <hr className="my-3 border-[#E5E7EB]" />

                        <div className="max-h-56 space-y-2 overflow-y-auto text-xs">
                            {(optionQuestion.options || []).map((opt) => (
                                <div key={opt.id} className="flex items-center justify-between rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] px-3 py-2">
                                    <span><strong>{opt.option_label}</strong> · Score: {opt.score_value}</span>
                                    <button type="button" onClick={() => handleDeleteOption(opt.id)} className="text-red-600 hover:underline cursor-pointer">Remove</button>
                                </div>
                            ))}
                        </div>

                        <form onSubmit={handleAddOption} className="mt-4 flex gap-2 text-xs">
                            <input required placeholder="Option label" value={newOption.option_label} onChange={(e) => setNewOption({ ...newOption, option_label: e.target.value })} className="flex-1 rounded-xl border border-[#DCE0D5] px-3 py-2" />
                            <input required type="number" placeholder="Score" value={newOption.score_value} onChange={(e) => setNewOption({ ...newOption, score_value: e.target.value })} className="w-20 rounded-xl border border-[#DCE0D5] px-3 py-2" />
                            <button type="submit" className="rounded-full bg-[#176444] px-4 py-2 font-semibold text-white cursor-pointer">Add</button>
                        </form>
                    </div>
                </div>
            )}

            {/* O*NET Tasks & Job Titles Modal */}
            {onetDetail && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" onClick={() => setOnetDetail(null)}>
                    <div className="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl" onClick={(e) => e.stopPropagation()}>
                        <div className="flex items-start justify-between">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">{onetDetail.onet_soc_code}</p>
                                <h3 className="mt-1 text-lg font-bold text-[#1A1A1A]">{onetDetail.title}</h3>
                            </div>
                            <button type="button" onClick={() => setOnetDetail(null)} className="cursor-pointer text-[#6B7280]"><X className="h-4 w-4" /></button>
                        </div>
                        <hr className="my-3 border-[#E5E7EB]" />

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 text-xs">
                            <div>
                                <h4 className="mb-2 font-bold text-[#1A1A1A]">Tasks</h4>
                                <div className="max-h-40 space-y-1.5 overflow-y-auto">
                                    {(onetDetail.tasks || []).map((t) => (
                                        <div key={t.id} className="flex items-start justify-between gap-2 rounded-lg bg-[#FAFBF8] p-2">
                                            <span>{t.task}</span>
                                            <button type="button" onClick={async () => { await api.delete(`/superadmin/onet-tasks/${t.id}`); openOnetDetail(onetDetail); }} className="text-red-600 cursor-pointer">×</button>
                                        </div>
                                    ))}
                                </div>
                                <form onSubmit={handleAddOnetTask} className="mt-2 flex gap-2">
                                    <input placeholder="Add task..." value={newTaskText} onChange={(e) => setNewTaskText(e.target.value)} className="flex-1 rounded-xl border border-[#DCE0D5] px-3 py-1.5" />
                                    <button type="submit" className="rounded-full bg-[#176444] px-3 py-1.5 font-semibold text-white cursor-pointer">Add</button>
                                </form>
                            </div>

                            <div>
                                <h4 className="mb-2 font-bold text-[#1A1A1A]">Job Titles</h4>
                                <div className="max-h-40 space-y-1.5 overflow-y-auto">
                                    {(onetDetail.job_titles || []).map((jt) => (
                                        <div key={jt.id} className="flex items-center justify-between gap-2 rounded-lg bg-[#FAFBF8] p-2">
                                            <span>{jt.job_title}</span>
                                            <button type="button" onClick={async () => { await api.delete(`/superadmin/onet-job-titles/${jt.id}`); openOnetDetail(onetDetail); }} className="text-red-600 cursor-pointer">×</button>
                                        </div>
                                    ))}
                                </div>
                                <form onSubmit={handleAddOnetTitle} className="mt-2 flex gap-2">
                                    <input placeholder="Add job title..." value={newJobTitle} onChange={(e) => setNewJobTitle(e.target.value)} className="flex-1 rounded-xl border border-[#DCE0D5] px-3 py-1.5" />
                                    <button type="submit" className="rounded-full bg-[#176444] px-3 py-1.5 font-semibold text-white cursor-pointer">Add</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Roadmap Steps Modal */}
            {stepsTemplate && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" onClick={() => setStepsTemplate(null)}>
                    <div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl" onClick={(e) => e.stopPropagation()}>
                        <div className="flex items-start justify-between">
                            <h3 className="text-base font-bold text-[#1A1A1A]">Steps: {stepsTemplate.title}</h3>
                            <button type="button" onClick={() => setStepsTemplate(null)} className="cursor-pointer text-[#6B7280]"><X className="h-4 w-4" /></button>
                        </div>
                        <hr className="my-3 border-[#E5E7EB]" />

                        <div className="max-h-52 space-y-2 overflow-y-auto text-xs">
                            {(stepsTemplate.steps || []).map((s) => (
                                <div key={s.id} className="flex items-center justify-between rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] px-3 py-2">
                                    <span><strong>#{s.step_number}</strong> {s.title}</span>
                                    <button type="button" onClick={() => handleDeleteStep(s.id)} className="text-red-600 hover:underline cursor-pointer">Remove</button>
                                </div>
                            ))}
                        </div>

                        <form onSubmit={handleAddStep} className="mt-4 space-y-2 text-xs">
                            <div className="flex gap-2">
                                <input required type="number" min={1} value={newStep.step_number} onChange={(e) => setNewStep({ ...newStep, step_number: e.target.value })} className="w-20 rounded-xl border border-[#DCE0D5] px-3 py-2" />
                                <input required placeholder="Step title" value={newStep.title} onChange={(e) => setNewStep({ ...newStep, title: e.target.value })} className="flex-1 rounded-xl border border-[#DCE0D5] px-3 py-2" />
                            </div>
                            <button type="submit" className="w-full rounded-full bg-[#176444] py-2 font-semibold text-white cursor-pointer">Add Step</button>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Confirmation Modal */}
            {deleteModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" onClick={() => setDeleteModal(null)}>
                    <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" onClick={(e) => e.stopPropagation()}>
                        <h3 className="text-base font-bold text-[#1A1A1A]">Confirm Deletion</h3>
                        <p className="mt-2 text-xs text-[#6B7280]">
                            Are you sure you want to delete <strong>{deleteModal.label}</strong>? This action cannot be undone.
                        </p>

                        {deleteError && (
                            <div className="mt-3 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                                {deleteError}
                            </div>
                        )}

                        <div className="mt-5 flex justify-end gap-2 text-xs">
                            <button type="button" onClick={() => setDeleteModal(null)} className="rounded-full border border-[#DCE0D5] px-4 py-2 font-semibold cursor-pointer">
                                Cancel
                            </button>
                            <button type="button" disabled={deleteSubmitting} onClick={handleDeleteConfirm} className="rounded-full bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700 disabled:opacity-60 cursor-pointer">
                                {deleteSubmitting ? 'Deleting...' : 'Delete'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
