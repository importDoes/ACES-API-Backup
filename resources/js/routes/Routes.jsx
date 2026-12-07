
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
                    element={<Assessment />}p
                />

                <Route
                    path="/roadmap"
                    element={<PersonalizedRoadmapPage />}
                />

                {/* Unknown routes */}
                <Route
                    path="*"
                    element={<Navigate to="/" replace />}
                />

                <Route path="/" element={<Home />} />
                {/* <Route path="/" element={<Home />} /> */}
                    {/* <Route path="/login" element={<Login />} /> */}
                    {/* <Route path="/register" element={<Register />} /> */}

                    {/* Student Pages */}
                    <Route path="/landing" element={<LandingPage />} />
                    {/* <Route path="/assessment" element={<Assessment />} /> */}
                    {/* <Route path="/roadmap" element={<PersonalizedRoadmapPage />} /> */}

            </RouterRoutes>
        </BrowserRouter>
    );
}

export default Routes;
