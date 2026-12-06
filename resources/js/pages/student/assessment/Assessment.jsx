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

      setError(
        err.response?.data?.message ||
          "Unable to load assessment questions. Please try again."
      );
    } finally {
      setLoading(false);
    }
  }, []);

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

        <button
          type="button"
          className="assessment-access-button"
          onClick={() => navigate("/login")}
        >
          STUDENT ACCESS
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
        question &&
        pageView === "questions" && (
          <>
            <section className="assessment-progress-card">
              <div className="assessment-categories-grid">
                {[
                  "1. RIASEC Vocational Interest",
                  "2. Skills Competencies",
                  "3. Academic Background",
                  "4. Personal Circumstances",
                  "5. Career Values",
                  "6. Readiness Decision Prep",
                ].map((label, idx) => {
                  const activeIdx = Math.min(
                    5,
                    Math.floor((currentQuestion / Math.max(1, questions.length)) * 6)
                  );
                  const state =
                    idx < activeIdx ? "done" : idx === activeIdx ? "current" : "pending";
                  return (
                    <div key={label} className={`assessment-category-pill ${state}`}>
                      <span className="category-dot">{idx + 1}</span>
                      <span className="category-label">{label}</span>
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
                  {question.options?.map((option, optIdx) => {
                    const labelLower = (option.option_label || "").toLowerCase();
                    const renderChoiceIcon = () => {
                      if (labelLower.includes("strongly agree") || optIdx === 0) {
                        return (
                          <span className="choice-icon choice-icon-sa" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                              <path d="M6 2L10.5 9.5H1.5L6 2Z" fill="#19251F" />
                            </svg>
                          </span>
                        );
                      }
                      if (labelLower.includes("agree") && !labelLower.includes("disagree")) {
                        return (
                          <span className="choice-icon choice-icon-a" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                              <path d="M6 1.5L10.5 6L6 10.5L1.5 6L6 1.5Z" fill="#FFFFFF" />
                            </svg>
                          </span>
                        );
                      }
                      if (labelLower.includes("strongly disagree") || optIdx === 3) {
                        return (
                          <span className="choice-icon choice-icon-sd" aria-hidden="true">
                            <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
                              <rect x="2" y="2" width="6" height="6" fill="#F1D65C" />
                            </svg>
                          </span>
                        );
                      }
                      if (labelLower.includes("disagree") || optIdx === 2) {
                        return (
                          <span className="choice-icon choice-icon-d" aria-hidden="true">
                            <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
                              <circle cx="5" cy="5" r="2.5" fill="#19251F" />
                            </svg>
                          </span>
                        );
                      }
                      return (
                        <span className="choice-icon choice-icon-n" aria-hidden="true">
                          <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
                            <circle cx="5" cy="5" r="2.5" fill="#19251F" />
                          </svg>
                        </span>
                      );
                    };

                    return (
                      <label
                        key={option.id}
                        className={`assessment-option ${
                          selectedAnswer === option.id ? "selected" : ""
                        }`}
                      >
                        <input
                          type="radio"
                          name={`question-${question.id}`}
                          value={option.id}
                          checked={selectedAnswer === option.id}
                          onChange={() => handleAnswer(option.id)}
                        />

                        {renderChoiceIcon()}
                        <span className="assessment-option-label">{option.option_label}</span>
                        <span className="custom-radio" />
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
          const allRecs = Array.isArray(result.recommendations) ? result.recommendations : [];
          const primaryId = recommendedRoute?.id;
          const primaryCode = recommendedRoute?.code;
          const altRecs = allRecs.filter((r) => {
            const route = r.recommendation_route || r;
            if (primaryId && route.id === primaryId) return false;
            if (primaryCode && route.code === primaryCode) return false;
            return true;
          });

          return (
            <section className="results-container">
              <span className="assessment-eyebrow">YOUR ASSESSMENT RESULTS</span>
              <h2 className="results-title">A path that builds on you.</h2>
              <p className="results-subtitle">
                Explore your recommended direction, then turn it into a practical next step.
              </p>

              <div className="results-grid">
                <article className="results-primary-card">
                  <span className="results-primary-label">Primary Recommendation</span>
                  <h3>
                    {recommendedRoute
                      ? (recommendedRoute.name ?? getRouteName(recommendedRoute.code))
                      : "Guidance review recommended"}
                  </h3>
                  <p>
                    {recommendedRoute?.description ||
                      result.explanation ||
                      "Your assessment results are ready for review."}
                  </p>
                </article>

                <div className="results-alt-column">
                  {altRecs.length > 0 ? (
                    altRecs.slice(0, 2).map((item, idx) => {
                      const route = item.recommendation_route || item;
                      return (
                        <article key={route.id || idx} className="results-alt-card">
                          <span className="results-alt-label">Alternative Pathway</span>
                          <h4>{route.name ?? getRouteName(route.code)}</h4>
                          {route.description && <p>{route.description}</p>}
                        </article>
                      );
                    })
                  ) : (
                    <article className="results-alt-card">
                      <span className="results-alt-label">Alternative Pathway</span>
                      <h4>SkillUp / CareerPath</h4>
                      <p>Discuss additional pathway options with your guidance counselor.</p>
                    </article>
                  )}
                </div>
              </div>

              <div className="results-explanation-card">
                <div className="results-explanation-title">Generated Explanation</div>
                <div className="results-explanation-body">
                  {result.explanation ?? "Your responses have been evaluated using the ACES weighted scoring model."}
                </div>
              </div>

              <div className="results-actions">
                <button
                  type="button"
                  className="next-question-button"
                  onClick={() => navigate("/roadmap")}
                >
                  View my roadmap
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
