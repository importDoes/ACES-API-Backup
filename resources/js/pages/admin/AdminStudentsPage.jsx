import React, { useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { GraduationCap, CheckCircle2, ClipboardList, Search, X } from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

function formatDate(dateStr) {
    if (!dateStr) return '—';
    const parsed = new Date(dateStr);
    if (Number.isNaN(parsed.getTime())) return dateStr;
    return parsed.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

function formatAddress(address) {
    if (!address) return '—';
    const parts = [
        address.street,
        address.barangay,
        address.municipality,
        address.province,
        address.zip_code,
    ].filter(Boolean);
    return parts.length > 0 ? parts.join(', ') : '—';
}

export default function AdminStudentsPage() {
    const navigate = useNavigate();
    const [students, setStudents] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [searchQuery, setSearchQuery] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [selectedStudent, setSelectedStudent] = useState(null);

    useEffect(() => {
        let active = true;

        async function loadStudents() {
            try {
                setLoading(true);
                setError(null);
                const [learnersRes, sessionsRes] = await Promise.all([
                    api.get('/learners'),
                    api.get('/route-assessment/sessions'),
                ]);
                if (!active) return;

                const learnersList = Array.isArray(learnersRes.data?.data?.data)
                    ? learnersRes.data.data.data
                    : [];
                const sessionList = Array.isArray(sessionsRes.data?.data?.data)
                    ? sessionsRes.data.data.data
                    : [];

                const latestByLearner = new Map();
                for (const s of sessionList) {
                    if (s.learner_id && !latestByLearner.has(s.learner_id)) {
                        latestByLearner.set(s.learner_id, s);
                    }
                }

                const mapped = learnersList.map((learner) => {
                    const details = learner.user?.user_details || {};
                    const session = latestByLearner.get(learner.id);
                    const evaluation = session?.evaluation;
                    const isDone = Boolean(evaluation);
                    const trackName =
                        evaluation?.recommended_route?.name ||
                        evaluation?.recommendations?.[0]?.recommendation_route?.name ||
                        null;
                    const completedAt =
                        evaluation?.evaluated_at ||
                        evaluation?.created_at ||
                        session?.updated_at ||
                        null;

                    return {
                        id: learner.id,
                        lrn: learner.lrn || learner.user?.lrn || '—',
                        name: details.name || `Learner #${learner.id}`,
                        email: details.email || '—',
                        age: details.age ?? '—',
                        gender: details.gender || '—',
                        birthdate: formatDate(details.birthdate),
                        contactNumber: details.contact_number || '—',
                        parentGuardianName: details.parent_guardian_name || '—',
                        guardianContactNumber: details.guardian_contact_number || '—',
                        address: details.address || null,
                        status: isDone ? 'Done' : 'Ongoing',
                        trackName,
                        completedAt: formatDate(completedAt),
                    };
                });

                setStudents(mapped);
            } catch (err) {
                if (!active) return;
                setError(err.response?.data?.message || 'Failed to load registered students.');
            } finally {
                if (active) setLoading(false);
            }
        }

        loadStudents();
        return () => {
            active = false;
        };
    }, []);

    useEffect(() => {
        if (selectedStudent) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
        return () => {
            document.body.style.overflow = '';
        };
    }, [selectedStudent]);

    const totalCount = students.length;
    const doneCount = students.filter((s) => s.status === 'Done').length;
    const ongoingCount = totalCount - doneCount;
    const donePercent = totalCount > 0 ? ((doneCount / totalCount) * 100).toFixed(1) : '0.0';
    const ongoingPercent = totalCount > 0 ? ((ongoingCount / totalCount) * 100).toFixed(1) : '0.0';

    const filteredStudents = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        return students.filter((s) => {
            const matchesSearch =
                !q ||
                s.name.toLowerCase().includes(q) ||
                String(s.lrn).toLowerCase().includes(q);
            const matchesStatus =
                statusFilter === 'all' ||
                (statusFilter === 'done' && s.status === 'Done') ||
                (statusFilter === 'ongoing' && s.status === 'Ongoing');
            return matchesSearch && matchesStatus;
        });
    }, [students, searchQuery, statusFilter]);

    return (
        <AdminLayout showFooter>
            {/* Top 3 Summary Cards */}
            <div className="mb-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Registered Students</span>
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                            <GraduationCap className="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">
                            {loading ? '...' : totalCount}
                        </span>
                    </div>
                </div>

                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Done</span>
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#ECFDF5] text-[#176444]">
                            <CheckCircle2 className="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">
                            {loading ? '...' : doneCount}
                        </span>
                        <span className="text-[11px] font-medium text-[#176444]">{donePercent}%</span>
                    </div>
                </div>

                <div className="rounded-xl border border-[#E2E4DC] bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-[#6B7280]">Ongoing</span>
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#FEF9C3] text-[#CA8A04]">
                            <ClipboardList className="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <div className="mt-4 flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight text-[#1A1A1A]">
                            {loading ? '...' : ongoingCount}
                        </span>
                        <span className="text-[11px] font-medium text-[#6B7280]">{ongoingPercent}%</span>
                    </div>
                </div>
            </div>

            {/* Search & Filter Bar */}
            <div className="mb-5 flex flex-col gap-3 rounded-2xl border border-[#E2E4DC] bg-white p-4 sm:flex-row sm:items-center">
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9CA3AF]" />
                    <input
                        type="text"
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                        placeholder="Search student name or 12-digit LRN..."
                        className="w-full rounded-full border border-[#DCE0D5] bg-white py-2 pl-10 pr-4 text-xs text-[#1A1A1A] placeholder:text-[#9CA3AF] focus:border-[#176444] focus:outline-none"
                    />
                </div>
                <select
                    value={statusFilter}
                    onChange={(e) => setStatusFilter(e.target.value)}
                    className="rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-medium text-[#374151] focus:border-[#176444] focus:outline-none"
                >
                    <option value="all">All Statuses</option>
                    <option value="done">Done</option>
                    <option value="ongoing">Ongoing</option>
                </select>
            </div>

            {/* Registered Student List Table */}
            <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                <div className="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-base font-bold text-[#1A1A1A]">
                            Registered Student List
                        </h2>
                        <p className="mt-0.5 text-xs text-[#6B7280]">
                            Click any row to open the student&apos;s details and assessment status
                        </p>
                    </div>
                    <span className="text-xs font-medium text-[#6B7280]">
                        Showing {filteredStudents.length} learners
                    </span>
                </div>

                {error && (
                    <div className="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-700">
                        {error}
                    </div>
                )}

                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left">
                        <thead>
                            <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                <th className="pb-3 pr-4">STUDENT NAME</th>
                                <th className="pb-3 px-3">LRN</th>
                                <th className="pb-3 px-3">EMAIL</th>
                                <th className="pb-3 pl-3 text-right">DETAILS</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#F1F3EE] text-xs">
                            {loading ? (
                                <tr>
                                    <td colSpan={4} className="py-6 text-center text-xs text-[#6B7280]">
                                        Loading students...
                                    </td>
                                </tr>
                            ) : filteredStudents.length === 0 ? (
                                <tr>
                                    <td colSpan={4} className="py-6 text-center text-xs text-[#6B7280]">
                                        No registered students found.
                                    </td>
                                </tr>
                            ) : (
                                filteredStudents.map((student) => (
                                    <tr
                                        key={student.id}
                                        onClick={() => setSelectedStudent(student)}
                                        className="cursor-pointer hover:bg-[#FAFBF8] transition-colors"
                                    >
                                        <td className="py-3.5 pr-4 font-semibold text-[#1A1A1A]">
                                            {student.name}
                                        </td>
                                        <td className="py-3.5 px-3 font-mono text-[11px] text-[#6B7280]">
                                            {student.lrn}
                                        </td>
                                        <td className="py-3.5 px-3 text-[#6B7280]">
                                            {student.email}
                                        </td>
                                        <td className="py-3.5 pl-3 text-right">
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    setSelectedStudent(student);
                                                }}
                                                className="rounded-full border border-[#DCE0D5] bg-white px-3.5 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] hover:text-[#176444] transition-colors cursor-pointer"
                                            >
                                                View Info
                                            </button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* View Info Modal */}
            {selectedStudent && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                    onClick={() => setSelectedStudent(null)}
                >
                    <div
                        className="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        {/* Modal Header */}
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                                    STUDENT RECORD
                                </p>
                                <h3 className="mt-1 text-xl font-bold text-[#1A1A1A]">
                                    {selectedStudent.name}
                                </h3>
                                <p className="mt-0.5 font-mono text-xs text-[#6B7280]">
                                    LRN: {selectedStudent.lrn}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSelectedStudent(null)}
                                aria-label="Close modal"
                                className="flex h-8 w-8 items-center justify-center rounded-full border border-[#E5E7EB] text-[#6B7280] hover:bg-[#F3F4EF] hover:text-[#1A1A1A] transition-colors cursor-pointer"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <hr className="my-4 border-[#E5E7EB]" />

                        {/* Personal & Contact Details Card */}
                        <div className="rounded-2xl border border-[#E5E7EB] bg-[#FAFBF8] p-5">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        FULL NAME
                                    </p>
                                    <p className="mt-0.5 text-xs font-semibold text-[#1A1A1A]">
                                        {selectedStudent.name}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        EMAIL
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#1A1A1A]">
                                        {selectedStudent.email}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        BIRTHDATE
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#1A1A1A]">
                                        {selectedStudent.birthdate}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        GENDER
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#1A1A1A]">
                                        {selectedStudent.gender}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        AGE / CONTACT NUMBER
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#1A1A1A]">
                                        {selectedStudent.age} · {selectedStudent.contactNumber}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        ASSESSMENT STATUS
                                    </p>
                                    <div className="mt-1">
                                        {selectedStudent.status === 'Done' ? (
                                            <span className="inline-flex items-center rounded-full bg-[#176444] px-3 py-0.5 text-[11px] font-medium text-white">
                                                Done
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center rounded-full border border-[#E5E7EB] bg-[#F3F4F6] px-3 py-0.5 text-[11px] font-medium text-[#374151]">
                                                Ongoing
                                            </span>
                                        )}
                                    </div>
                                </div>
                                <div className="sm:col-span-2">
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        ADDRESS
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#1A1A1A]">
                                        {formatAddress(selectedStudent.address)}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        PARENT / GUARDIAN
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#1A1A1A]">
                                        {selectedStudent.parentGuardianName}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        GUARDIAN CONTACT
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#1A1A1A]">
                                        {selectedStudent.guardianContactNumber}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {/* Assessment Result Card */}
                        <div className="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-[#E5E7EB] bg-[#FAFBF8] p-5">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    ASSESSMENT RESULT
                                </p>
                                <p className="mt-1 text-sm font-bold text-[#1A1A1A]">
                                    {selectedStudent.trackName || 'Pending Assessment'}
                                </p>
                                <p className="mt-0.5 text-xs text-[#6B7280]">
                                    {selectedStudent.status === 'Done'
                                        ? `Completed ${selectedStudent.completedAt}`
                                        : 'Not yet completed'}
                                </p>
                            </div>
                            {selectedStudent.status === 'Done' && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSelectedStudent(null);
                                        navigate('/roadmap');
                                    }}
                                    className="rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] transition-colors cursor-pointer"
                                >
                                    View Result
                                </button>
                            )}
                        </div>

                        <hr className="my-4 border-[#E5E7EB]" />

                        <div className="flex justify-end">
                            <button
                                type="button"
                                onClick={() => setSelectedStudent(null)}
                                className="rounded-full border border-[#DCE0D5] bg-white px-5 py-2 text-xs font-semibold text-[#1A1A1A] hover:bg-[#F3F4EF] transition-colors cursor-pointer"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
