import React, { useEffect, useState } from 'react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

export default function AdminSectionsPage() {
    const [sections, setSections] = useState([]);
    const [users, setUsers] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [success, setSuccess] = useState('');
    const [newSectionName, setNewSectionName] = useState('');
    const [newSchoolYear, setNewSchoolYear] = useState('');

    async function loadData() {
        try {
            setLoading(true);
            setError('');
            const [secRes, usersRes] = await Promise.all([
                api.get('/sections'),
                api.get('/user-details'),
            ]);
            setSections(Array.isArray(secRes.data?.data) ? secRes.data.data : []);
            setUsers(Array.isArray(usersRes.data?.data) ? usersRes.data.data : []);
        } catch (err) {
            setError(err.response?.data?.message || 'Unable to load sections.');
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => {
        loadData();
    }, []);

    const teachers = users.filter((u) => u.role?.slug === 'teacher');
    const students = users.filter((u) => u.role?.slug === 'student' && u.user?.learner?.id);

    async function handleCreateSection(e) {
        e.preventDefault();
        setError('');
        setSuccess('');
        try {
            await api.post('/sections', {
                name: newSectionName,
                school_year: newSchoolYear || null,
            });
            setNewSectionName('');
            setNewSchoolYear('');
            setSuccess('Section created.');
            await loadData();
        } catch (err) {
            setError(err.response?.data?.message || 'Unable to create section.');
        }
    }

    async function handleAssignAdviser(sectionId, adviserUserId) {
        if (!adviserUserId) return;
        setError('');
        setSuccess('');
        try {
            await api.post(`/sections/${sectionId}/adviser`, {
                adviser_user_id: Number(adviserUserId),
            });
            setSuccess('Adviser assigned.');
            await loadData();
        } catch (err) {
            setError(err.response?.data?.message || 'Unable to assign adviser.');
        }
    }

    async function handleAssignStudent(sectionId, learnerId) {
        if (!learnerId) return;
        setError('');
        setSuccess('');
        try {
            await api.post(`/sections/${sectionId}/students`, {
                learner_id: Number(learnerId),
            });
            setSuccess('Student assigned to section.');
            await loadData();
        } catch (err) {
            setError(err.response?.data?.message || 'Unable to assign student.');
        }
    }

    return (
        <AdminLayout>
            <div className="space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold text-[#1A1A1A]">Section & Advisory Management</h1>
                    <p className="text-xs text-[#6B7280]">Create sections and assign teacher advisers.</p>
                </div>

                {error && <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">{error}</div>}
                {success && <div className="rounded-xl border border-green-200 bg-green-50 p-3 text-xs text-green-700">{success}</div>}

                <form onSubmit={handleCreateSection} className="flex flex-wrap items-end gap-3 rounded-2xl border border-[#E2E4DC] bg-white p-5">
                    <div>
                        <label className="mb-1 block text-[11px] font-medium text-[#4B5563]">Section Name</label>
                        <input
                            type="text"
                            required
                            value={newSectionName}
                            onChange={(e) => setNewSectionName(e.target.value)}
                            placeholder="e.g. Grade 11 - Rizal"
                            className="rounded-lg border border-[#DCE0D5] px-3 py-2 text-xs"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-[11px] font-medium text-[#4B5563]">School Year</label>
                        <input
                            type="text"
                            value={newSchoolYear}
                            onChange={(e) => setNewSchoolYear(e.target.value)}
                            placeholder="2026-2027"
                            className="rounded-lg border border-[#DCE0D5] px-3 py-2 text-xs"
                        />
                    </div>
                    <button
                        type="submit"
                        className="rounded-full bg-[#176444] px-5 py-2 text-xs font-semibold text-white hover:bg-[#135338] cursor-pointer"
                    >
                        Create Section
                    </button>
                </form>

                {loading ? (
                    <p className="text-xs text-[#6B7280]">Loading sections...</p>
                ) : sections.length === 0 ? (
                    <p className="text-xs text-[#6B7280]">No sections created yet.</p>
                ) : (
                    <div className="space-y-4">
                        {sections.map((section) => (
                            <div key={section.id} className="rounded-2xl border border-[#E2E4DC] bg-white p-5">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h2 className="text-sm font-bold text-[#1A1A1A]">
                                            {section.name} {section.school_year ? `(${section.school_year})` : ''}
                                        </h2>
                                        <p className="text-xs text-[#6B7280]">
                                            Adviser: {section.adviser?.user_details?.name || 'Unassigned'} · Students: {(section.learners ?? []).length}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <select
                                            value={section.adviser_user_id || ''}
                                            onChange={(e) => handleAssignAdviser(section.id, e.target.value)}
                                            className="rounded-lg border border-[#DCE0D5] bg-white px-3 py-1.5 text-xs"
                                        >
                                            <option value="">Assign Adviser...</option>
                                            {teachers.map((t) => (
                                                <option key={t.user_id} value={t.user_id}>
                                                    {t.name}
                                                </option>
                                            ))}
                                        </select>
                                        <select
                                            defaultValue=""
                                            onChange={(e) => {
                                                handleAssignStudent(section.id, e.target.value);
                                                e.target.value = '';
                                            }}
                                            className="rounded-lg border border-[#DCE0D5] bg-white px-3 py-1.5 text-xs"
                                        >
                                            <option value="">Assign Student...</option>
                                            {students.map((s) => (
                                                <option key={s.user.learner.id} value={s.user.learner.id}>
                                                    {s.name} ({s.user.lrn})
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </AdminLayout>
    );
}
