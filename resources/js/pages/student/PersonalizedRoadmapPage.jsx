import React, { useEffect, useMemo, useState } from "react";
import { Link } from "react-router-dom";
import {
    Laptop,
    BookOpen,
    ClipboardCheck,
    GraduationCap,
    Briefcase,
    Flag,
    CheckCircle2,
    Clock3,
    Circle,
    LoaderCircle,
    RefreshCw,
    AlertCircle,
} from "lucide-react";

import StudentHeader from "../../components/StudentHeader";
import api from "../../services/api";

const STEP_ICONS = [
    Laptop,
    BookOpen,
    ClipboardCheck,
    GraduationCap,
    Briefcase,
    Flag,
];

const STATUS_OPTIONS = [
    { value: "pending", label: "Not Started" },
    { value: "in_progress", label: "In Progress" },
    { value: "completed", label: "Completed" },
    { value: "skipped", label: "Skipped" },
];

const STATUS_STYLES = {
    pending: {
        label: "Not Started",
        className: "bg-gray-100 text-gray-600",
        icon: Circle,
    },
    in_progress: {
        label: "In Progress",
        className: "bg-blue-100 text-blue-700",
        icon: Clock3,
    },
    completed: {
        label: "Completed",
        className: "bg-green-100 text-green-700",
        icon: CheckCircle2,
    },
    skipped: {
        label: "Skipped",
        className: "bg-yellow-100 text-yellow-700",
        icon: AlertCircle,
    },
};

function formatDate(date) {
    if (!date) return null;

    return new Date(date).toLocaleDateString("en-PH", {
        year: "numeric",
        month: "long",
        day: "numeric",
    });
}

export default function PersonalizedRoadmapPage() {
    const [roadmapData, setRoadmapData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [busyStepId, setBusyStepId] = useState(null);
    const [stepErrors, setStepErrors] = useState({});

    useEffect(() => {
        let active = true;

        async function loadRoadmap() {
            try {
                setLoading(true);
                setError("");

                // The backend already filters roadmaps by the authenticated learner.
                const response = await api.get("/learner-roadmaps");

                if (!active) return;

                const list = response.data?.data?.data;

                if (!Array.isArray(list) || list.length === 0) {
                    setRoadmapData(null);
                    return;
                }

                // Select the most recently evaluated roadmap.
                const sortedRoadmaps = [...list].sort((a, b) => {
                    const dateA = new Date(
                        a.route_evaluation?.evaluated_at ||
                        a.created_at ||
                        0
                    ).getTime();

                    const dateB = new Date(
                        b.route_evaluation?.evaluated_at ||
                        b.created_at ||
                        0
                    ).getTime();

                    return dateB - dateA;
                });

                setRoadmapData(sortedRoadmaps[0]);
            } catch (err) {
                if (active) {
                    setError(
                        err.response?.data?.message ||
                        "Unable to load your personalized roadmap. Please try again."
                    );
                }
            } finally {
                if (active) setLoading(false);
            }
        }

        loadRoadmap();

        return () => {
            active = false;
        };
    }, []);

    const steps = useMemo(() => {
        return [...(roadmapData?.steps || [])].sort(
            (a, b) => a.step_number - b.step_number
        );
    }, [roadmapData]);

    const completedSteps = steps.filter(
        (step) => step.status === "completed"
    ).length;

    const progress = steps.length
        ? Math.round((completedSteps / steps.length) * 100)
        : 0;

    const isRiasec = Boolean(roadmapData?.route_evaluation?.riasec_profile);
    const selectedOnetCode = roadmapData?.route_evaluation?.selected_onet_soc_code || "";
    const firstStepTitle = steps[0]?.title || "";
    const selectedOccupationTitle = useMemo(() => {
        if (!isRiasec) return "";
        const match = /^Explore\s+(.+?)\s*\([^)]+\)$/i.exec(firstStepTitle);
        return match ? match[1].trim() : selectedOnetCode;
    }, [isRiasec, firstStepTitle, selectedOnetCode]);

    const routeName = isRiasec
        ? "Career Interest Roadmap"
        : roadmapData?.route_evaluation?.recommended_route?.name ||
          roadmapData?.roadmap_template?.recommendation_route?.name ||
          "Career Pathway";

    const roadmapTitle = isRiasec
        ? selectedOccupationTitle
            ? `${selectedOccupationTitle} Roadmap`
            : "Career Interest Roadmap"
        : roadmapData?.roadmap_template?.title || `${routeName} Roadmap`;

    const routeDescription = isRiasec
        ? `Practical career preparation steps for ${selectedOccupationTitle || "your selected occupation"} aligned with your ${roadmapData?.route_evaluation?.riasec_profile} RIASEC profile.`
        : roadmapData?.route_evaluation?.recommended_route?.description ||
          "Follow these recommended steps to work toward your career goals.";

    const aiContent = roadmapData?.route_evaluation?.ai_content;

    const aiExplanation =
        aiContent?.generation_status === "completed" &&
        typeof aiContent?.explanation === "string"
            ? aiContent.explanation
            : "";

    const aiSuggestions =
        aiContent?.generation_status === "completed" &&
        Array.isArray(aiContent?.roadmap_suggestions)
            ? aiContent.roadmap_suggestions.filter((suggestion) => {
                if (typeof suggestion === "string") {
                    return !isRiasec && suggestion.trim().length > 0;
                }
                if (isRiasec && suggestion && typeof suggestion === "object") {
                    if (selectedOnetCode) {
                        return suggestion.onet_soc_code === selectedOnetCode;
                    }
                    return Boolean(suggestion.why_it_matches);
                }
                return false;
            })
            : [];

    const hasAIContent =
        Boolean(aiExplanation) || aiSuggestions.length > 0;

    async function updateStepStatus(stepId, status) {
        try {
            setBusyStepId(stepId);

            setStepErrors((previous) => ({
                ...previous,
                [stepId]: "",
            }));

            const completedAt =
                status === "completed"
                    ? new Date().toISOString().slice(0, 10)
                    : null;

            await api.patch(`/learner-roadmap-steps/${stepId}`, {
                status,
                completed_at: completedAt,
            });

            setRoadmapData((previous) => ({
                ...previous,
                steps: previous.steps.map((step) =>
                    step.id === stepId
                        ? {
                              ...step,
                              status,
                              completed_at: completedAt,
                          }
                        : step
                ),
            }));
        } catch (err) {
            setStepErrors((previous) => ({
                ...previous,
                [stepId]:
                    err.response?.data?.message ||
                    "Unable to update this step. Please try again.",
            }));
        } finally {
            setBusyStepId(null);
        }
    }

    return (
        <div className="min-h-screen bg-[#F3F4EF] flex flex-col">
            <StudentHeader
                title="ALS Career System Evaluator"
                showBadge
            />

            <main className="mx-auto w-full max-w-6xl flex-1 px-6 py-8">
                {/* Page Header */}
                <div className="mb-6">
                    <p className="text-[11px] font-semibold uppercase tracking-wider text-[#176444]">
                        {roadmapData?.route_evaluation?.riasec_profile
                            ? `RIASEC PROFILE: ${roadmapData.route_evaluation.riasec_profile}${
                                  roadmapData.route_evaluation.selected_onet_soc_code
                                      ? ` · SELECTED CAREER: ${roadmapData.route_evaluation.selected_onet_soc_code}`
                                      : ''
                              }`
                            : `YOUR NEXT STEPS — ${routeName}`}
                    </p>

                    <h1 className="mt-1 text-3xl font-bold tracking-tight text-[#1A1A1A]">
                        Personalized Roadmap
                    </h1>

                    <p className="mt-1.5 text-xs text-[#6B7280]">
                        From where you are to what comes next — one achievable
                        step at a time.
                    </p>
                </div>

                {/* Loading */}
                {loading && (
                    <div className="flex min-h-[300px] flex-col items-center justify-center gap-3 rounded-2xl border border-[#E2E4DC] bg-[#F8F9F6]">
                        <LoaderCircle
                            className="animate-spin text-[#176444]"
                            size={32}
                        />
                        <p className="text-sm text-gray-500">
                            Loading your personalized roadmap...
                        </p>
                    </div>
                )}

                {/* Error */}
                {!loading && error && (
                    <div className="rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
                        <AlertCircle
                            className="mx-auto mb-2 text-red-600"
                            size={30}
                        />
                        <p className="text-sm text-red-700">{error}</p>

                        <button
                            type="button"
                            onClick={() => window.location.reload()}
                            className="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#176444] px-5 py-2 text-xs font-semibold text-white hover:bg-[#135338]"
                        >
                            <RefreshCw size={14} />
                            Try Again
                        </button>
                    </div>
                )}

                {/* No Roadmap */}
                {!loading && !error && !roadmapData && (
                    <div className="rounded-2xl border border-[#E2E4DC] bg-[#F8F9F6] px-6 py-16 text-center">
                        <Flag
                            className="mx-auto mb-4 text-[#176444]"
                            size={42}
                        />

                        <h2 className="text-xl font-bold text-[#1A1A1A]">
                            No Roadmap Available Yet
                        </h2>

                        <p className="mx-auto mt-2 max-w-md text-sm text-gray-500">
                            Complete your career assessment first. Once a
                            recommendation is generated, your personalized
                            roadmap will appear here.
                        </p>

                        <Link
                            to="/assessment"
                            className="mt-6 inline-block rounded-lg bg-[#176444] px-6 py-3 text-xs font-semibold text-white hover:bg-[#135338]"
                        >
                            Take Assessment
                        </Link>
                    </div>
                )}

                {/* Roadmap Content */}
                {!loading && !error && roadmapData && (
                    <>
                        {/* Recommendation Summary */}
                        <section className="mb-6 rounded-2xl border border-[#E2E4DC] bg-[#F8F9F6] p-6 shadow-sm sm:p-8">
                            <div className="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                                <div>
                                    <p className="text-[10px] font-bold uppercase tracking-wider text-[#176444]">
                                        YOUR RECOMMENDED PATH
                                    </p>

                                    <h2 className="mt-2 text-2xl font-bold text-[#1A1A1A]">
                                        {routeName}
                                    </h2>

                                    <p className="mt-1 text-sm font-medium text-gray-600">
                                        {roadmapTitle}
                                    </p>

                                    <p className="mt-3 max-w-2xl text-sm leading-relaxed text-gray-500">
                                        {routeDescription}
                                    </p>
                                </div>

                                <div className="shrink-0 rounded-xl bg-[#E8F0E9] px-6 py-4 text-center">
                                    <p className="text-xs font-semibold text-[#176444]">
                                        OVERALL PROGRESS
                                    </p>

                                    <p className="mt-1 text-3xl font-bold text-[#176444]">
                                        {progress}%
                                    </p>

                                    <p className="mt-1 text-[11px] text-gray-600">
                                        {completedSteps} of {steps.length} steps
                                        completed
                                    </p>
                                </div>
                            </div>

                            {/* Progress Bar */}
                            <div className="mt-6 h-2 overflow-hidden rounded-full bg-gray-200">
                                <div
                                    className="h-full rounded-full bg-[#176444] transition-all duration-300"
                                    style={{ width: `${progress}%` }}
                                />
                            </div>
                        </section>


                            {/* AI-Powered Career Guidance */}
                            {hasAIContent && (
                                <section className="mb-6 rounded-2xl border border-[#DCE8DF] bg-[#F8F9F6] p-6 shadow-sm sm:p-8">
                                    <div className="mb-4">
                                        <h2 className="text-xl font-bold text-[#1A1A1A]">
                                            Understanding Your Recommended Path
                                        </h2>

                                        <p className="mt-2 text-xs text-gray-500">
                                            Additional guidance based on your assessment results.
                                        </p>
                                    </div>

                                    {aiExplanation && (
                                        <div className="rounded-xl bg-[#E8F0E9] p-5">
                                            <h3 className="text-sm font-bold text-[#176444]">
                                                Why This Path Was Recommended
                                            </h3>

                                            <p className="mt-2 text-sm leading-relaxed text-gray-700">
                                                {aiExplanation}
                                            </p>
                                        </div>
                                    )}

                                    {aiSuggestions.length > 0 && (
                                        <div className="mt-5">
                                            <h3 className="text-sm font-bold text-[#1A1A1A]">
                                                Personalized Suggestions
                                            </h3>

                                            <ul className="mt-3 space-y-3">
                                                {aiSuggestions.map((suggestion, index) => (
                                                    <li
                                                        key={index}
                                                        className="flex items-start gap-3 rounded-lg border border-[#E2E4DC] bg-white p-3"
                                                    >
                                                        <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#E8F0E9] text-xs font-bold text-[#176444]">
                                                            {index + 1}
                                                        </span>

                                                        <p className="text-sm leading-relaxed text-gray-600">
                                                            {typeof suggestion === "string"
                                                                ? suggestion
                                                                : `${suggestion.onet_soc_code ? `[${suggestion.onet_soc_code}] ` : ""}${suggestion.why_it_matches ?? ""}`}
                                                        </p>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}
                                </section>
                            )}


                        {/* Winding Road Illustration */}
                        <section className="mb-6 overflow-hidden rounded-2xl border border-[#E2E4DC] bg-[#F8F9F6] p-5 shadow-sm sm:p-8">
                            <div className="mb-5">
                                <p className="text-[10px] font-bold uppercase tracking-wider text-[#176444]">
                                    YOUR JOURNEY
                                </p>
                                <h2 className="mt-1 text-lg font-bold text-[#1A1A1A]">
                                    Every step brings you closer to your goal
                                </h2>
                            </div>

                            <div className="w-full overflow-x-auto">
                                <svg
                                    viewBox="0 0 1080 180"
                                    className="h-auto min-w-[650px] w-full"
                                    role="img"
                                    aria-label={`${routeName} roadmap progress with ${steps.length} steps`}
                                >
                                    <path
                                        d="M65 90 C150 90 150 35 240 35 S330 145 420 145 S510 35 600 35 S690 145 780 145 S870 35 960 35 L1015 35"
                                        stroke="#18231D"
                                        strokeWidth="24"
                                        strokeLinecap="round"
                                        fill="none"
                                    />

                                    <path
                                        d="M65 90 C150 90 150 35 240 35 S330 145 420 145 S510 35 600 35 S690 145 780 145 S870 35 960 35 L1015 35"
                                        stroke="white"
                                        strokeWidth="2"
                                        strokeDasharray="8 9"
                                        strokeLinecap="round"
                                        fill="none"
                                    />

                                    {steps.map((step, index) => {
                                        const positions = [
                                            { x: 65, y: 90 },
                                            { x: 240, y: 35 },
                                            { x: 420, y: 145 },
                                            { x: 600, y: 35 },
                                            { x: 780, y: 145 },
                                            { x: 960, y: 35 },
                                        ];

                                        const position =
                                            positions[index] || {
                                                x: 65 + index * 170,
                                                y: 90,
                                            };

                                        const isCompleted =
                                            step.status === "completed";

                                        return (
                                            <g key={step.id}>
                                                <circle
                                                    cx={position.x}
                                                    cy={position.y}
                                                    r="19"
                                                    fill={
                                                        isCompleted
                                                            ? "#176444"
                                                            : "#F1D65C"
                                                    }
                                                    stroke="#18231D"
                                                    strokeWidth="2"
                                                />

                                                <text
                                                    x={position.x}
                                                    y={position.y + 5}
                                                    textAnchor="middle"
                                                    fill={
                                                        isCompleted
                                                            ? "#FFFFFF"
                                                            : "#18231D"
                                                    }
                                                    fontSize="13"
                                                    fontWeight="700"
                                                >
                                                    {String(
                                                        step.step_number
                                                    ).padStart(2, "0")}
                                                </text>
                                            </g>
                                        );
                                    })}
                                </svg>
                            </div>
                        </section>

                        {/* Dynamic Roadmap Steps */}
                        <section>
                            <div className="mb-4">
                                <p className="text-[10px] font-bold uppercase tracking-wider text-[#176444]">
                                    YOUR ACTION PLAN
                                </p>

                                <h2 className="mt-1 text-xl font-bold text-[#1A1A1A]">
                                    Roadmap Milestones
                                </h2>
                            </div>

                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                {steps.map((step, index) => {
                                    const StepIcon =
                                        STEP_ICONS[index % STEP_ICONS.length];

                                    const currentStatus =
                                        STATUS_STYLES[step.status] ||
                                        STATUS_STYLES.pending;

                                    const StatusIcon = currentStatus.icon;

                                    return (
                                        <article
                                            key={step.id}
                                            className="rounded-2xl border border-[#E2E4DC] bg-[#F8F9F6] p-5 shadow-sm transition-shadow hover:shadow-md"
                                        >
                                            <div className="flex items-start gap-4">
                                                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#E8F0E9] text-[#176444]">
                                                    <StepIcon size={23} />
                                                </div>

                                                <div className="min-w-0 flex-1">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="text-[10px] font-bold uppercase tracking-wider text-[#176444]">
                                                            STEP{" "}
                                                            {String(
                                                                step.step_number
                                                            ).padStart(2, "0")}
                                                        </span>

                                                        <span
                                                            className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-semibold ${currentStatus.className}`}
                                                        >
                                                            <StatusIcon
                                                                size={12}
                                                            />
                                                            {currentStatus.label}
                                                        </span>
                                                    </div>

                                                    <h3 className="mt-2 text-base font-bold text-[#1A1A1A]">
                                                        {step.title}
                                                    </h3>

                                                    <p className="mt-2 text-sm leading-relaxed text-gray-500">
                                                        {step.description ||
                                                            "Follow this step as part of your recommended career journey."}
                                                    </p>

                                                    {step.target_date && (
                                                        <p className="mt-3 text-xs text-gray-500">
                                                            Target date:{" "}
                                                            {formatDate(
                                                                step.target_date
                                                            )}
                                                        </p>
                                                    )}

                                                    <div className="mt-4 border-t border-[#E5E7E0] pt-3">
                                                        <label
                                                            htmlFor={`step-status-${step.id}`}
                                                            className="mb-1.5 block text-xs font-semibold text-gray-600"
                                                        >
                                                            Update your progress
                                                        </label>

                                                        <select
                                                            id={`step-status-${step.id}`}
                                                            value={
                                                                step.status ||
                                                                "pending"
                                                            }
                                                            disabled={
                                                                busyStepId ===
                                                                step.id
                                                            }
                                                            onChange={(event) =>
                                                                updateStepStatus(
                                                                    step.id,
                                                                    event.target
                                                                        .value
                                                                )
                                                            }
                                                            className="w-full rounded-lg border border-[#D9DED5] bg-white px-3 py-2 text-xs text-gray-700 outline-none focus:border-[#176444] focus:ring-1 focus:ring-[#176444] disabled:cursor-not-allowed disabled:opacity-60"
                                                        >
                                                            {STATUS_OPTIONS.map(
                                                                (option) => (
                                                                    <option
                                                                        key={
                                                                            option.value
                                                                        }
                                                                        value={
                                                                            option.value
                                                                        }
                                                                    >
                                                                        {
                                                                            option.label
                                                                        }
                                                                    </option>
                                                                )
                                                            )}
                                                        </select>

                                                        {busyStepId ===
                                                            step.id && (
                                                            <p className="mt-2 flex items-center gap-2 text-xs text-[#176444]">
                                                                <LoaderCircle
                                                                    size={13}
                                                                    className="animate-spin"
                                                                />
                                                                Saving progress...
                                                            </p>
                                                        )}

                                                        {stepErrors[step.id] && (
                                                            <p className="mt-2 text-xs text-red-600">
                                                                {
                                                                    stepErrors[
                                                                        step.id
                                                                    ]
                                                                }
                                                            </p>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    );
                                })}
                            </div>
                        </section>
                    </>
                )}

                {/* Bottom Navigation */}
                <div className="mt-8 flex justify-end">
                    <Link
                        to="/student"
                        className="rounded-lg bg-[#176444] px-12 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#135338]"
                    >
                        Return to Student Home
                    </Link>
                </div>
            </main>
        </div>
    );
}
