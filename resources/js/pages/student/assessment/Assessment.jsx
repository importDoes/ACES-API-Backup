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
          onClick={() => navigate("/landing")}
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
              <div className="progress-heading">
                <div>
                  <span className="assessment-eyebrow">
                    YOUR CAREER ASSESSMENT
                  </span>

                  <h2>
                    Question {currentQuestion + 1} of {questions.length}
                  </h2>
                </div>

                <p>Your answers stay here as you go.</p>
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
                <span className="assessment-eyebrow">
                  {getRouteName(question.route_code).toUpperCase()} ·{" "}
                  {dimensionLabels[question.dimension_code] ??
                    "CAREER ASSESSMENT"}
                </span>

                <h2 className="assessment-question">
                  {question.question_text}
                </h2>

                <p className="assessment-instruction">
                  Choose the response that best describes you.
                </p>

                <div className="assessment-options">
                  {question.options?.map((option) => (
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

                      <span className="custom-radio" />
                      <span>{option.option_label}</span>
                    </label>
                  ))}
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

                  <button
                    type="button"
                    className="next-question-button"
                    onClick={handleNext}
                    disabled={!selectedAnswer}
                  >
                    {currentQuestion === questions.length - 1
                      ? "Review responses"
                      : "Next question"}
                  </button>
                </div>
              </article>

              <aside className="assessment-side-column">
                <section className="assessment-reflection-card">
                  <span className="reflection-eyebrow">
                    A LITTLE REFLECTION.
                  </span>

                  <h2>A clearer direction.</h2>

                  <p>
                    There are no right or wrong answers. Your interests and
                    readiness help shape the guidance you receive.
                  </p>

                  <div className="reflection-divider" />

                  <small>
                    {answeredCount > 0
                      ? `You've answered ${answeredCount} of ${questions.length} questions. You can review your responses before submitting.`
                      : "Take your time. Answer each question based on your own interests and experiences."}
                  </small>
                </section>

                <section className="assessment-submit-card">
                  <span>BEFORE YOU FINISH</span>

                  <h2>Make every answer count.</h2>

                  <p>
                    Check your responses before submitting your assessment.
                  </p>

                  <button
                    type="button"
                    onClick={handleReview}
                    disabled={answeredCount !== questions.length}
                  >
                    Review &amp; submit
                  </button>
                </section>
              </aside>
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
                        {getRouteName(item.route_code).toUpperCase()} ·{" "}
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
        result && (
          <section className="assessment-review-card">
            <div className="success-check">✓</div>

            <span className="assessment-eyebrow">
              ASSESSMENT COMPLETED
            </span>

            <h2>Your career pathway assessment results.</h2>

            <p className="review-description">
              Your responses have been evaluated using the ACES weighted
              scoring model. This is a preliminary recommendation subject
              to guidance personnel review.
            </p>

            {recommendedRoute ? (
              <article className="assessment-success-card">
                <span className="assessment-eyebrow">
                  YOUR RECOMMENDED PATHWAY
                </span>

                <h2>
                  {recommendedRoute.name ??
                    getRouteName(recommendedRoute.code)}
                </h2>

                <p>
                  {result.explanation ??
                    "Your assessment results are ready for review."}
                </p>
              </article>
            ) : (
              <article className="assessment-success-card">
                <h2>Guidance review recommended</h2>
                <p>
                  Your scores do not currently establish a clear pathway
                  recommendation. Please consult your guidance personnel.
                </p>
              </article>
            )}

            <div className="review-list">
              <h3>Pathway score comparison</h3>

              <article className="review-item">
                <div>
                  <h3>SkillUp Path</h3>
                  <p>
                    {Number(result.skillup_score ?? 0).toFixed(2)}%
                  </p>
                </div>
              </article>

              <article className="review-item">
                <div>
                  <h3>CareerPath</h3>
                  <p>
                    {Number(result.careerpath_score ?? 0).toFixed(2)}%
                  </p>
                </div>
              </article>
            </div>

            {recommendations.length > 0 && (
              <div className="review-list">
                <h3>Ranked pathway results</h3>

                {recommendations.map((item) => (
                  <article
                    className="review-item"
                    key={item.id}
                  >
                    <div>
                      <span className="assessment-eyebrow">
                        RANK {item.rank}
                        {item.is_primary ? " · PRIMARY RECOMMENDATION" : ""}
                      </span>

                      <h3>
                        {item.recommendation_route?.name ??
                          "Career Pathway"}
                      </h3>

                      <p>
                        Compatibility Score:{" "}
                        {Number(item.compatibility_score).toFixed(2)}%
                      </p>

                      {item.explanation && <p>{item.explanation}</p>}
                    </div>
                  </article>
                ))}
              </div>
            )}

            {dimensionScores.length > 0 && (
              <div className="review-list">
                <h3>Score breakdown by dimension</h3>

                {dimensionScores.map((item) => (
                  <article
                    className="review-item"
                    key={item.id}
                  >
                    <div>
                      <span className="assessment-eyebrow">
                        {getRouteName(item.recommendation_route?.code)}
                      </span>

                      <h3>
                        {dimensionLabels[item.dimension_code] ??
                          item.dimension_code}
                      </h3>

                      <p>
                        Raw Score: {Number(item.raw_score).toFixed(2)}%
                      </p>

                      <p>
                        Weight: {Number(item.weight).toFixed(2)}%
                      </p>

                      <p>
                        Weighted Contribution:{" "}
                        {Number(item.weighted_score).toFixed(2)}
                      </p>
                    </div>
                  </article>
                ))}
              </div>
            )}

            <p className="review-description">
              Your results should be reviewed by authorized guidance
              personnel before being treated as a final pathway decision.
            </p>

            <button
                type="button"
                className="next-question-button"
                onClick={() => navigate("/roadmap")}
            >
                View My Personalized Roadmap
            </button>
          </section>
        )}

      {submitError && pageView !== "review" && (
        <p className="assessment-error">{submitError}</p>
      )}

      <footer className="assessment-footer">
        <strong>ALS CAREER SYSTEM EVALUATOR</strong>
        <span>Private responses. Personalized guidance.</span>
      </footer>
    </main>
  );
}

export default Assessment;
