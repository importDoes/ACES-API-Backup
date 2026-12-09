import { useCallback, useEffect, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import logo from "../../../assets/logo.png";
import api from "../../../services/api";
import "../../../styles/user/assessment/assessment.css";

function Assessment() {
  const navigate = useNavigate();

  const [questions, setQuestions] = useState([]);
  const [answers, setAnswers] = useState({});
  const [currentQuestion, setCurrentQuestion] = useState(0);
  const [pageView, setPageView] = useState("questions");
  const [editedQuestion, setEditedQuestion] = useState(0);

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  const [sessionId, setSessionId] = useState(null);
  const [sessionLoading, setSessionLoading] = useState(false);
  const [sessionError, setSessionError] = useState("");

  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState("");
  const [result, setResult] = useState(null);

  const sessionCreationStarted = useRef(false);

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

      fetchedQuestions.sort((a, b) => a.order_number - b.order_number);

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
    fetchQuestions();
  }, [fetchQuestions]);

  useEffect(() => {
    if (questions.length > 0 && !sessionId) {
      createAssessmentSession();
    }
  }, [questions.length, sessionId, createAssessmentSession]);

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
      <header className="assessment-header">
        <div className="assessment-brand">
          <img src={logo} alt="ACES Logo" />
          <h1>ALS Career System Evaluator</h1>
        </div>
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
        question &&
        pageView === "questions" && (
          <>
            <section className="assessment-progress-card">
              <div className="assessment-categories-grid">
                {[
                  { code: "INTEREST", label: "Interest & Preference" },
                  { code: "SKILLS", label: "Skills & Abilities" },
                  { code: "EDUCATION", label: "Educational Preparation" },
                  { code: "EXPERIENCE", label: "Experience & Exposure" },
                  { code: "READINESS", label: "Goal & Readiness" },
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
                    {currentQuestion === questions.length - 1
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
                        const l = (opt.option_label || "").toLowerCase();
                        if (l.includes("strongly agree") || l.includes("extensive")) return 0;
                        if ((l.includes("agree") && !l.includes("disagree")) || l.includes("regular participation")) return 1;
                        if ((l.includes("disagree") && !l.includes("strongly")) || l.includes("occasional participation")) return 2;
                        if (l.includes("strongly disagree") || l.includes("observed")) return 3;
                        if (l.includes("neutral") || l.includes("no exposure")) return 4;
                        return 5;
                      };
                      return rank(a) - rank(b);
                    })
                    .map((option, optIdx) => {
                    const isSelected = selectedAnswer === option.id;
                    const labelLower = (option.option_label || "").toLowerCase();
                    const isAgreement =
                      labelLower.includes("strongly agree") ||
                      (labelLower.includes("agree") && !labelLower.includes("disagree")) ||
                      labelLower.includes("extensive") ||
                      labelLower.includes("regular participation") ||
                      optIdx === 0 ||
                      optIdx === 1;
                    const isDisagreement =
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
                onClick={handleSubmit}
                disabled={
                  submitting ||
                  answeredCount !== questions.length
                }
              >
                {submitting ? "Processing assessment..." : "Submit assessment"}
              </button>
            </div>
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
