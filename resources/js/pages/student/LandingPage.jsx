import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { Clock, FileCheck, Save, Compass } from 'lucide-react';
import StudentHeader from '../../components/StudentHeader';
import api from '../../services/api';

const EVALUATION_AREAS = [
    'RIASEC Vocational Interest',
    'Skills & Competencies',
    'Academic Background',
    'Personal Circumstances',
    'Career Values',
    'Career Decision Readiness',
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

    useEffect(() => {
        let active = true;
        async function loadStatus() {
            try {
                const res = await api.get('/route-assessment/my-sessions');
                if (!active) return;
                const sessions = Array.isArray(res.data?.data) ? res.data.data : [];
                if (sessions.length === 0) {
                    setAssessmentStatus("Not Started");
                } else if (sessions[0]?.evaluation) {
                    setAssessmentStatus('Completed');
                } else {
                    setAssessmentStatus('In Progress');
                }
            } catch {
                // Keep default {assessmentStatus} if unauthenticated or offline
            }
        }
        loadStatus();
        return () => { active = false; };
    }, []);

    return (
        <div className="flex min-h-screen flex-col bg-[#F3F4EF]">
            <StudentHeader title="ALS Career Evaluator System" showBadge />

            <main className="mx-auto w-full max-w-7xl flex-1 px-6 py-7 sm:px-8 lg:px-10 lg:py-7">
                {/* Main 2-Column Welcome Card */}
                <div className="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-12">
                    {/* Left Column */}
                    <section className="flex flex-col rounded-3xl border border-[#E2E4DC] bg-white p-7 sm:p-10 lg:col-span-7">
                        <div className="flex flex-1 flex-col">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="rounded-full bg-[#176444] px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white">
                                    ALS CAREER EVALUATOR SYSTEM
                                </span>
                                <span className="text-[11px] font-medium text-[#4B5563]">
                                    &bull; DepEd Guidance
                                </span>
                            </div>

                            <h1 className="mt-5 text-4xl font-bold tracking-tight text-[#1A1A1A] sm:text-[42px]">
                                Welcome!
                            </h1>

                            {/* Student Info Box */}
                            <div className="mt-5 grid grid-cols-1 gap-3 rounded-[20px] border border-black bg-[#E8E8E8] px-4 py-4 sm:grid-cols-3 sm:gap-4 sm:px-5">
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#4B5563]">
                                        STUDENT NAME
                                    </p>
                                    <p className="mt-0.5 text-sm font-bold text-[#1A1A1A]">
                                        Juan Dela Cruz
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#4B5563]">
                                        LRN NUMBER
                                    </p>
                                    <p className="mt-0.5 font-mono text-xs font-semibold text-[#1A1A1A]">
                                        109283746512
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

                        <div className="mt-8 border-t border-[#E2E4DC] pt-4">
                            <div className="flex flex-wrap items-center gap-4">
                                <Link
                                    to="/assessment"
                                    className="rounded-full bg-[#F1D65C] px-6 py-3.5 text-sm font-bold text-[#18231D] transition-colors hover:bg-[#ebd04f]"
                                >
                                    Start Assessment
                                </Link>
                                <span className="text-[11px] text-[#6B7280]">
                                    Begins at section 1 RIASEC
                                </span>
                            </div>
                        </div>
                    </section>

                    {/* Right Column: Dark Green Evaluation Areas */}
                    <section className="rounded-3xl bg-[#176444] p-7 text-white sm:p-8 lg:col-span-5">
                        <p className="inline-block rounded-full bg-[#18231D] px-3 py-1 text-[10px] font-semibold uppercase tracking-widest text-[#F1D65C]">
                            6 EVALUATION AREAS
                        </p>
                        <h2 className="mt-3 text-xl font-bold tracking-tight text-white">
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
            </main>

            <footer className="mx-auto mt-8 w-[calc(100%-3rem)] max-w-7xl border-t border-[#7A7D78] bg-[#F3F4EF] sm:w-[calc(100%-4rem)] lg:w-[calc(100%-5rem)]">
                <div className="flex items-center justify-between px-0 py-4 text-[11px] text-[#6B7280]">
                    <span>ACES Portal</span>
                    <div className="flex items-center gap-4">
                        <Link to="/admin" className="transition-colors hover:text-[#176444]">
                            Admin Dashboard
                        </Link>
                        <Link
                            to="/admin/register"
                            className="transition-colors hover:text-[#176444]"
                        >
                            Register Student
                        </Link>
                        <Link to="/roadmap" className="transition-colors hover:text-[#176444]">
                            Roadmap
                        </Link>
                    </div>
                </div>
            </footer>
        </div>
    );
}