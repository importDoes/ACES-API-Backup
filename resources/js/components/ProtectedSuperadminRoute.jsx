import React, { useEffect, useState } from 'react';
import { Navigate } from 'react-router-dom';
import api from '../services/api';

const STAFF_ROLES = [
    'admin',
    'guidance',
    'als_coordinator',
    'teacher',
    'principal',
];

export default function ProtectedSuperadminRoute({ children }) {
    const token = localStorage.getItem('aces_access_token');
    const [status, setStatus] = useState(token ? 'checking' : 'unauthenticated');
    const [redirectTo, setRedirectTo] = useState('/login');

    useEffect(() => {
        if (!token) {
            setStatus('unauthenticated');
            return;
        }

        let active = true;

        async function verifySuperadmin() {
            try {
                const res = await api.get('/auth/me');
                if (!active) return;
                const roleSlug = res.data?.data?.user_details?.role?.slug;
                if (roleSlug === 'superadmin') {
                    setStatus('authorized');
                } else if (STAFF_ROLES.includes(roleSlug)) {
                    setRedirectTo('/admin');
                    setStatus('forbidden');
                } else if (roleSlug === 'student') {
                    setRedirectTo('/student');
                    setStatus('forbidden');
                } else {
                    setRedirectTo('/login');
                    setStatus('forbidden');
                }
            } catch {
                if (!active) return;
                localStorage.removeItem('aces_access_token');
                setStatus('unauthenticated');
            }
        }

        verifySuperadmin();

        return () => {
            active = false;
        };
    }, [token]);

    if (status === 'checking') {
        return (
            <div className="flex min-h-screen items-center justify-center bg-[#F3F4EF] text-xs font-medium text-[#4B5563]">
                Verifying superadmin access...
            </div>
        );
    }

    if (status === 'unauthenticated') {
        return <Navigate to="/login" replace />;
    }

    if (status === 'forbidden') {
        return <Navigate to={redirectTo} replace />;
    }

    return children;
}
