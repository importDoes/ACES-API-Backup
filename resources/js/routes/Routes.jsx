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
import PersonalizedRoadmapPage from "../pages/student/PersonalizedRoadmapPage";
import LandingPage from "../pages/student/LandingPage";

// Admin pages
import AdminDashboardPage from "../pages/admin/AdminDashboardPage";
import AdminRegistrationPage from "../pages/admin/AdminRegistrationPage";
import AdminStudentsPage from "../pages/admin/AdminStudentsPage";
import ProtectedAdminRoute from "../components/ProtectedAdminRoute";

function Routes() {
    return (
        <BrowserRouter>
            <RouterRoutes>
                {/* Public routes */}
                <Route path="/" element={<Home />} />
                <Route path="/login" element={<Login />} />
                <Route path="/register" element={<Register />} />

                {/* Student routes */}
                <Route path="/student" element={<LandingPage />} />
                <Route path="/assessment" element={<Assessment />} />
                <Route path="/roadmap" element={<PersonalizedRoadmapPage />} />

                {/* Admin routes */}
                <Route
                    path="/admin"
                    element={
                        <ProtectedAdminRoute>
                            <AdminDashboardPage />
                        </ProtectedAdminRoute>
                    }
                />
                <Route
                    path="/admin/register"
                    element={
                        <ProtectedAdminRoute>
                            <AdminRegistrationPage />
                        </ProtectedAdminRoute>
                    }
                />
                <Route
                    path="/admin/students"
                    element={
                        <ProtectedAdminRoute>
                            <AdminStudentsPage />
                        </ProtectedAdminRoute>
                    }
                />

                {/* Unknown routes */}
                <Route path="*" element={<Navigate to="/" replace />} />
            </RouterRoutes>
        </BrowserRouter>
    );
}

export default Routes;
