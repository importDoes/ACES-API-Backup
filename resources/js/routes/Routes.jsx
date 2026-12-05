
import {
    BrowserRouter,
    Routes as RouterRoutes,
    Route,
    Navigate,
} from "react-router-dom";

// Public pages
import Home from "../pages/auth/Home";
import Login from "../pages/auth/Login";
import Register from "../pages/auth/Register";

// Student pages
import Assessment from "../pages/student/assessment/Assessment";

// Criss Student Pages
import LandingPage from "../pages/student/LandingPage";
import ProcessingPage from "../pages/student/ProcessingPage";
import PersonalizedRoadmapPage from "../pages/student/PersonalizedRoadmapPage";

// Criss Admin Pages
import AdminDashboardPage from "../pages/admin/AdminDashboardPage";
import AdminRegistrationPage from "../pages/admin/AdminRegistrationPage";

function Routes() {
    return (
        <BrowserRouter>
            <RouterRoutes>
                {/* Public routes */}
                <Route path="/" element={<Home />} />
                <Route path="/login" element={<Login />} />
                <Route path="/register" element={<Register />} />

                {/* Student routes */}
                <Route
                    path="/assessment"
                    element={<Assessment />}
                />
{/* Additional Student Pages */}
<Route path="/student" element={<LandingPage />} />
<Route path="/processing" element={<ProcessingPage />} />
<Route path="/roadmap" element={<PersonalizedRoadmapPage />} />

{/* Admin pages */}
<Route path="/admin" element={<AdminDashboardPage />} />
<Route path="/admin/register" element={<AdminRegistrationPage />} />

                {/* Unknown routes */}
                <Route
                    path="*"
                    element={<Navigate to="/" replace />}
                />
            </RouterRoutes>
        </BrowserRouter>
    );
}

export default Routes;
