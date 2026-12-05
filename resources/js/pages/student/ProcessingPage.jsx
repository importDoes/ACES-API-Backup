import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { RefreshCw, CheckCircle2, Circle, ArrowRight } from 'lucide-react';
import StudentHeader from '../../components/StudentHeader';
import api from '../../services/api';

const SECTIONS = [
    { id: 1, label: '1. RIASEC Vocational Interest' },
    { id: 2, label: '2. Skills & Competencies' },
    { id: 3, label: '3. Academic Background' },
    { id: 4, label: '4. Personal Circumstances' },
    { id: 5, label: '5. Career Values' },
    { id: 6, label: '6. Career Decision Readiness' },
];

export default function ProcessingPage() {
    const [completedIds, setCompletedIds] = useState(() => SECTIONS.map((s) => s.id));
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        let active = true;
        async function checkEvaluationStatus() {
            try {
                setLoading(true);
                setError(null);
                const [meRes, evalsRes] = await Promise.all([
                    api.get('/auth/me'),
                    api.get('/evaluations'),
                ]);
                if (!active) return;
                const me = meRes.data?.data;
                const evalList = Array.isArray(evalsRes.data?.data?.data) ? evalsRes.data.data.data : [];
                if (me) {
                    evalList.find(
                        (ev) =>
                            ev.assessment_session?.learner?.users_id === me.id ||
                            ev.assessment_session?.learner?.lrn === me.lrn
                    );
                }
            } catch (err) {
                if (active) {
                    setError(err.response?.data?.message || null);
                }
            } finally {
                if (active) setLoading(false);
            }
        }
        checkEvaluationStatus();
        return () => { active = false; };
    }, []);

    const toggleSection = (id) => {
        setCompletedIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id]
        );
    };

    const completedCount = completedIds.length;
    const totalCount = SECTIONS.length;
    const percentage = Math.round((completedCount / totalCount) * 100);
    const isComplete = completedCount === totalCount;

    return (
        <div className="min-h-screen bg-[#F3F4EF] flex flex-col">
            <StudentHeader title="ALS Career System Evaluator" showBadge={false} />

            <main className="mx-auto w-full max-w-3xl flex-1 px-6 py-8">
                <h1 className="mb-5 text-xl font-bold tracking-tight text-[#1A1A1A]">
                    Processing..
                </h1>

                <div className="overflow-hidden rounded-2xl border border-[#E2E4DC] bg-white shadow-sm">
                    {/* Dark Green Header */}
                    <div className="relative bg-[#176444] px-7 py-6 text-white">
                        <div className="pr-14">
                            <h2 className="text-2xl font-bold tracking-tight">
                                {isComplete ? 'Ready to view!' : 'Almost ready.'}
                            </h2>
                            <p className="mt-1.5 max-w-md text-xs leading-relaxed text-white/85">
                                Organizing your assessment responses into your personalized career
                                pathway. This only takes a moment.
                            </p>
                        </div>

                        <div className="absolute right-6 top-6 flex h-9 w-9 items-center justify-center rounded-full bg-[#F1D65C] text-[#18231D]">
                            <RefreshCw
                                className={`h-4 w-4 ${!isComplete ? 'animate-spin' : ''}`}
                                style={!isComplete ? { animationDuration: '3s' } : undefined}
                            />
                        </div>
                    </div>

                    {/* Body */}
                    <div className="p-7">
                        {/* Progress */}
                        <div>
                            <div className="mb-2 flex items-center justify-between">
                                <span className="text-xs font-semibold text-[#1A1A1A]">
                                    Processing your answers
                                </span>
                                <span className="text-[11px] font-bold text-[#176444]">
                                    {percentage}%
                                </span>
                            </div>
                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-[#E5E7EB]">
                                <div
                                    className="h-full rounded-full bg-[#176444] transition-all duration-300"
                                    style={{ width: `${percentage}%` }}
                                />
                            </div>
                            <div className="mt-2.5 flex items-center justify-between">
                                <p className="flex items-center gap-2 text-[11px] text-[#4B5563]">
                                    <span className="inline-block h-2 w-2 rounded-full bg-[#176444]" />
                                    <span>Responses saved</span>
                                    <span className="text-[#9CA3AF]">&bull;</span>
                                    <span>Matching career tracks</span>
                                </p>

                                <Link
                                    to="/roadmap"
                                    className="inline-flex items-center gap-1 text-[11px] font-semibold text-[#176444] hover:underline"
                                >
                                    <span>View Roadmap</span>
                                    <ArrowRight className="h-3 w-3" />
                                </Link>
                            </div>
                        </div>

                        {/* Completed Sections */}
                        <div className="mt-7">
                            <div className="mb-3 flex items-center justify-between">
                                <span className="text-[10px] font-semibold uppercase tracking-widest text-[#6B7280]">
                                    COMPLETED SECTIONS
                                </span>
                                <span className="text-[11px] font-semibold text-[#176444]">
                                    {completedCount} of {totalCount} Done
                                </span>
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {SECTIONS.map((section) => {
                                    const done = completedIds.includes(section.id);
                                    return (
                                        <button
                                            key={section.id}
                                            type="button"
                                            onClick={() => toggleSection(section.id)}
                                            aria-pressed={done}
                                            className={`flex items-center gap-3 rounded-xl border px-4 py-3 text-left transition-colors cursor-pointer ${
                                                done
                                                    ? 'border-[#176444]/30 bg-[#FAFBF8] hover:border-[#176444]'
                                                    : 'border-[#E5E7EB] bg-white opacity-70 hover:opacity-100'
                                            }`}
                                        >
                                            {done ? (
                                                <CheckCircle2 className="h-4 w-4 shrink-0 text-[#176444]" />
                                            ) : (
                                                <Circle className="h-4 w-4 shrink-0 text-[#9CA3AF]" />
                                            )}
                                            <span className="text-xs font-medium text-[#1A1A1A]">
                                                {section.label}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    );
}
