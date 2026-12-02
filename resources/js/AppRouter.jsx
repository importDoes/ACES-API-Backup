import React from 'react';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import LandingPage from '../../Criss/LandingPage';
import ProcessingPage from '../../Criss/ProcessingPage';
import PersonalizedRoadmapPage from '../../Criss/PersonalizedRoadmapPage';
import AdminDashboardPage from '../../Criss/AdminDashboardPage';
import AdminRegistrationPage from '../../Criss/AdminRegistrationPage';

export default function AppRouter() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<LandingPage />} />
                <Route path="/processing" element={<ProcessingPage />} />
                <Route path="/roadmap" element={<PersonalizedRoadmapPage />} />
                <Route path="/admin" element={<AdminDashboardPage />} />
                <Route path="/admin/dashboard" element={<AdminDashboardPage />} />
                <Route path="/admin/register" element={<AdminRegistrationPage />} />
                <Route path="*" element={<Navigate to="/" replace />} />
            </Routes>
        </BrowserRouter>
    );
}
