import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import api from '../../services/api';

export default function ForcePasswordChangePage() {
    const navigate = useNavigate();
    const [currentPassword, setCurrentPassword] = useState('');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState('');

    async function handleSubmit(e) {
        e.preventDefault();
        setError('');
        setSubmitting(true);
        try {
            await api.post('/auth/change-password', {
                current_password: currentPassword,
                password,
                password_confirmation: passwordConfirmation,
            });
            const meRes = await api.get('/auth/me');
            const roleSlug = meRes.data?.data?.user_details?.role?.slug;
            if (roleSlug === 'superadmin') {
                navigate('/superadmin', { replace: true });
            } else if (roleSlug === 'teacher') {
                navigate('/teacher', { replace: true });
            } else if (roleSlug === 'admin') {
                navigate('/admin', { replace: true });
            } else {
                navigate('/student', { replace: true });
            }
        } catch (err) {
            const errors = err.response?.data?.errors;
            const firstErr = errors ? Object.values(errors).flat()[0] : null;
            setError(firstErr || err.response?.data?.message || 'Unable to update password.');
        } finally {
            setSubmitting(false);
        }
    }

    return (
        <div className="flex min-h-screen items-center justify-center bg-[#F3F4EF] p-6">
            <div className="w-full max-w-md rounded-2xl border border-[#E2E4DC] bg-white p-6 shadow-sm">
                <h1 className="text-xl font-bold text-[#1A1A1A]">Change Your Password</h1>
                <p className="mt-1 text-xs text-[#6B7280]">
                    For your security, you must set a new password before continuing.
                </p>

                {error && (
                    <div className="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                        {error}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="mt-5 space-y-4">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-[#4B5563]">Current Password</label>
                        <input
                            type="password"
                            required
                            value={currentPassword}
                            onChange={(e) => setCurrentPassword(e.target.value)}
                            className="w-full rounded-lg border border-[#DCE0D5] px-3 py-2 text-xs"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-[#4B5563]">New Password</label>
                        <input
                            type="password"
                            required
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            className="w-full rounded-lg border border-[#DCE0D5] px-3 py-2 text-xs"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-[#4B5563]">Confirm New Password</label>
                        <input
                            type="password"
                            required
                            value={passwordConfirmation}
                            onChange={(e) => setPasswordConfirmation(e.target.value)}
                            className="w-full rounded-lg border border-[#DCE0D5] px-3 py-2 text-xs"
                        />
                    </div>
                    <button
                        type="submit"
                        disabled={submitting}
                        className="w-full rounded-full bg-[#176444] py-2.5 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer disabled:opacity-50"
                    >
                        {submitting ? 'Updating...' : 'Update Password'}
                    </button>
                </form>
            </div>
        </div>
    );
}
