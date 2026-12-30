import React, { useEffect, useState } from 'react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

export default function TeacherDashboardPage() {
    const [sections, setSections] = useState([]);
    const [analytics, setAnalytics] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        async function load() {
            try {
                setLoading(true);
                setError('');
                const [secRes, anaRes] = await Promise.all([
                    api.get('/sections'),
                    api.get('/analytics/summary'),
                ]);
                if (!active) return;
                setSections(Array.isArray(secRes.data?.data) ? secRes.data.data : []);
                setAnalytics(anaRes.data?.data ?? null);
            } catch (err) {
                if (active) {
                    setError(err.response?.data?.message || 'Unable to load advisory dashboard.');
                }
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => {
            active = false;
        };
    }, []);

    return (
        <AdminLayout>
            <div className="space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold text-[#1A1A1A]">Teacher Advisory Dashboard</h1>
                    <p className="text-xs text-[#6B7280]">
                        View your assigned advisory section, students, and assessment summary.
                    </p>
                </div>

                {loading && (
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6 text-xs text-[#6B7280]">
                        Loading advisory data...
                    </div>
                )}

                {error && (
                    <div className="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs text-red-700">
                        {error}
                    </div>
                )}

                {!loading && !error && analytics && (
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                        <div className="rounded-2xl border border-[#E2E4DC] bg-white p-4">
                            <p className="text-[11px] font-semibold text-[#6B7280]">Advisory Students</p>
                            <p className="mt-1 text-2xl font-bold text-[#176444]">{analytics.total_students}</p>
                        </div>
                        <div className="rounded-2xl border border-[#E2E4DC] bg-white p-4">
                            <p className="text-[11px] font-semibold text-[#6B7280]">Completed</p>
                            <p className="mt-1 text-2xl font-bold text-[#1A1A1A]">{analytics.completed_assessments}</p>
                        </div>
                        <div className="rounded-2xl border border-[#E2E4DC] bg-white p-4">
                            <p className="text-[11px] font-semibold text-[#6B7280]">In Progress</p>
                            <p className="mt-1 text-2xl font-bold text-[#1A1A1A]">{analytics.in_progress_assessments}</p>
                        </div>
                        <div className="rounded-2xl border border-[#E2E4DC] bg-white p-4">
                            <p className="text-[11px] font-semibold text-[#6B7280]">Completion Rate</p>
                            <p className="mt-1 text-2xl font-bold text-[#176444]">{analytics.completion_rate}%</p>
                        </div>
                    </div>
                )}

                {!loading && !error && sections.length === 0 && (
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6 text-xs text-[#6B7280]">
                        No advisory section is currently assigned to your account.
                    </div>
                )}

                {!loading && !error && sections.map((section) => (
                    <section key={section.id} className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <h2 className="text-base font-bold text-[#1A1A1A]">
                            {section.name} {section.school_year ? `(${section.school_year})` : ''}
                        </h2>
                        <div className="mt-4 space-y-2">
                            {(section.learners ?? []).length === 0 ? (
                                <p className="text-xs text-[#6B7280]">No students assigned to this section yet.</p>
                            ) : (
                                section.learners.map((learner) => (
                                    <div
                                        key={learner.id}
                                        className="flex items-center justify-between rounded-xl border border-[#E2E4DC] bg-[#F8F9F6] px-4 py-2.5 text-xs"
                                    >
                                        <span className="font-semibold text-[#1A1A1A]">
                                            {learner.user?.user_details?.name || learner.lrn}
                                        </span>
                                        <span className="font-mono text-[#6B7280]">{learner.lrn}</span>
                                    </div>
                                ))
                            )}
                        </div>
                    </section>
                ))}
            </div>
        </AdminLayout>
    );
}
