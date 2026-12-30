import { useCallback, useEffect, useRef, useState } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import { Home } from "lucide-react";
import logo from "../../../assets/logo.png";
import api from "../../../services/api";
import "../../../styles/user/assessment/assessment.css";

function Assessment() {
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const isResultsView = searchParams.get("view") === "results";
  const requestedSessionId = searchParams.get("session");

  const [questions, setQuestions] = useState([]);
  const [answers, setAnswers] = useState({});
  const [currentQuestion, setCurrentQuestion] = useState(0);
  const [pageView, setPageView] = useState(isResultsView ? "questions" : "instructions");
  const [editedQuestion, setEditedQuestion] = useState(0);
  const [isEditingFromReview, setIsEditingFromReview] = useState(false);
  const [confirmSubmit, setConfirmSubmit] = useState(false);

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  const [sessionId, setSessionId] = useState(null);
  const [sessionLoading, setSessionLoading] = useState(false);
  const [selectedCareerModal, setSelectedCareerModal] = useState(null);
  const [sessionError, setSessionError] = useState("");

  const [submitting, setSubmitting] = useState(false);
  const [showSubmitModal, setShowSubmitModal] = useState(false);
  const [submitError, setSubmitError] = useState("");
  const [result, setResult] = useState(null);

  const sessionCreationStarted = useRef(false);
  const mainRef = useRef(null);

  useEffect(() => {
    window.scrollTo({ top: 0, behavior: "auto" });
    mainRef.current?.focus({ preventScroll: true });
  }, [pageView, currentQuestion]);

  // Load questions from both SkillUp and CareerPath.
  const fetchQuestions = useCallback(async () => {
    const token = localStorage.getItem("aces_access_token");
    if (!token) {
      navigate("/login", { replace: true });
      return;
    }

    try {
      setLoading(true);
      setError("");

      const response = await api.get("/route-assessment/questions");
      const routes = response.data?.data ?? [];

      const fetchedQuestions = routes.flatMap((route) =>
        (route.questions ?? []).map((question) => ({
          ...question,
          route_code: route.code,
          route_name: route.name,
        }))
      );

      const riasecOrder = { R: 1, I: 2, A: 3, S: 4, E: 5, C: 6 };
      fetchedQuestions.sort((a, b) => {
        const dimDiff = (riasecOrder[a.dimension_code] ?? 99) - (riasecOrder[b.dimension_code] ?? 99);
        return dimDiff !== 0 ? dimDiff : a.order_number - b.order_number;
      });

      setQuestions(fetchedQuestions);
    } catch (err) {
      console.error("Failed to fetch route assessment questions:", err);

      if (err.response?.status === 401) {
        localStorage.removeItem("aces_access_token");
        navigate("/login", { replace: true });
        return;
      }

      setError(
        err.response?.data?.message ||
          "Unable to load assessment questions. Please try again."
      );
    } finally {
      setLoading(false);
    }
  }, [navigate]);

  // Create a session for the authenticated learner.
  const createAssessmentSession = useCallback(async () => {
    if (sessionCreationStarted.current) return;

    sessionCreationStarted.current = true;

    try {
      setSessionLoading(true);
      setSessionError("");

      const response = await api.post("/route-assessment/sessions");

      const session = response.data?.data;

      if (!session?.id) {
        throw new Error("Assessment session ID was not returned.");
      }

      setSessionId(session.id);

      console.log("Route assessment session created:", session.id);
    } catch (err) {
      console.error("Failed to create assessment session:", err);

      sessionCreationStarted.current = false;

      setSessionError(
        err.response?.data?.message ||
          err.message ||
          "Unable to create your assessment session."
      );
    } finally {
      setSessionLoading(false);
    }
  }, []);

  useEffect(() => {
    if (isResultsView) {
      let active = true;
      (async () => {
        try {
          setLoading(true);
          setError("");
          const sessionsRes = await api.get("/route-assessment/my-sessions");
          const sessions = Array.isArray(sessionsRes.data?.data)
            ? sessionsRes.data.data
            : [];
          const completedSession = requestedSessionId
            ? sessions.find(
                (s) => String(s.id) === String(requestedSessionId) && s.evaluation
              )
            : sessions.find((s) => s.evaluation);
          if (!completedSession) {
            if (active) {
              setError("No completed assessment results found.");
              setLoading(false);
            }
            return;
          }
          const resultRes = await api.get(
            `/route-assessment/sessions/${completedSession.id}/result`
          );
          if (!active) return;
          setSessionId(completedSession.id);
          setResult(resultRes.data?.data ?? completedSession.evaluation);
          setPageView("results");
        } catch (err) {
          if (!active) return;
          if (err.response?.status === 401) {
            localStorage.removeItem("aces_access_token");
            navigate("/login", { replace: true });
            return;
          }
          setError(
            err.response?.data?.message ||
              "Unable to load your assessment results."
          );
        } finally {
          if (active) setLoading(false);
        }
      })();
      return () => {
        active = false;
      };
    }

    fetchQuestions();
  }, [isResultsView, fetchQuestions, navigate]);

  useEffect(() => {
    if (!isResultsView && questions.length > 0 && !sessionId) {
      createAssessmentSession();
    }
  }, [isResultsView, questions.length, sessionId, createAssessmentSession]);

  const question = questions[currentQuestion];

  const selectedAnswer = question
    ? answers[question.id]
    : undefined;

  const progress =
    questions.length > 0
      ? ((currentQuestion + 1) / questions.length) * 100
      : 0;

  const answeredCount = Object.keys(answers).length;

  const handleAnswer = (optionId) => {
    if (!question) return;

    setAnswers((previous) => ({
      ...previous,
      [question.id]: optionId,
    }));
  };

  const handleNext = () => {
    if (!selectedAnswer) return;

    if (isEditingFromReview) {
      setIsEditingFromReview(false);
      setPageView("review");
      return;
    }

    if (currentQuestion < questions.length - 1) {
      setCurrentQuestion((previous) => previous + 1);
    } else {
      setEditedQuestion(currentQuestion);
      setPageView("review");
    }
  };

  const handlePrevious = () => {
    if (currentQuestion > 0) {
      setCurrentQuestion((previous) => previous - 1);
    }
  };

  const handleReview = () => {
    setEditedQuestion(currentQuestion);
    setPageView("review");
  };

  const handleEditAnswer = (index) => {
    setIsEditingFromReview(true);
    setCurrentQuestion(index);
    setPageView("questions");
  };

  // Save responses, evaluate scores, and retrieve the result.
  const handleSubmit = async () => {
    if (
      !sessionId ||
      submitting ||
      answeredCount !== questions.length
    ) {
      return;
    }

    try {
      setSubmitting(true);
      setSubmitError("");

      const responses = questions.map((item) => ({
        question_id: item.id,
        option_id: answers[item.id],
      }));

      // Step 1: Save all learner responses.
      await api.post(
        `/route-assessment/sessions/${sessionId}/responses`,
        { responses }
      );

      // Step 2: Calculate weighted scores and evaluate the routes.
      await api.post(
        `/route-assessment/sessions/${sessionId}/evaluate`
      );

      // Step 3: Retrieve the completed evaluation.
      const resultResponse = await api.get(
        `/route-assessment/sessions/${sessionId}/result`
      );

      setResult(resultResponse.data?.data);
      setPageView("result");

      console.log("Assessment evaluation completed:", resultResponse.data);
    } catch (err) {
      console.error("Assessment submission failed:", err);

      setSubmitError(
        err.response?.data?.message ||
          "Unable to submit your assessment. Please try again."
      );
    } finally {
      setSubmitting(false);
    }
  };

  const dimensionLabels = {
    INTEREST: "INTEREST AND PREFERENCE ALIGNMENT",
    SKILLS: "SKILLS AND ABILITIES",
    EDUCATION: "EDUCATIONAL PREPARATION",
    EXPERIENCE: "RELEVANT EXPERIENCE AND EXPOSURE",
    READINESS: "GOAL AND READINESS",
  };

  const getRouteName = (code) => {
    if (code === "SKILLUP") return "SkillUp Path";
    if (code === "CAREERPATH") return "CareerPath";
    return "Career Pathway";
  };

  const recommendations = result?.recommendations ?? [];
  const dimensionScores = result?.dimension_scores ?? [];

  const recommendedRoute =
    result?.recommended_route ??
    recommendations.find((item) => item.is_primary)?.recommendation_route;

  return (
    <main className="assessment-page">
      <header className="assessment-header" style={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: "12px" }}>
        <div className="assessment-brand">
          <img src={logo} alt="ACES Logo" />
          <h1>ALS Career System Evaluator</h1>
        </div>
        <button
          type="button"
          onClick={() => navigate("/student")}
          className="flex items-center gap-2 rounded-full bg-[#176444] px-4 py-2 text-xs font-medium text-white hover:bg-[#135338] transition-colors cursor-pointer"
        >
          <Home className="h-4 w-4 shrink-0" />
          <span>Home</span>
        </button>
      </header>

      {loading && (
        <section className="assessment-success-card">
          <h2>Loading assessment...</h2>
          <p>Please wait while we retrieve your questions.</p>
        </section>
      )}

      {!loading && error && (
        <section className="assessment-success-card">
          <h2>Unable to load assessment</h2>
          <p>{error}</p>

          <button
            type="button"
            className="next-question-button"
            onClick={fetchQuestions}
          >
            Try again
          </button>
        </section>
      )}

      {!loading && !error && questions.length === 0 && (
        <section className="assessment-success-card">
          <h2>No assessment questions available.</h2>
          <p>Please contact your administrator.</p>
        </section>
      )}

      {!loading && !error && sessionLoading && (
        <section className="assessment-success-card">
          <h2>Preparing your assessment...</h2>
          <p>Please wait while we create your assessment session.</p>
        </section>
      )}

      {!loading && !error && sessionError && (
        <section className="assessment-success-card">
          <h2>Unable to start assessment</h2>
          <p>{sessionError}</p>

          <button
            type="button"
            className="next-question-button"
            onClick={createAssessmentSession}
          >
            Try again
          </button>
        </section>
      )}

      {!loading &&
        !error &&
        !sessionLoading &&
        !sessionError &&
        sessionId &&
        questions.length > 0 &&
        pageView === "instructions" && (
          <section className="assessment-success-card">
            <span className="assessment-eyebrow">BEFORE YOU BEGIN</span>
            <h2>RIASEC Career Interest Assessment</h2>
            <p className="mt-2 text-sm text-[#4B5563]">
              You will answer {questions.length} short statements about different work activities
              using a 5-point scale from <strong>Strongly Dislike</strong> to{" "}
              <strong>Strongly Like</strong>.
            </p>
            <ul className="mt-4 space-y-2 text-left text-xs text-[#374151]">
              <li>• <strong>Purpose:</strong> Helps identify your strongest career interest areas (R, I, A, S, E, C) to guide career exploration.</li>
              <li>• <strong>Choices:</strong> Rate each activity from <strong>Strongly Dislike</strong> to <strong>Strongly Like</strong> (including <strong>Unsure</strong>).</li>
              <li>• <strong>Effort:</strong> {questions.length} short statements (~5–10 minutes); there is no time limit.</li>
              <li>• <strong>Save &amp; Submit:</strong> Your selections are kept as you move between questions and saved when you submit; you can review/edit any answer before final submission.</li>
              <li>• <strong>Non-Exam Nature:</strong> This is not an academic test—there are no right or wrong answers.</li>
            </ul>
            <div className="mt-6 flex justify-end">
              <button
                type="button"
                className="next-question-button"
                onClick={() => setPageView("questions")}
              >
                Begin Assessment
              </button>
            </div>
          </section>
        )}

      {!loading &&
        !error &&
        !sessionLoading &&
        !sessionError &&
        sessionId &&
        question &&
        pageView === "questions" && (
          <>
            <section className="assessment-progress-card">
              <div className="assessment-categories-grid">
                {[
                  { code: "R", label: "R – Realistic" },
                  { code: "I", label: "I – Investigative" },
                  { code: "A", label: "A – Artistic" },
                  { code: "S", label: "S – Social" },
                  { code: "E", label: "E – Enterprising" },
                  { code: "C", label: "C – Conventional" },
                ].map((dimension, idx) => {
                  const dimensionQuestions = questions.filter(
                    (item) => item.dimension_code === dimension.code
                  );
                  const isComplete =
                    dimensionQuestions.length > 0 &&
                    dimensionQuestions.every((item) => Boolean(answers[item.id]));
                  const state = isComplete
                    ? "done"
                    : question.dimension_code === dimension.code
                      ? "current"
                      : "pending";

                  return (
                    <div
                      key={dimension.code}
                      className={"assessment-category-pill " + state}
                    >
                      <span className="category-dot">{idx + 1}</span>
                      <span className="category-label">{dimension.label}</span>
                    </div>
                  );
                })}
              </div>

              <div
                className="progress-track"
                role="progressbar"
                aria-valuenow={currentQuestion + 1}
                aria-valuemin={1}
                aria-valuemax={questions.length}
                aria-label="Assessment progress"
              >
                <div
                  className="progress-fill"
                  style={{ width: `${progress}%` }}
                />
              </div>
            </section>

            <section className="assessment-content">
              <div className="mb-2 flex justify-end">
                <button
                  type="button"
                  onClick={() => setPageView("instructions")}
                  className="text-xs font-semibold text-[#176444] underline hover:text-[#135338]"
                >
                  View Instructions
                </button>
              </div>
              <article className="assessment-question-card">
                <div className="assessment-question-header">
                  <div>
                    <span className="assessment-eyebrow">
                      {question.route_name?.toUpperCase()} ·{" "}
                      {dimensionLabels[question.dimension_code] ??
                        "CAREER ASSESSMENT"}
                    </span>

                    <h2 className="assessment-question">
                      {question.question_text}
                    </h2>
                  </div>

                  <button
                    type="button"
                    className="next-question-button"
                    onClick={handleNext}
                    disabled={!selectedAnswer}
                  >
                    {isEditingFromReview
                      ? "Save & Return to Review"
                      : currentQuestion === questions.length - 1
                      ? "Finish"
                      : "Next question"}
                  </button>
                </div>

                <p className="assessment-instruction">
                  Choose the response that best describes you.
                </p>

                <div className="assessment-options">
                  {[...(question.options ?? [])]
                    .sort((a, b) => {
                      const rank = (opt) => {
                        const l = (opt.option_label || "").toLowerCase().trim();
                        if (l === "strongly like" || l.includes("strongly agree") || l.includes("extensive")) return 0;
                        if (l === "like" || (l.includes("agree") && !l.includes("disagree")) || l.includes("regular participation")) return 1;
                        if (l === "dislike" || (l.includes("disagree") && !l.includes("strongly")) || l.includes("occasional participation")) return 2;
                        if (l === "strongly dislike" || l.includes("strongly disagree") || l.includes("observed")) return 3;
                        if (l === "unsure" || l.includes("neutral") || l.includes("no exposure")) return 4;
                        return 5;
                      };
                      return rank(a) - rank(b);
                    })
                    .map((option, optIdx) => {
                    const isSelected = selectedAnswer === option.id;
                    const labelLower = (option.option_label || "").toLowerCase().trim();
                    const isAgreement =
                      labelLower === "strongly like" ||
                      labelLower === "like" ||
                      labelLower.includes("strongly agree") ||
                      (labelLower.includes("agree") && !labelLower.includes("disagree")) ||
                      labelLower.includes("extensive") ||
                      labelLower.includes("regular participation") ||
                      optIdx === 0 ||
                      optIdx === 1;
                    const isDisagreement =
                      labelLower === "strongly dislike" ||
                      labelLower === "dislike" ||
                      labelLower.includes("strongly disagree") ||
                      labelLower.includes("disagree") ||
                      labelLower.includes("occasional participation") ||
                      labelLower.includes("observed") ||
                      optIdx === 2 ||
                      optIdx === 3;

                    const iconBg = isSelected
                      ? "#F1D65C"
                      : isAgreement || isDisagreement
                        ? "#000000"
                        : "#E5E7EB";
                    const iconFill = isSelected
                      ? "#000000"
                      : isAgreement || isDisagreement
                        ? "#FFFFFF"
                        : "#19251F";

                    const renderChoiceIcon = () => {
                      if (isAgreement) {
                        return (
                          <span
                            className="choice-icon"
                            style={{ backgroundColor: iconBg }}
                            aria-hidden="true"
                          >
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                              <path d="M6 2L10.5 9.5H1.5L6 2Z" fill={iconFill} />
                            </svg>
                          </span>
                        );
                      }
                      if (isDisagreement) {
                        return (
                          <span
                            className="choice-icon"
                            style={{ backgroundColor: iconBg }}
                            aria-hidden="true"
                          >
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                              <path d="M6 9.5L10.5 2H1.5L6 9.5Z" fill={iconFill} />
                            </svg>
                          </span>
                        );
                      }
                      return (
                        <span
                          className="choice-icon"
                          style={{ backgroundColor: iconBg }}
                          aria-hidden="true"
                        >
                          <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
                            <circle cx="5" cy="5" r="2.5" fill={iconFill} />
                          </svg>
                        </span>
                      );
                    };

                    return (
                      <label
                        key={option.id}
                        className={`assessment-option ${isSelected ? "selected" : ""}`}
                        style={
                          isSelected
                            ? {
                                backgroundColor: "#176444",
                                borderColor: "#176444",
                                color: "#FFFFFF",
                              }
                            : undefined
                        }
                      >
                        <input
                          type="radio"
                          name={`question-${question.id}`}
                          value={option.id}
                          checked={isSelected}
                          onChange={() => handleAnswer(option.id)}
                        />

                        {renderChoiceIcon()}
                        <span className="assessment-option-label">{option.option_label}</span>
                        {isSelected ? (
                          <svg
                            width="22"
                            height="22"
                            viewBox="0 0 22 22"
                            fill="none"
                            aria-hidden="true"
                            style={{ flexShrink: 0 }}
                          >
                            <circle
                              cx="11"
                              cy="11"
                              r="10"
                              stroke="#F1D65C"
                              strokeWidth="1.75"
                            />
                            <path
                              d="M6.5 11.2L9.5 14.2L15.5 8.2"
                              stroke="#F1D65C"
                              strokeWidth="2"
                              strokeLinecap="round"
                              strokeLinejoin="round"
                            />
                          </svg>
                        ) : (
                          <span className="custom-radio" />
                        )}
                      </label>
                    );
                  })}
                </div>

                <div className="assessment-navigation">
                  <button
                    type="button"
                    className="previous-question-button"
                    onClick={handlePrevious}
                    disabled={currentQuestion === 0}
                  >
                    Previous question
                  </button>
                </div>
              </article>

            </section>
          </>
        )}

      {!loading &&
        !error &&
        !sessionLoading &&
        !sessionError &&
        sessionId &&
        pageView === "review" &&
        questions.length > 0 && (
          <section className="assessment-review-card">
            <span className="assessment-eyebrow">
              YOUR CAREER ASSESSMENT
            </span>

            <h2>Review your responses.</h2>

            <p className="review-description">
              Take a moment to check your answers. You can still make changes
              before submitting.
            </p>

            <div className="review-list">
              {questions.map((item, index) => {
                const selectedOption = item.options?.find(
                  (option) => option.id === answers[item.id]
                );

                return (
                  <article className="review-item" key={item.id}>
                    <div>
                      <span className="assessment-eyebrow">
                        QUESTION {index + 1} ·{" "}
                        {item.route_name?.toUpperCase()} ·{" "}
                        {dimensionLabels[item.dimension_code] ??
                          "CAREER ASSESSMENT"}
                      </span>

                      <h3>{item.question_text}</h3>

                      <p>
                        {selectedOption?.option_label || "Not answered"}
                      </p>
                    </div>

                    <button
                      type="button"
                      onClick={() => handleEditAnswer(index)}
                    >
                      Edit answer
                    </button>
                  </article>
                );
              })}
            </div>

            {submitError && (
              <p className="assessment-error">{submitError}</p>
            )}

            <label className="mt-4 flex cursor-pointer items-center gap-2.5 rounded-xl border border-[#DCE0D5] bg-[#F8F9F6] px-4 py-3 text-xs font-medium text-[#1A1A1A]">
              <input
                type="checkbox"
                checked={confirmSubmit}
                onChange={(e) => setConfirmSubmit(e.target.checked)}
                disabled={submitting}
                className="h-4 w-4 accent-[#176444]"
              />
              <span>
                I have reviewed my {questions.length} answers and am ready to submit my assessment.
              </span>
            </label>

            <div className="review-actions">
              <button
                type="button"
                className="previous-question-button"
                onClick={() => {
                  setCurrentQuestion(editedQuestion);
                  setPageView("questions");
                }}
                disabled={submitting}
              >
                Back to assessment
              </button>

              <button
                type="button"
                className="next-question-button"
                onClick={() => setShowSubmitModal(true)}
                disabled={
                  submitting ||
                  !confirmSubmit ||
                  answeredCount !== questions.length
                }
              >
                {submitting ? "Processing assessment..." : "Submit assessment"}
              </button>
            </div>

            {showSubmitModal && (
              <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
                <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                  <h3 className="text-lg font-bold text-[#1A1A1A]">Submit Assessment?</h3>
                  <p className="mt-2 text-sm text-[#4B5563]">
                    Once submitted, your {questions.length} answers will be scored and saved as a completed attempt.
                  </p>
                  <div className="mt-6 flex justify-end gap-3">
                    <button
                      type="button"
                      className="previous-question-button"
                      onClick={() => setShowSubmitModal(false)}
                      disabled={submitting}
                    >
                      Review answers
                    </button>
                    <button
                      type="button"
                      className="next-question-button"
                      onClick={() => {
                        setShowSubmitModal(false);
                        handleSubmit();
                      }}
                      disabled={submitting}
                    >
                      {submitting ? "Submitting..." : "Confirm submit"}
                    </button>
                  </div>
                </div>
              </div>
            )}
          </section>
        )}

      {!loading &&
        !error &&
        sessionId &&
        pageView === "result" &&
        result && (() => {
          const aiContent = result.ai_content;
          const aiReady =
            aiContent?.generation_status === "completed" &&
            Boolean(aiContent?.explanation);
          const aiSuggestions = Array.isArray(aiContent?.roadmap_suggestions)
            ? aiContent.roadmap_suggestions
            : [];

          const routeGroups = [
            { code: "SKILLUP", name: "SkillUp Path" },
            { code: "CAREERPATH", name: "CareerPath" },
          ];

          if (result.riasec_profile) {
            const riasecLabels = {
              R: "Realistic",
              I: "Investigative",
              A: "Artistic",
              S: "Social",
              E: "Enterprising",
              C: "Conventional",
            };
            const topThreeCodes = result.riasec_profile
              .split("-")
              .map((code) => code.trim())
              .filter(Boolean);
            const riasecOrder = ["R", "I", "A", "S", "E", "C"];
            const riasecRows = riasecOrder.map((code) => {
              const found = dimensionScores.find((item) => item.dimension_code === code);
              return {
                code,
                name: riasecLabels[code] ?? code,
                rawScore: Number(found?.raw_score ?? 0),
                weightedScore: Number(found?.weighted_score ?? 0),
                topRank: topThreeCodes.indexOf(code),
              };
            });

            return (
              <section className="results-container">
                <div className="results-grid">
                  <article className="results-primary-card">
                    <span className="results-primary-label">
                      RIASEC CAREER PROFILE
                    </span>
                    <h3>{result.riasec_profile}</h3>
                    <p className="mt-3 text-xs font-bold uppercase tracking-wider text-white">
                      Top Three Career Interests
                    </p>
                    <ul className="mt-2 space-y-1 text-left text-sm font-semibold text-white">
                      {topThreeCodes.map((code) => (
                        <li key={code} className="flex items-center gap-2">
                          <span aria-hidden="true">•</span>
                          <span>{riasecLabels[code] ?? code}</span>
                        </li>
                      ))}
                    </ul>
                    <p>
                      Your three-letter Holland RIASEC interest profile has been
                      calculated from your 30 assessment responses.
                    </p>
                    <p className="mt-2 text-xs text-white/90">
                      These scores show your career interests, not your academic ability or guaranteed career suitability.
                    </p>
                  </article>

                  <article className="results-score-summary-card">
                    {topThreeCodes.map((code, idx) => {
                      const row = riasecRows.find((r) => r.code === code);
                      return (
                        <div className="results-score-summary-item" key={code}>
                          <span>
                            #{idx + 1} {code} – {riasecLabels[code] ?? code}
                          </span>
                          <strong>{row ? `${row.rawScore} / 20` : "0 / 20"}</strong>
                        </div>
                      );
                    })}
                  </article>
                </div>

                <section className="results-ai-card">
                  <div className="results-ai-heading">
                    <div>
                      <span className="assessment-eyebrow">PERSONALIZED CAREER GUIDANCE</span>
                    </div>
                    <span className={"results-ai-status " + (aiReady ? "is-ready" : "is-unavailable")}>
                      {aiReady ? "Explanation ready" : "Profile Calculated"}
                    </span>
                  </div>
                  <p className="results-ai-explanation">
                    {aiReady
                      ? aiContent.explanation
                      : "Your RIASEC profile has been calculated successfully. Personalized career explanations are currently unavailable, but your deterministic career matches remain valid."}
                  </p>
                </section>

                <section className="results-computation-section">
                  <div className="results-section-heading">
                    <span className="assessment-eyebrow">CAREER RECOMMENDATIONS</span>
                    <h3>Your Top 5 Career Matches</h3>
                    <p>
                      Matched deterministically against O*NET occupations using your six
                      RIASEC interest scores.
                    </p>
                  </div>

                  {(() => {
                    const topFive = (result.matched_occupations ?? []).slice(0, 5);
                    const aiExplanationsByCode = new Map(
                      (aiContent?.occupation_explanations ?? []).map((item) => [
                        item.onet_soc_code,
                        item,
                      ])
                    );

                    if (topFive.length === 0) {
                      return (
                        <p className="results-system-note">
                          No matched occupations are available for this evaluation yet.
                        </p>
                      );
                    }

                    return (
                      <>
                        <div className="space-y-3">
                          {topFive.map((occ, idx) => {
                            const aiMatch = aiExplanationsByCode.get(occ.onet_soc_code);
                            const tasks = Array.isArray(occ.tasks) ? occ.tasks : [];

                            return (
                              <article
                                key={occ.onet_soc_code}
                                className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#DCE0D5] bg-white p-5"
                              >
                                <div className="min-w-0 flex-1">
                                  <span className="text-[11px] font-bold uppercase tracking-wider text-[#176444]">
                                    #{idx + 1} · {occ.onet_soc_code}
                                  </span>
                                  <h4 className="mt-1 text-base font-bold text-[#1A1A1A]">
                                    {occ.title}
                                  </h4>
                                </div>

                                <div className="flex flex-wrap items-center gap-2.5">
                                  <span className="rounded-full bg-[#edf5ef] px-3.5 py-1.5 text-xs font-bold text-[#176444]">
                                    {Number(occ.similarity_score ?? 0).toFixed(2)}% Match
                                  </span>

                                  <button
                                    type="button"
                                    onClick={() =>
                                      setSelectedCareerModal({
                                        occ,
                                        rank: idx + 1,
                                        aiMatch,
                                        tasks,
                                      })
                                    }
                                    className="inline-flex h-9 items-center justify-center rounded-full border border-[#DCE0D5] bg-white px-4 text-xs font-semibold text-[#1A1A1A] hover:border-[#176444] hover:text-[#176444] transition-colors cursor-pointer"
                                  >
                                    View Details
                                  </button>

                                  <button
                                    type="button"
                                    onClick={async () => {
                                      try {
                                        setSubmitting(true);
                                        await api.post(
                                          `/route-assessment/sessions/${sessionId}/select-occupation`,
                                          { onet_soc_code: occ.onet_soc_code }
                                        );
                                        navigate("/roadmap");
                                      } catch (err) {
                                        setError(
                                          err.response?.data?.message ||
                                            "Unable to generate roadmap for this occupation."
                                        );
                                      } finally {
                                        setSubmitting(false);
                                      }
                                    }}
                                    disabled={submitting}
                                    className="inline-flex h-9 items-center justify-center rounded-full bg-[#176444] px-4 text-xs font-semibold text-white hover:bg-[#135338] transition-colors cursor-pointer disabled:opacity-50"
                                  >
                                    {result.selected_onet_soc_code === occ.onet_soc_code
                                      ? "View Selected Career Roadmap"
                                      : "Select & Generate Roadmap"}
                                  </button>
                                </div>
                              </article>
                            );
                          })}
                        </div>

                        {selectedCareerModal && (
                          <div
                            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                            role="dialog"
                            aria-modal="true"
                            aria-label="Career Match Details"
                          >
                            <div className="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[#DCE0D5] bg-white p-6 shadow-xl">
                              <div className="flex items-start justify-between gap-4">
                                <div>
                                  <span className="text-[11px] font-bold uppercase tracking-wider text-[#176444]">
                                    #{selectedCareerModal.rank} · {selectedCareerModal.occ.onet_soc_code}
                                  </span>
                                  <h4 className="mt-1 text-xl font-bold text-[#1A1A1A]">
                                    {selectedCareerModal.occ.title}
                                  </h4>
                                </div>
                                <span className="shrink-0 rounded-full bg-[#edf5ef] px-3.5 py-1.5 text-xs font-bold text-[#176444]">
                                  {Number(selectedCareerModal.occ.similarity_score ?? 0).toFixed(2)}% Match
                                </span>
                              </div>

                              {selectedCareerModal.occ.description && (
                                <p className="mt-3 text-xs leading-relaxed text-[#4B5563]">
                                  {selectedCareerModal.occ.description}
                                </p>
                              )}

                              {selectedCareerModal.aiMatch && (
                                <div className="mt-4 rounded-xl border border-[#E2E4DC] bg-[#F8F9F6] p-4">
                                  <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="text-[11px] font-bold uppercase tracking-wider text-[#176444]">
                                      Why This Matches Your Interests
                                    </span>
                                    {Array.isArray(selectedCareerModal.aiMatch.strongest_dimensions) &&
                                      selectedCareerModal.aiMatch.strongest_dimensions.length > 0 && (
                                        <span className="text-[11px] font-semibold text-[#374151]">
                                          Strongest:{" "}
                                          {selectedCareerModal.aiMatch.strongest_dimensions.join(", ")}
                                        </span>
                                      )}
                                  </div>
                                  <p className="mt-1.5 text-xs leading-relaxed text-[#1A1A1A]">
                                    {selectedCareerModal.aiMatch.why_it_matches}
                                  </p>
                                </div>
                              )}

                              {selectedCareerModal.tasks.length > 0 && (
                                <div className="mt-4">
                                  <span className="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                                    Key Tasks
                                  </span>
                                  <ul className="mt-1.5 space-y-1.5 text-xs text-[#4B5563]">
                                    {selectedCareerModal.tasks.map((t) => (
                                      <li key={t.task_id} className="flex items-start gap-2">
                                        <span aria-hidden="true">•</span>
                                        <span>{t.task}</span>
                                      </li>
                                    ))}
                                  </ul>
                                </div>
                              )}

                              <div className="mt-6 flex justify-end gap-3 border-t border-[#E5E7EB] pt-4">
                                <button
                                  type="button"
                                  onClick={() => setSelectedCareerModal(null)}
                                  className="inline-flex h-9 items-center justify-center rounded-full border border-[#DCE0D5] bg-white px-5 text-xs font-semibold text-[#1A1A1A] hover:bg-[#F3F4EF] transition-colors cursor-pointer"
                                >
                                  Close
                                </button>
                              </div>
                            </div>
                          </div>
                        )}
                      </>
                    );
                  })()}
                </section>

                <section className="results-computation-section mt-8">
                  <div className="results-section-heading mb-6 space-y-2">
                    <span className="assessment-eyebrow">RIASEC DIMENSION BREAKDOWN</span>
                    <h3>Six-dimension interest scores</h3>
                    <p className="text-sm leading-relaxed text-[#4B5563]">
                      Each dimension is scored from 0 to 20 based on your five responses
                      for that category. Your top three dimensions form your{" "}
                      <strong>{result.riasec_profile}</strong> profile.
                    </p>
                  </div>

                  <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {riasecRows.map((item) => (
                      <article
                        className={
                          "flex h-full flex-col justify-between gap-2 rounded-2xl border bg-white p-5" +
                          (item.topRank !== -1 ? " border-[#176444]" : " border-[#DCE0D5]")
                        }
                        key={item.code}
                      >
                        <span className="text-xs font-semibold text-[#4B5563]">
                          {item.code} – {item.name}
                          {item.topRank !== -1 ? ` (#${item.topRank + 1})` : ""}
                        </span>
                        <strong className="text-2xl font-bold text-[#1A1A1A]">
                          {item.rawScore} / 20
                        </strong>
                        <small className="text-xs font-medium text-[#6B7280]">
                          {item.weightedScore.toFixed(0)}% of maximum
                        </small>
                      </article>
                    ))}
                  </div>
                </section>

                <div className="results-actions mt-8">
                  <button
                    type="button"
                    className="next-question-button"
                    onClick={() => navigate("/roadmap")}
                  >
                    View my personalized roadmap
                  </button>
                </div>
              </section>
            );
          }

          const recommendedScore =
            recommendedRoute?.code === "SKILLUP"
              ? result.skillup_score
              : recommendedRoute?.code === "CAREERPATH"
                ? result.careerpath_score
                : null;

          return (
            <section className="results-container">
              <div className="results-grid">
                <article className="results-primary-card">
                  <span className="results-primary-label">
                    {recommendedRoute ? "PRIMARY RECOMMENDATION" : "GUIDANCE REVIEW"}
                  </span>
                  <h3>
                    {recommendedRoute
                      ? (recommendedRoute.name ?? getRouteName(recommendedRoute.code))
                      : "Guidance review recommended"}
                  </h3>
                  {recommendedScore !== null && (
                    <div className="results-primary-score">
                      {Number(recommendedScore ?? 0).toFixed(2)}%
                    </div>
                  )}
                  <p>
                    {recommendedRoute?.description ||
                      "Your assessment results are ready. Please discuss your pathway options with authorized guidance personnel."}
                  </p>
                </article>

                <article className="results-score-summary-card">
                  <div className="results-score-summary-item">
                    <span>SKILLUP PATH</span>
                    <strong>{Number(result.skillup_score ?? 0).toFixed(2)}%</strong>
                  </div>
                  <div className="results-score-summary-item">
                    <span>CAREERPATH</span>
                    <strong>{Number(result.careerpath_score ?? 0).toFixed(2)}%</strong>
                  </div>
                  <div className="results-score-summary-item results-score-summary-difference">
                    <span>SCORE DIFFERENCE</span>
                    <strong>{Number(result.score_difference ?? 0).toFixed(2)}%</strong>
                  </div>
                </article>
              </div>

              <section className="results-ai-card">
                <div className="results-ai-heading">
                  <div>
                    <span className="assessment-eyebrow">PERSONALIZED CAREER GUIDANCE</span>
                    {/* <h3>AI-generated explanation</h3> */}
                  </div>
                  <span className={"results-ai-status " + (aiReady ? "is-ready" : "is-unavailable")}>
                    {aiReady ? "Explanation ready" : "Not available"}
                  </span>
                </div>

                {aiReady ? (
                  <p className="results-ai-explanation">{aiContent.explanation}</p>
                ) : (
                  <p className="results-ai-fallback">
                    The AI explanation is not available for this assessment right now.
                    Your ACES recommendation and computed scores remain valid and are not changed by AI generation.
                  </p>
                )}
              </section>

              {aiReady && aiSuggestions.length > 0 && (
                <section className="results-suggestions-section">
                  <div className="results-section-heading">
                    <span className="assessment-eyebrow">WHAT YOU CAN DO NEXT</span>
                    <h3>Personalized roadmap suggestions</h3>
                  </div>

                  <div className="results-suggestions-grid">
                    {aiSuggestions.map((suggestion, index) => (
                      <article className="results-suggestion-card" key={index}>
                        <span className="results-suggestion-number">
                          {String(index + 1).padStart(2, "0")}
                        </span>
                        <p>{suggestion}</p>
                      </article>
                    ))}
                  </div>
                </section>
              )}

              {result.explanation && (
                <p className="results-system-note">
                  <strong>ACES evaluation note:</strong> {result.explanation}
                </p>
              )}

              <section className="results-computation-section">
                <div className="results-section-heading">
                  <span className="assessment-eyebrow">TRANSPARENT SCORING</span>
                  <h3>Computation breakdown</h3>
                  <p>
                    These are the deterministic scores used by ACES to compare the two pathways.
                    AI does not calculate or modify these values.
                  </p>
                </div>

                <div className="results-computation-overview">
                  <article className="results-computation-total-card">
                    <span>SkillUp Path</span>
                    <strong>{Number(result.skillup_score ?? 0).toFixed(2)}%</strong>
                    <small>Overall compatibility score</small>
                  </article>
                  <article className="results-computation-total-card">
                    <span>CareerPath</span>
                    <strong>{Number(result.careerpath_score ?? 0).toFixed(2)}%</strong>
                    <small>Overall compatibility score</small>
                  </article>
                  <article className="results-computation-total-card results-computation-difference-card">
                    <span>Score difference</span>
                    <strong>{Number(result.score_difference ?? 0).toFixed(2)}%</strong>
                    <small>Difference between route scores</small>
                  </article>
                </div>

                {dimensionScores.length > 0 ? (
                  <div className="results-route-breakdown-grid">
                    {routeGroups.map((route) => {
                      const routeRows = dimensionScores.filter(
                        (item) => item.recommendation_route?.code === route.code
                      );

                      return (
                        <article className="results-route-breakdown-card" key={route.code}>
                          <div className="results-route-breakdown-heading">
                            <h4>{route.name}</h4>
                            <span>
                              {Number(
                                route.code === "SKILLUP"
                                  ? result.skillup_score
                                  : result.careerpath_score
                              ).toFixed(2)}%
                            </span>
                          </div>

                          <div className="results-dimension-bento-grid">
                            {routeRows.map((item) => (
                              <article className="results-dimension-bento-card" key={item.id}>
                                <span className="results-dimension-label">
                                  {dimensionLabels[item.dimension_code] ??
                                    item.dimension_code}
                                </span>
                                <div className="results-dimension-metrics">
                                  <div>
                                    <small>Raw score</small>
                                    <strong>{Number(item.raw_score ?? 0).toFixed(2)}%</strong>
                                  </div>
                                  <div>
                                    <small>Weight</small>
                                    <strong>{Number(item.weight ?? 0).toFixed(2)}%</strong>
                                  </div>
                                  <div className="results-weighted-metric">
                                    <small>Weighted contribution</small>
                                    <strong>{Number(item.weighted_score ?? 0).toFixed(2)}</strong>
                                  </div>
                                </div>
                              </article>
                            ))}

                            {routeRows.length === 0 && (
                              <p className="results-empty-breakdown">
                                Dimension-level scores are not available for this pathway.
                              </p>
                            )}
                          </div>
                        </article>
                      );
                    })}
                  </div>
                ) : (
                  <p className="results-empty-breakdown">
                    Dimension-level computation details are not available for this assessment.
                  </p>
                )}
              </section>

              <div className="results-actions">
                <button
                  type="button"
                  className="next-question-button"
                  onClick={() => navigate("/roadmap")}
                >
                  View my personalized roadmap
                </button>
              </div>
            </section>
          );
        })()}

      <footer className="assessment-footer">
        <strong>ALS CAREER SYSTEM EVALUATOR</strong>
        <span>Private responses. Personalized guidance.</span>
      </footer>
    </main>
  );
}

export default Assessment;
