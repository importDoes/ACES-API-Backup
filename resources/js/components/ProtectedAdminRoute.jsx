import React, { useEffect, useState } from 'react';
import { Navigate } from 'react-router-dom';
import api from '../services/api';

const STAFF_ROLES = [
    'superadmin',
    'admin',
    'guidance',
    'als_coordinator',
    'teacher',
    'principal',
];

export default function ProtectedAdminRoute({ children }) {
    const token = localStorage.getItem('aces_access_token');
    const [status, setStatus] = useState(token ? 'checking' : 'unauthenticated');

    useEffect(() => {
        if (!token) {
            setStatus('unauthenticated');
            return;
        }

        let active = true;

        async function verifyStaff() {
            try {
                const res = await api.get('/auth/me');
                if (!active) return;
                const roleSlug = res.data?.data?.user_details?.role?.slug;
                if (STAFF_ROLES.includes(roleSlug)) {
                    setStatus('authorized');
                } else {
                    setStatus('forbidden');
                }
            } catch {
                if (!active) return;
                localStorage.removeItem('aces_access_token');
                setStatus('unauthenticated');
            }
        }

        verifyStaff();

        return () => {
            active = false;
        };
    }, [token]);

    if (status === 'checking') {
        return (
            <div className="flex min-h-screen items-center justify-center bg-[#F3F4EF] text-xs font-medium text-[#4B5563]">
                Verifying access...
            </div>
        );
    }

    if (status === 'unauthenticated') {
        return <Navigate to="/login" replace />;
    }

    if (status === 'forbidden') {
        return <Navigate to="/student" replace />;
    }

    return children;
}
