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
        <div className="min-h-screen bg-[#F3F4EF] flex flex-col">
            <StudentHeader title="ALS Career Evaluator System" showBadge />

            <main className="mx-auto w-full max-w-4xl flex-1 px-6 py-10">
                {/* Main 2-Column Welcome Card */}
                <div className="grid grid-cols-1 gap-6 rounded-2xl border border-[#E2E4DC] bg-white p-6 sm:p-8 shadow-sm lg:grid-cols-12">
                    {/* Left Column */}
                    <div className="flex flex-col justify-between lg:col-span-6">
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="rounded-full bg-[#176444] px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white">
                                    ALS CAREER EVALUATOR SYSTEM
                                </span>
                                <span className="text-[11px] font-medium text-[#6B7280]">
                                    &bull; DepEd Guidance
                                </span>
                            </div>

                            <h1 className="mt-5 text-4xl font-bold tracking-tight text-[#1A1A1A]">
                                Welcome!
                            </h1>

                            {/* Student Info Box */}
                            <div className="mt-5 grid grid-cols-3 gap-3 rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] px-4 py-3">
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        STUDENT NAME
                                    </p>
                                    <p className="mt-0.5 text-xs font-bold text-[#1A1A1A]">
                                        Juan Dela Cruz
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        LRN NUMBER
                                    </p>
                                    <p className="mt-0.5 font-mono text-xs font-semibold text-[#1A1A1A]">
                                        109283746512
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[9px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        STATUS
                                    </p>
                                    <p className="mt-0.5 flex items-center gap-1 text-xs font-medium text-[#4B5563]">
                                        <Clock className="h-3 w-3 text-[#6B7280]" />
                                        <span>{assessmentStatus}</span>
                                    </p>
                                </div>
                            </div>

                            <p className="mt-5 text-xs leading-relaxed text-[#4B5563]">
                                You are about to begin your 6-part career evaluation. Take your
                                time—there are no wrong answers, and your responses save
                                automatically as you move through each section.
                            </p>
                        </div>

                        <div className="mt-8 flex flex-wrap items-center gap-4">
                            <Link
                                to="/assessment"
                                className="rounded-full bg-[#F1D65C] px-6 py-3 text-xs font-bold text-[#18231D] hover:bg-[#ebd04f] transition-colors"
                            >
                                Start Assessment
                            </Link>
                            <span className="text-[11px] text-[#6B7280]">
                                Begins at section 1 RIASEC
                            </span>
                        </div>
                    </div>

                    {/* Right Column: Dark Green Evaluation Areas */}
                    <div className="rounded-2xl bg-[#176444] p-6 text-white lg:col-span-6">
                        <p className="text-[10px] font-semibold uppercase tracking-widest text-[#F1D65C]">
                            6 EVALUATION AREAS
                        </p>
                        <h2 className="mt-1.5 text-lg font-bold tracking-tight text-white">
                            What the assessment covers
                        </h2>
                        <p className="mt-1 text-[11px] leading-relaxed text-white/80">
                            There are no right or wrong answers. Simply choose what feels true to
                            you.
                        </p>

                        <div className="mt-4 space-y-2">
                            {EVALUATION_AREAS.map((area, index) => (
                                <div
                                    key={area}
                                    className="flex items-center gap-3 rounded-xl bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1A1A1A]"
                                >
                                    <span className="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#F1D65C] text-[10px] font-bold text-[#18231D]">
                                        {index + 1}
                                    </span>
                                    <span>{area}</span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Bottom 3 Feature Cards */}
                <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                    {FEATURE_CARDS.map((card) => {
                        const Icon = card.icon;
                        return (
                            <div
                                key={card.title}
                                className="flex items-start gap-3.5 rounded-2xl border border-[#E2E4DC] bg-white p-5 shadow-sm"
                            >
                                <div
                                    className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white ${card.iconBg}`}
                                >
                                    <Icon className="h-4 w-4" />
                                </div>
                                <div>
                                    <h3 className="text-xs font-bold text-[#1A1A1A]">
                                        {card.title}
                                    </h3>
                                    <p className="mt-1 text-[11px] leading-relaxed text-[#6B7280]">
                                        {card.description}
                                    </p>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </main>

            <footer className="border-t border-[#E2E4DC] bg-[#F3F4EF]">
                <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-4 text-[11px] text-[#6B7280]">
                    <span>ACES Portal</span>
                    <div className="flex items-center gap-4">
                        <Link to="/admin" className="hover:text-[#176444] transition-colors">
                            Admin Dashboard
                        </Link>
                        <Link
                            to="/admin/register"
                            className="hover:text-[#176444] transition-colors"
                        >
                            Register Student
                        </Link>
                        <Link to="/roadmap" className="hover:text-[#176444] transition-colors">
                            Roadmap
                        </Link>
                    </div>
                </div>
            </footer>
        </div>
    );
}
