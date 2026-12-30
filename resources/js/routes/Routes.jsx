import { Suspense, lazy } from "react";
import {
    BrowserRouter,
    Routes as RouterRoutes,
    Route,
    Navigate,
} from "react-router-dom";

// Public pages
import Login from "../pages/auth/Login";
const ForcePasswordChangePage = lazy(() => import("../pages/auth/ForcePasswordChangePage"));
const Register = lazy(() => import("../pages/auth/Register"));

// Student pages
const Assessment = lazy(() => import("../pages/student/assessment/Assessment"));
const PersonalizedRoadmapPage = lazy(() => import("../pages/student/PersonalizedRoadmapPage"));
const LandingPage = lazy(() => import("../pages/student/LandingPage"));

// Admin & Teacher pages
const AdminDashboardPage = lazy(() => import("../pages/admin/AdminDashboardPage"));
const AdminRegistrationPage = lazy(() => import("../pages/admin/AdminRegistrationPage"));
const AdminSectionsPage = lazy(() => import("../pages/admin/AdminSectionsPage"));
const AdminStudentsPage = lazy(() => import("../pages/admin/AdminStudentsPage"));
const TeacherDashboardPage = lazy(() => import("../pages/teacher/TeacherDashboardPage"));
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
            <Suspense
                fallback={
                    <div className="flex min-h-screen items-center justify-center bg-[#F3F4EF] text-xs font-medium text-[#4B5563]">
                        Loading ACES...
                    </div>
                }
            >
                <RouterRoutes>
                {/* Public routes */}
                <Route path="/" element={<Navigate to="/login" replace />} />
                <Route path="/login" element={<Login />} />
                <Route path="/force-password-change" element={<ForcePasswordChangePage />} />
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
                <Route
                    path="/admin/sections"
                    element={
                        <ProtectedAdminRoute>
                            <AdminSectionsPage />
                        </ProtectedAdminRoute>
                    }
                />
                <Route
                    path="/teacher"
                    element={
                        <ProtectedAdminRoute>
                            <TeacherDashboardPage />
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
            </Suspense>
        </BrowserRouter>
    );
}

export default Routes;
