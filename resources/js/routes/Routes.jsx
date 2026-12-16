import {
    BrowserRouter,
    Routes as RouterRoutes,
    Route,
    Navigate,
} from "react-router-dom";

// Public pages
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

// Superadmin pages
import SuperadminDashboardPage from "../pages/superadmin/SuperadminDashboardPage";
import SuperadminUsersPage from "../pages/superadmin/SuperadminUsersPage";
import SuperadminRbacPage from "../pages/superadmin/SuperadminRbacPage";
import SuperadminContentPage from "../pages/superadmin/SuperadminContentPage";
import SuperadminOversightPage from "../pages/superadmin/SuperadminOversightPage";
import SuperadminSystemPage from "../pages/superadmin/SuperadminSystemPage";
import ProtectedSuperadminRoute from "../components/ProtectedSuperadminRoute";

function Routes() {
    return (
        <BrowserRouter>
            <RouterRoutes>
                {/* Public routes */}
                <Route path="/" element={<Navigate to="/login" replace />} />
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

                {/* Superadmin routes */}
                <Route
                    path="/superadmin"
                    element={
                        <ProtectedSuperadminRoute>
                            <SuperadminDashboardPage />
                        </ProtectedSuperadminRoute>
                    }
                />
                <Route
                    path="/superadmin/users"
                    element={
                        <ProtectedSuperadminRoute>
                            <SuperadminUsersPage />
                        </ProtectedSuperadminRoute>
                    }
                />
                <Route
                    path="/superadmin/rbac"
                    element={
                        <ProtectedSuperadminRoute>
                            <SuperadminRbacPage />
                        </ProtectedSuperadminRoute>
                    }
                />
                <Route
                    path="/superadmin/content"
                    element={
                        <ProtectedSuperadminRoute>
                            <SuperadminContentPage />
                        </ProtectedSuperadminRoute>
                    }
                />
                <Route
                    path="/superadmin/oversight"
                    element={
                        <ProtectedSuperadminRoute>
                            <SuperadminOversightPage />
                        </ProtectedSuperadminRoute>
                    }
                />
                <Route
                    path="/superadmin/system"
                    element={
                        <ProtectedSuperadminRoute>
                            <SuperadminSystemPage />
                        </ProtectedSuperadminRoute>
                    }
                />

                {/* Unknown routes */}
                <Route path="*" element={<Navigate to="/" replace />} />
            </RouterRoutes>
        </BrowserRouter>
    );
}

export default Routes;
