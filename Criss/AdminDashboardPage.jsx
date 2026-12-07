import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { IdCard, CheckCircle2, FileText } from 'lucide-react';
import AdminLayout from '../resources/js/components/AdminLayout';

const RECENT_ASSESSMENTS = [
    {
        student: 'Juan Dela Cruz',
        lrn: '109283746512',
        topTrack: 'ICT & Digital Media',
        status: 'Done',
        updated: 'Nov 27',
    },
    {
        student: 'Maria Clara Santos',
        lrn: '109283746519',
        topTrack: 'Entrepreneurship',
        status: 'Done',
        updated: 'Nov 27',
    },
    {
        student: 'Carlo Mendoza',
        lrn: '109283746524',
        topTrack: 'Pending Review',
        status: 'Done',
        updated: 'Nov 26',
    },
    {
        student: 'Bea Bautista',
        lrn: '109283746531',
        topTrack: 'TVL & Skilled Trades',
        status: 'Done',
        updated: 'Nov 26',
    },
    {
        student: 'Mark Villanueva',
        lrn: '109283746548',
        topTrack: 'Module 4 of 6',
        status: 'In Progress',
        updated: 'Nov 25',
    },
];

const MORE_ASSESSMENTS = [
    {
        student: 'Juan Dela Cruz',
        lrn: '109283746552',
        topTrack: 'ICT & Digital Media',
        status: 'Done',
        updated: 'Nov 24',
    },
    {
        student: 'Maria Clara Santos',
        lrn: '109283746559',
        topTrack: 'Entrepreneurship',
        status: 'Done',
        updated: 'Nov 24',
    },
    {
        student: 'Carlo Mendoza',
        lrn: '109283746564',
        topTrack: 'Pending Review',
        status: 'Done',
        updated: 'Nov 23',
    },
    {
        student: 'Bea Bautista',
        lrn: '109283746571',
        topTrack: 'TVL & Skilled Trades',
        status: 'Done',
        updated: 'Nov 22',
    },
    {
        student: 'Mark Villanueva',
        lrn: '109283746588',
        topTrack: 'Module 4 of 6',
        status: 'In Progress',
        updated: 'Nov 21',
    },
];

const CAREER_MATCHES = [
    { label: 'ICT & Digital Media', percent: 38, color: 'bg-[#F1D65C]' },
    { label: 'TVL & Skilled Trades', percent: 29, color: 'bg-[#176444]' },
    { label: 'Agri-Fishery & Food', percent: 19, color: 'bg-[#176444]' },
    { label: 'Entrepreneurship', percent: 14, color: 'bg-[#176444]' },
];

export default function AdminDashboardPage() {
    const [showAll, setShowAll] = useState(false);
    const visibleAssessments = showAll
        ? [...RECENT_ASSESSMENTS, ...MORE_ASSESSMENTS]
        : RECENT_ASSESSMENTS;

    return (
        <AdminLayout>
            {/* Header */}
            <div className="mb-6">
                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                    ADMIN &nbsp;/&nbsp; DASHBOARD
                </p>
                <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                    Admin Dashboard
                </h1>
                <p className="mt-1 text-xs text-[#6B7280]">
                    Overview of student registrations, evaluation completions, and career track distributions.
                </p>
            </div>

            {/* KPI Cards */}
            <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Registered Students</span>
                        <IdCard className="h-4 w-4 text-[#9CA3AF]" />
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">148</span>
                        <span className="text-[11px] font-medium text-[#176444]">+12 this month</span>
                    </div>
                </div>

                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Completed Assessments</span>
                        <CheckCircle2 className="h-4 w-4 text-[#9CA3AF]" />
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">112</span>
                    </div>
                </div>

                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">In Progress</span>
                        <FileText className="h-4 w-4 text-[#9CA3AF]" />
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">21</span>
                        <span className="text-[11px] font-medium text-[#6B7280]">Active learners</span>
                    </div>
                </div>
            </div>

            {/* Main 2-Column Section */}
            <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                {/* Recent Assessment Activity Table */}
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6 lg:col-span-8">
                    <div className="mb-5 flex items-start justify-between gap-4">
                        <div>
                            <h2 className="text-base font-bold text-[#1A1A1A]">
                                Recent Assessment Activity
                            </h2>
                            <p className="mt-0.5 text-xs text-[#6B7280]">
                                Latest learner submissions and recommended tracks
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowAll((prev) => !prev)}
                            className="rounded-full border border-[#D1D5DB] bg-white px-4 py-1.5 text-xs font-semibold text-[#1A1A1A] hover:border-[#176444] hover:text-[#176444] transition-colors cursor-pointer"
                        >
                            {showAll ? 'Show Less' : 'View All'}
                        </button>
                    </div>

                    <div className="max-h-[285px] overflow-x-auto overflow-y-auto pr-1">
                        <table className="w-full text-left border-collapse">
                            <thead className="sticky top-0 z-10 bg-white">
                                <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    <th className="pb-3 pr-4">STUDENT</th>
                                    <th className="pb-3 px-3">LRN</th>
                                    <th className="pb-3 px-3">TOP TRACK</th>
                                    <th className="pb-3 px-3">STATUS</th>
                                    <th className="pb-3 pl-3 text-right">UPDATED</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#F1F3EE] text-xs">
                                {visibleAssessments.map((row) => (
                                    <tr key={row.lrn} className="hover:bg-[#FAFBF8] transition-colors">
                                        <td className="py-3.5 pr-4 font-semibold text-[#1A1A1A]">
                                            {row.student}
                                        </td>
                                        <td className="py-3.5 px-3 font-mono text-[11px] text-[#6B7280]">
                                            {row.lrn}
                                        </td>
                                        <td className="py-3.5 px-3 text-[#374151]">{row.topTrack}</td>
                                        <td className="py-3.5 px-3">
                                            {row.status === 'Done' ? (
                                                <span className="inline-flex items-center rounded-full bg-[#176444] px-3 py-0.5 text-[11px] font-medium text-white">
                                                    Done
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center rounded-full bg-[#F3F4F6] px-3 py-0.5 text-[11px] font-medium text-[#374151] border border-[#E5E7EB]">
                                                    In Progress
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-3.5 pl-3 text-right text-[11px] text-[#6B7280]">
                                            {row.updated}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Top Career Matches Dark Card */}
                <div className="flex flex-col justify-between rounded-2xl bg-[#18231D] p-6 text-white lg:col-span-4">
                    <div>
                        <p className="text-[10px] font-semibold uppercase tracking-widest text-[#F1D65C]">
                            TRACK DISTRIBUTION
                        </p>
                        <h2 className="mt-1.5 text-lg font-bold tracking-tight text-white">
                            Top Career Matches
                        </h2>
                        <p className="mt-1 text-xs text-[#9CA3AF]">
                            Breakdown across 112 completed evaluations.
                        </p>

                        <div className="mt-6 space-y-5">
                            {CAREER_MATCHES.map((item) => (
                                <div key={item.label}>
                                    <div className="mb-1.5 flex items-center justify-between text-xs">
                                        <span className="font-medium text-[#E5E7EB]">{item.label}</span>
                                        <span className="font-semibold text-[#D1D5DB]">{item.percent}%</span>
                                    </div>
                                    <div className="h-2 w-full overflow-hidden rounded-full bg-white/10">
                                        <div
                                            className={`h-full rounded-full ${item.color}`}
                                            style={{ width: `${item.percent}%` }}
                                        />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="mt-8 flex items-center justify-between border-t border-white/10 pt-4">
                        <span className="text-xs text-[#9CA3AF]">15 awaiting review</span>
                        <Link
                            to="/roadmap"
                            className="rounded-full bg-[#F1D65C] px-4 py-2 text-xs font-bold text-[#18231D] hover:bg-[#ebd04f] transition-colors"
                        >
                            Open Queue
                        </Link>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
