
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
