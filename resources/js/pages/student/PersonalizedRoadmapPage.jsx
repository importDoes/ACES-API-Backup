import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { Laptop, Wrench, Award, Flag } from 'lucide-react';
import StudentHeader from '../../components/StudentHeader';
import api from '../../services/api';

const ROAD_PATH =
    'M43.2646 320.54H188.845C269.325 320.54 269.325 149.52 359.865 149.52H480.585C571.125 149.52 571.125 320.54 661.665 320.54H772.325C852.805 320.54 852.805 179.7 933.285 179.7H979.265';

export default function PersonalizedRoadmapPage() {
    const [roadmapData, setRoadmapData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        let active = true;
        async function loadRoadmap() {
            try {
                setLoading(true);
                setError(null);
                const [meRes, roadmapsRes] = await Promise.all([
                    api.get('/auth/me'),
                    api.get('/learner-roadmaps'),
                ]);
                if (!active) return;
                const me = meRes.data?.data;
                const list = roadmapsRes.data?.data?.data;
                if (Array.isArray(list) && list.length > 0) {
                    const mine = me
                        ? list.find(
                              (rm) =>
                                  rm.evaluation?.assessment_session?.learner?.users_id === me.id ||
                                  rm.evaluation?.assessment_session?.learner?.lrn === me.lrn
                          )
                        : null;
                    setRoadmapData(mine || null);
                }
            } catch (err) {
                if (active) {
                    setError(err.response?.data?.message || null);
                }
            } finally {
                if (active) setLoading(false);
            }
        }
        loadRoadmap();
        return () => { active = false; };
    }, []);
    return (
        <div className="min-h-screen bg-[#F3F4EF] flex flex-col">
            <StudentHeader title="ALS Career System Evaluator" showBadge />

            <main className="mx-auto w-full max-w-6xl flex-1 px-6 py-8">
                {/* Page Header */}
                <div className="mb-6">
                    <p className="text-[11px] font-semibold uppercase tracking-wider text-[#176444]">
                        YOUR NEXT STEPS - Information Communications Technology
                    </p>
                    <h1 className="mt-1 text-3xl font-bold tracking-tight text-[#1A1A1A]">
                        Personalized Roadmap
                    </h1>
                    <p className="mt-1.5 text-xs text-[#6B7280]">
                        From where you are to what comes next — one achievable step at a time.
                    </p>
                </div>

                {/* Roadmap Card */}
                <div className="rounded-2xl border border-[#E2E4DC] bg-[#F8F9F6] p-6 sm:p-10 shadow-sm">
                    <div className="w-full overflow-x-auto">
                        <svg
                            viewBox="0 0 1083 460"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            className="w-full min-w-[760px] h-auto"
                            role="img"
                            aria-label="Personalized Career Roadmap"
                        >
                            {/* Winding Road */}
                            <path
                                d={ROAD_PATH}
                                stroke="#18231D"
                                strokeWidth="69"
                                strokeLinecap="round"
                            />
                            <path
                                d={ROAD_PATH}
                                stroke="white"
                                strokeWidth="2.515"
                                strokeLinecap="round"
                                strokeDasharray="11.5 11.5"
                            />

                            {/* Step 01: Foundation (Above Road) */}
                            <g>
                                <text
                                    x="132.7"
                                    y="36"
                                    textAnchor="middle"
                                    fill="#176444"
                                    fontSize="10"
                                    fontWeight="700"
                                    letterSpacing="0.08em"
                                >
                                    01 • FOUNDATION
                                </text>
                                <text
                                    x="132.7"
                                    y="61"
                                    textAnchor="middle"
                                    fill="#1A1A1A"
                                    fontSize="18"
                                    fontWeight="700"
                                >
                                    Core Digital Skills
                                </text>
                                <text
                                    x="132.7"
                                    y="84"
                                    textAnchor="middle"
                                    fill="#4B5563"
                                    fontSize="12"
                                >
                                    <tspan x="132.7" dy="0">Build familiarity with operating</tspan>
                                    <tspan x="132.7" dy="16">systems, setup, and basic</tspan>
                                    <tspan x="132.7" dy="16">troubleshooting.</tspan>
                                </text>

                                <rect x="132.2" y="215" width="1.5" height="40" fill="#176444" />
                                <circle
                                    cx="132.7"
                                    cy="269"
                                    r="13.5"
                                    fill="#F1D65C"
                                    stroke="#1A1A1A"
                                    strokeWidth="1.2"
                                />
                                <circle
                                    cx="132.7"
                                    cy="177"
                                    r="37.5"
                                    fill="#176444"
                                    stroke="#18231D"
                                    strokeWidth="1.2"
                                />
                                <g transform="translate(120.7, 165)">
                                    <Laptop size={24} color="#FFFFFF" strokeWidth={2} />
                                </g>
                            </g>

                            {/* Step 02: Practice (Below Road) */}
                            <g>
                                <circle
                                    cx="415.7"
                                    cy="209"
                                    r="13.5"
                                    fill="#F1D65C"
                                    stroke="#1A1A1A"
                                    strokeWidth="1.2"
                                />
                                <rect x="415.2" y="223" width="1.5" height="28" fill="#1A1A1A" />
                                <circle
                                    cx="415.7"
                                    cy="289"
                                    r="37.5"
                                    fill="#F1D65C"
                                    stroke="#1A1A1A"
                                    strokeWidth="1.2"
                                />
                                <g transform="translate(403.7, 277)">
                                    <Wrench size={24} color="#1A1A1A" strokeWidth={2} />
                                </g>

                                <text
                                    x="415.7"
                                    y="353"
                                    textAnchor="middle"
                                    fill="#176444"
                                    fontSize="10"
                                    fontWeight="700"
                                    letterSpacing="0.08em"
                                >
                                    02 • PRACTICE
                                </text>
                                <text
                                    x="415.7"
                                    y="379"
                                    textAnchor="middle"
                                    fill="#1A1A1A"
                                    fontSize="18"
                                    fontWeight="700"
                                >
                                    Practical ICT Training
                                </text>
                                <text
                                    x="415.7"
                                    y="402"
                                    textAnchor="middle"
                                    fill="#4B5563"
                                    fontSize="12"
                                >
                                    <tspan x="415.7" dy="0">Develop hands-on skills in hardware</tspan>
                                    <tspan x="415.7" dy="16">servicing, networking, and helpdesk</tspan>
                                    <tspan x="415.7" dy="16">support.</tspan>
                                </text>
                            </g>

                            {/* Step 03: Credential (Above Road) */}
                            <g>
                                <text
                                    x="717"
                                    y="38"
                                    textAnchor="middle"
                                    fill="#176444"
                                    fontSize="10"
                                    fontWeight="700"
                                    letterSpacing="0.08em"
                                >
                                    03 • CREDENTIAL
                                </text>
                                <text
                                    x="717"
                                    y="61"
                                    textAnchor="middle"
                                    fill="#1A1A1A"
                                    fontSize="18"
                                    fontWeight="700"
                                >
                                    Earn Qualification
                                </text>
                                <text
                                    x="717"
                                    y="84"
                                    textAnchor="middle"
                                    fill="#4B5563"
                                    fontSize="12"
                                >
                                    <tspan x="717" dy="0">Complete your practical skills</tspan>
                                    <tspan x="717" dy="16">assessment (TESDA NC II).</tspan>
                                </text>

                                <rect x="716.2" y="215" width="1.5" height="40" fill="#176444" />
                                <circle
                                    cx="717"
                                    cy="269"
                                    r="13.5"
                                    fill="#F1D65C"
                                    stroke="#1A1A1A"
                                    strokeWidth="1.2"
                                />
                                <circle
                                    cx="717"
                                    cy="177"
                                    r="37.5"
                                    fill="#176444"
                                    stroke="#18231D"
                                    strokeWidth="1.2"
                                />
                                <g transform="translate(705, 165)">
                                    <Award size={24} color="#FFFFFF" strokeWidth={2} />
                                </g>
                            </g>

                            {/* Step 04: Next Chapter (Below Road) */}
                            <g>
                                <circle
                                    cx="956"
                                    cy="230"
                                    r="13.5"
                                    fill="#F1D65C"
                                    stroke="#1A1A1A"
                                    strokeWidth="1.2"
                                />
                                <rect x="955.2" y="244" width="1.5" height="28" fill="#1A1A1A" />
                                <circle
                                    cx="956"
                                    cy="310"
                                    r="37.5"
                                    fill="#18231D"
                                    stroke="#1A1A1A"
                                    strokeWidth="1.2"
                                />
                                <g transform="translate(944, 298)">
                                    <Flag size={24} color="#F1D65C" strokeWidth={2} />
                                </g>

                                <text
                                    x="956"
                                    y="368"
                                    textAnchor="middle"
                                    fill="#176444"
                                    fontSize="10"
                                    fontWeight="700"
                                    letterSpacing="0.08em"
                                >
                                    04 • NEXT CHAPTER
                                </text>
                                <text
                                    x="956"
                                    y="392"
                                    textAnchor="middle"
                                    fill="#1A1A1A"
                                    fontSize="18"
                                    fontWeight="700"
                                >
                                    Career Launch
                                </text>
                                <text
                                    x="956"
                                    y="414"
                                    textAnchor="middle"
                                    fill="#4B5563"
                                    fontSize="12"
                                >
                                    <tspan x="956" dy="0">Enter IT support roles or continue</tspan>
                                    <tspan x="956" dy="16">into formal ICT track education.</tspan>
                                </text>
                            </g>
                        </svg>
                    </div>
                </div>

                {/* Bottom Home Button */}
                <div className="mt-6 flex justify-end">
                    <Link
                        to="/student"
                        className="rounded-lg bg-[#176444] px-12 py-2.5 text-xs font-semibold text-white hover:bg-[#135338] transition-colors"
                    >
                        Home
                    </Link>
                </div>
            </main>
        </div>
    );
}
