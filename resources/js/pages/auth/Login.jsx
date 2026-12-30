import { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
// import axios from "axios";
import api from "../../services/api";
import logo from "../../assets/logo.png";
import schoolBuilding from "../../assets/school-building.jpg";
import "../../styles/auth/login.css";
// import LandingPage from "../pages/student/LandingPage";

function Login() {
  const navigate = useNavigate();

  useEffect(() => {
    const token = localStorage.getItem("aces_access_token");
    if (!token) return;

    let active = true;
    api
      .get("/auth/me")
      .then((res) => {
        if (!active) return;
        if (res.data?.data?.must_change_password) {
          navigate("/force-password-change", { replace: true });
          return;
        }
        const roleSlug = res.data?.data?.user_details?.role?.slug;
        const staffRoles = [
          "superadmin",
          "admin",
          "guidance",
          "als_coordinator",
          "teacher",
          "principal",
        ];
        if (roleSlug === "superadmin") {
          navigate("/superadmin", { replace: true });
        } else if (staffRoles.includes(roleSlug)) {
          navigate("/admin", { replace: true });
        } else if (roleSlug === "student") {
          navigate("/student", { replace: true });
        }
      })
      .catch(() => {
        if (active) {
          localStorage.removeItem("aces_access_token");
        }
      });

    return () => {
      active = false;
    };
  }, [navigate]);

  const [lrn, setLrn] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError("");

    if (!lrn || !password) {
      setError("Please enter your LRN and password.");
      return;
    }

    if (!/^\d{12}$/.test(lrn)) {
      setError("Please enter a valid 12-digit LRN.");
      return;
    }

    try {
      setLoading(true);

      const response = await api.post("/auth/login", {
        lrn,
        password,
      });

      const token = response.data?.data?.access_token;

      if (!token) {
        throw new Error("Authentication token was not received.");
      }

      // Store JWT for authenticated API requests.
      localStorage.setItem("aces_access_token", token);

      // Fetch authenticated user role and redirect accordingly.
      const meRes = await api.get("/auth/me");
      const roleSlug = meRes.data?.data?.user_details?.role?.slug;
      const staffRoles = [
        "superadmin",
        "admin",
        "guidance",
        "als_coordinator",
        "teacher",
        "principal",
      ];

      if (roleSlug === "superadmin") {
        navigate("/superadmin", { replace: true });
      } else if (staffRoles.includes(roleSlug)) {
        navigate("/admin", { replace: true });
      } else if (roleSlug === "student") {
        navigate("/student", { replace: true });
      } else {
        localStorage.removeItem("aces_access_token");
        setError(
          "Your account role could not be verified. Please contact the administrator."
        );
      }
    } catch (err) {
      const validationErrors = err.response?.data?.errors;

      const firstValidationError = validationErrors
        ? Object.values(validationErrors).flat()[0]
        : null;

      setError(
        firstValidationError ||
          err.response?.data?.message ||
          err.message ||
          "Unable to sign in. Please try again."
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="login-page">
      <header className="login-header">
        <div className="login-brand">
          <img src={logo} alt="ACES Logo" />
          <h1>ALS Career System Evaluator</h1>
        </div>

        <button type="button" className="student-access-button">
          About us
        </button>
      </header>

      <main className="login-layout">
        <section className="login-sidebar">
          <div
            className="login-intro-panel"
            style={{
              backgroundImage: `linear-gradient(rgba(15, 100, 69, 0.88), rgba(13, 91, 59, 0.88)), url(${schoolBuilding})`,
              backgroundPosition: "center",
              backgroundSize: "cover",
            }}
          >
            <span className="panel-eyebrow">A PLACE TO BEGIN</span>

            <h2>
              Your Career.
              <br />
              Our guidance.
            </h2>

            <p>
              An assessment that can help us lead you
              <br className="desktop-break" />
              to a career that is fit for you.
            </p>
          </div>
        </section>

        <section className="login-form-panel">
          <div className="login-form-content">
            <h2>Welcome!</h2>

            <p className="login-subtitle">
              Sign in with your school-issued account.
            </p>

            <form onSubmit={handleSubmit}>
              <div className="form-group">
                <label htmlFor="lrn">Student LRN</label>

                <input
                  id="lrn"
                  type="text"
                  inputMode="numeric"
                  maxLength="12"
                  placeholder="Enter your LRN"
                  value={lrn}
                  onChange={(e) =>
                    setLrn(e.target.value.replace(/\D/g, ""))
                  }
                  required
                  disabled={loading}
                />

                <small>LRN on your school record.</small>
              </div>

              <div className="form-group password-group">
                <label htmlFor="password">Password</label>

                <div className="password-input-wrapper">
                  <input
                    id="password"
                    type={showPassword ? "text" : "password"}
                    placeholder="Enter your password"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    required
                    disabled={loading}
                  />

                  <button
                    type="button"
                    className="show-password-button"
                    onClick={() => setShowPassword(!showPassword)}
                    disabled={loading}
                  >
                    {showPassword ? "Hide" : "Show"}
                  </button>
                </div>

                <small>The Password provided for your account.</small>
              </div>

              {error && (
                <p role="alert" className="login-error">
                  {error}
                </p>
              )}

              <button
                type="submit"
                className="sign-in-button"
                disabled={loading}
              >
                {loading ? "Signing in..." : "Sign in"}
              </button>
            </form>

            <button
              type="button"
              className="forgot-password-button"
              onClick={() =>
                alert(
                  "Please contact your school administrator for password assistance."
                )
              }
            >
              Forgot password?
            </button>

            <div className="login-help-box">
              <h3>Trouble signing in?</h3>

              <p>
                Contact your school administrator for help with your LRN or
                password. Student accounts are registered by the school.
              </p>
            </div>
          </div>
        </section>
      </main>
    </div>
  );
}

export default Login;