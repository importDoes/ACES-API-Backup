import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { Clock, FileCheck, Save, Compass } from 'lucide-react';
import StudentHeader from '../../components/StudentHeader';
import api from '../../services/api';

const EVALUATION_AREAS = [
    'Realistic (R)',
    'Investigative (I)',
    'Artistic (A)',
    'Social (S)',
    'Enterprising (E)',
    'Conventional (C)',
];

const FEATURE_CARDS = [
    {
        title: 'No Wrong Answers',
        description:
            'Respond honestly based on what interests you and what feels realistic for your situation.',
        icon: FileCheck,
        iconBg: 'bg-[#176444]',
    },
    {
        title: 'Auto-Saved Progress',
        description:
            'Every choice you select is saved automatically so you can continue smoothly between sections.',
        icon: Save,
        iconBg: 'bg-[#176444]',
    },
    {
        title: 'Results & Roadmap',
        description:
            'Once all 6 sections are complete, you will receive your career match and visual roadmap.',
        icon: Compass,
        iconBg: 'bg-[#18231D]',
    },
];

export default function LandingPage() {
    // const [assessmentStatus, setAssessmentStatus] = useState('{assessmentStatus}');
    const [assessmentStatus, setAssessmentStatus] = useState("Not Started");
    const [firstName, setFirstName] = useState("");
    const [studentName, setStudentName] = useState("...");
    const [studentLrn, setStudentLrn] = useState("...");
    const [studentSection, setStudentSection] = useState("...");
    const [sessionsList, setSessionsList] = useState([]);
    const [historyDateFilter, setHistoryDateFilter] = useState("");

    useEffect(() => {
        let active = true;
        async function loadLandingData() {
            const [sessionsRes, meRes] = await Promise.allSettled([
                api.get('/route-assessment/my-sessions'),
                api.get('/auth/me'),
            ]);
            if (!active) return;

            if (sessionsRes.status === 'fulfilled') {
                const sessions = Array.isArray(sessionsRes.value.data?.data)
                    ? sessionsRes.value.data.data
                    : [];
                setSessionsList(sessions);
                if (sessions.length === 0) {
                    setAssessmentStatus("Not Started");
                } else if (sessions[0]?.evaluation) {
                    setAssessmentStatus('Completed');
                } else {
                    setAssessmentStatus('In Progress');
                }
            }

            if (meRes.status === 'fulfilled') {
                const userData = meRes.value.data?.data;
                const fullName = userData?.user_details?.name || '';
                const extractedFirst = fullName.trim().split(/\s+/)[0] || '';
                setFirstName(extractedFirst);
                setStudentName(fullName || '—');
                setStudentLrn(userData?.lrn || '—');
                const sec = userData?.learner?.section;
                const secLabel = sec ? [sec.grade_level, sec.name].filter(Boolean).join(' - ') : 'Unassigned';
                setStudentSection(secLabel);
            } else {
                setStudentName('—');
                setStudentLrn('—');
                setStudentSection('—');
            }
        }
        loadLandingData();
        return () => { active = false; };
    }, []);

    return (
        <div className="flex min-h-screen flex-col bg-[#F3F4EF]">
            <StudentHeader title="ALS Career Evaluator System" showBadge showLogout />

            <main className="mx-auto w-full max-w-7xl flex-1 px-6 py-5 sm:px-8 lg:px-10 lg:py-5">
                {/* Main 2-Column Welcome Card */}
                <div className="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-12">
                    {/* Left Column */}
                    <section className="flex flex-col rounded-3xl border border-[#E2E4DC] bg-white p-7 sm:p-10 lg:col-span-7">
                        <div className="flex flex-1 flex-col">
                            <h1 className="text-4xl font-bold tracking-tight text-[#1A1A1A] sm:text-[42px]">
                                {firstName ? `Welcome, ${firstName}!` : 'Welcome!'}
                            </h1>

                            {/* Student Info Box */}
                            <div className="mt-5 grid grid-cols-1 gap-3 rounded-[20px] border border-black bg-[#E8E8E8] px-4 py-4 sm:grid-cols-4 sm:gap-4 sm:px-5">
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#4B5563]">
                                        STUDENT NAME
                                    </p>
                                    <p className="mt-0.5 text-sm font-bold text-[#1A1A1A]">
                                        {studentName}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#4B5563]">
                                        LRN NUMBER
                                    </p>
                                    <p className="mt-0.5 font-mono text-xs font-semibold text-[#1A1A1A]">
                                        {studentLrn}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#4B5563]">
                                        GRADE / SECTION
                                    </p>
                                    <p className="mt-0.5 text-xs font-semibold text-[#1A1A1A]">
                                        {studentSection}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#4B5563]">
                                        STATUS
                                    </p>
                                    <p className="mt-0.5 flex items-center gap-1 text-sm font-semibold text-[#176444]">
                                        <Clock className="h-3.5 w-3.5 text-[#176444]" />
                                        <span>{assessmentStatus}</span>
                                    </p>
                                </div>
                            </div>

                            <p className="mt-6 px-1 text-sm leading-relaxed text-[#4B5563] sm:text-base sm:leading-[1.65]">
                                You are about to begin your 6-part career evaluation. Take your
                                time—there are no wrong answers, and your responses save
                                automatically as you move through each section.
                            </p>
                        </div>

                        <div className="mt-5 border-t border-[#E2E4DC] pt-4">
                            <div className="flex flex-wrap items-center gap-4">
                                <Link
                                    to="/assessment"
                                    className="inline-flex h-11 items-center justify-center rounded-full bg-[#F1D65C] px-6 text-xs font-bold text-[#18231D] transition-colors hover:bg-[#ebd04f]"
                                >
                                    Start Assessment
                                </Link>
                                {sessionsList.some((s) => s?.evaluation) ? (
                                    <>
                                        <Link
                                            to={`/assessment?view=results&session=${sessionsList.find((s) => s?.evaluation)?.id}`}
                                            className="inline-flex h-11 items-center justify-center rounded-full border border-[#176444] bg-white px-6 text-xs font-bold text-[#176444] transition-colors hover:bg-[#F3F4EF]"
                                        >
                                            View Results
                                        </Link>
                                        <Link
                                            to="/roadmap"
                                            className="inline-flex h-11 items-center justify-center rounded-full border border-[#176444] bg-white px-6 text-xs font-bold text-[#176444] transition-colors hover:bg-[#F3F4EF]"
                                        >
                                            View My Personalized Roadmap
                                        </Link>
                                    </>
                                ) : (
                                    <>
                                        <button
                                            type="button"
                                            disabled
                                            title="Complete an assessment first to view results."
                                            className="inline-flex h-11 cursor-not-allowed items-center justify-center rounded-full border border-[#D1D5DB] bg-[#F3F4F6] px-6 text-xs font-bold text-[#9CA3AF]"
                                        >
                                            View Results
                                        </button>
                                        <button
                                            type="button"
                                            disabled
                                            title="Complete an assessment and select a career to unlock your roadmap."
                                            className="inline-flex h-11 cursor-not-allowed items-center justify-center rounded-full border border-[#D1D5DB] bg-[#F3F4F6] px-6 text-xs font-bold text-[#9CA3AF]"
                                        >
                                            View My Personalized Roadmap
                                        </button>
                                    </>
                                )}
                            </div>
                            {!sessionsList.some((s) => s?.evaluation) && (
                                <p className="mt-2 text-xs text-[#6B7280]">
                                    Complete an assessment first to unlock View Results and View My Personalized Roadmap.
                                </p>
                            )}
                        </div>
                    </section>

                    {/* Right Column: Dark Green Evaluation Areas */}
                    <section className="rounded-3xl bg-[#176444] p-7 text-white sm:p-8 lg:col-span-5">
                        <h2 className="text-xl font-bold tracking-tight text-white">
                            What the assessment covers
                        </h2>
                        <p className="mt-1 text-xs leading-relaxed text-white/85">
                            There are no right or wrong answers. Simply choose what feels true to
                            you.
                        </p>

                        <div className="mt-5 space-y-2.5">
                            {EVALUATION_AREAS.map((area, index) => (
                                <div
                                    key={area}
                                    className="flex min-h-[50px] items-center gap-3 rounded-2xl bg-white px-3.5 py-2.5 text-xs font-medium text-[#1A1A1A]"
                                >
                                    <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#F1D65C] text-[10px] font-bold text-[#18231D]">
                                        {index + 1}
                                    </span>
                                    <span>{area}</span>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>

                {/* Bottom 3 Feature Cards */}
                <div className="mx-auto mt-6 grid max-w-6xl grid-cols-1 gap-4 md:grid-cols-3">
                    {FEATURE_CARDS.map((card) => {
                        const Icon = card.icon;
                        return (
                            <div
                                key={card.title}
                                className="flex items-start gap-3.5 rounded-3xl border border-[#E2E4DC] bg-white p-5"
                            >
                                <div
                                    className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-white ${card.iconBg}`}
                                >
                                    <Icon className="h-4 w-4" />
                                </div>
                                <div>
                                    <h3 className="text-sm font-bold text-[#1A1A1A]">
                                        {card.title}
                                    </h3>
                                    <p className="mt-1 text-xs leading-relaxed text-[#4B5563]">
                                        {card.description}
                                    </p>
                                </div>
                            </div>
                        );
                    })}
                </div>

                {/* Assessment History */}
                <section className="mx-auto mt-6 max-w-6xl rounded-3xl border border-[#E2E4DC] bg-white p-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-base font-bold text-[#1A1A1A]">
                                Assessment History ({sessionsList.length})
                            </h2>
                            <p className="text-xs text-[#6B7280]">
                                View your previous assessment attempts and saved results. Results may vary between attempts; each attempt is shown separately.
                            </p>
                        </div>
                        <input
                            type="date"
                            value={historyDateFilter}
                            onChange={(e) => setHistoryDateFilter(e.target.value)}
                            aria-label="Filter assessment history by date"
                            className="rounded-lg border border-[#DCE0D5] bg-white px-3 py-1.5 text-xs text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                        />
                    </div>

                    {(() => {
                        const filtered = sessionsList.filter((s) => {
                            if (!historyDateFilter) return true;
                            const dateStr = (s.completed_at || s.started_at || s.created_at || '').slice(0, 10);
                            return dateStr === historyDateFilter;
                        });

                        if (filtered.length === 0) {
                            return (
                                <p className="mt-4 text-xs text-[#6B7280]">
                                    No assessment attempts found.
                                </p>
                            );
                        }

                        return (
                            <div className="mt-4 space-y-2.5">
                                {filtered.map((s, idx) => {
                                    const dateLabel = (s.completed_at || s.started_at || s.created_at || '').slice(0, 10) || '—';
                                    const isCompleted = Boolean(s.evaluation);
                                    const isLatest = sessionsList[0]?.id === s.id;
                                    return (
                                        <div
                                            key={s.id}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E2E4DC] bg-[#F8F9F6] px-4 py-3"
                                        >
                                            <div>
                                                <p className="flex items-center gap-2 text-xs font-bold text-[#1A1A1A]">
                                                    <span>Attempt #{s.id} · {dateLabel}</span>
                                                    {isLatest && (
                                                        <span className="rounded-full bg-[#176444] px-2 py-0.5 text-[10px] font-semibold text-white">
                                                            Latest
                                                        </span>
                                                    )}
                                                </p>
                                                <p className="text-[11px] text-[#4B5563]">
                                                    Status: {s.status}
                                                    {s.evaluation?.riasec_profile ? ` · Profile: ${s.evaluation.riasec_profile}` : ''}
                                                </p>
                                            </div>
                                            {isCompleted && (
                                                <Link
                                                    to={`/assessment?view=results&session=${s.id}`}
                                                    className="inline-flex h-9 items-center justify-center rounded-full bg-[#176444] px-4 text-xs font-semibold text-white hover:bg-[#135338] transition-colors"
                                                >
                                                    View Results
                                                </Link>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        );
                    })()}
                </section>
            </main>

            <footer className="mx-auto mt-5 w-[calc(100%-3rem)] max-w-7xl border-t border-[#7A7D78] bg-[#F3F4EF] sm:w-[calc(100%-4rem)] lg:w-[calc(100%-5rem)]">
                <div className="flex items-center justify-between px-0 py-4 text-[11px] text-[#6B7280]">
                    <span>ACES Portal</span>
                </div>
            </footer>
        </div>
    );
}