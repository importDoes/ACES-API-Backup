import React, { useCallback, useEffect, useState } from 'react';
import {
    Search,
    UserPlus,
    Pencil,
    Power,
    X,
    ChevronLeft,
    ChevronRight,
} from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

const EMPTY_CREATE_FORM = {
    lrn: '',
    email: '',
    password: '',
    role_id: '',
    name: '',
    gender: 'Male',
    birthdate: '2000-01-01',
    contact_number: '',
};

export default function SuperadminUsersPage() {
    const [users, setUsers] = useState([]);
    const [roles, setRoles] = useState([]);
    const [currentUserId, setCurrentUserId] = useState(null);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [page, setPage] = useState(1);

    const [search, setSearch] = useState('');
    const [roleFilter, setRoleFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState('');

    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [notice, setNotice] = useState(null);

    const [showCreateModal, setShowCreateModal] = useState(false);
    const [createForm, setCreateForm] = useState(EMPTY_CREATE_FORM);
    const [createSubmitting, setCreateSubmitting] = useState(false);
    const [createError, setCreateError] = useState(null);

    const [editingUser, setEditingUser] = useState(null);
    const [editForm, setEditForm] = useState({});
    const [editSubmitting, setEditSubmitting] = useState(false);
    const [editError, setEditError] = useState(null);

    const [togglingId, setTogglingId] = useState(null);

    const loadInitialMeta = useCallback(async () => {
        try {
            const [meRes, rolesRes] = await Promise.all([
                api.get('/auth/me'),
                api.get('/superadmin/roles'),
            ]);
            setCurrentUserId(meRes.data?.data?.id ?? null);
            const roleList = Array.isArray(rolesRes.data?.data) ? rolesRes.data.data : [];
            setRoles(roleList);
            setCreateForm((prev) => ({
                ...prev,
                role_id: prev.role_id || (roleList[0]?.id ? String(roleList[0].id) : ''),
            }));
        } catch {
            // Handled by user fetch error banner if needed
        }
    }, []);

    const loadUsers = useCallback(async () => {
        try {
            setLoading(true);
            setError(null);
            const params = { page, per_page: 15 };
            if (search.trim()) params.search = search.trim();
            if (roleFilter) params.role = roleFilter;
            if (statusFilter) params.status = statusFilter;

            const res = await api.get('/superadmin/users', { params });
            const paged = res.data?.data;
            setUsers(Array.isArray(paged?.data) ? paged.data : []);
            setPagination({
                current_page: paged?.current_page ?? 1,
                last_page: paged?.last_page ?? 1,
                total: paged?.total ?? 0,
            });
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to load users.');
        } finally {
            setLoading(false);
        }
    }, [page, search, roleFilter, statusFilter]);

    useEffect(() => {
        loadInitialMeta();
    }, [loadInitialMeta]);

    useEffect(() => {
        loadUsers();
    }, [loadUsers]);

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        setPage(1);
        loadUsers();
    };

    const handleCreateUser = async (e) => {
        e.preventDefault();
        setCreateError(null);
        try {
            setCreateSubmitting(true);
            await api.post('/superadmin/users', {
                ...createForm,
                role_id: Number(createForm.role_id),
                email: createForm.email.trim() || null,
            });
            setShowCreateModal(false);
            setCreateForm({
                ...EMPTY_CREATE_FORM,
                role_id: roles[0]?.id ? String(roles[0].id) : '',
            });
            setNotice('User account created successfully.');
            loadUsers();
        } catch (err) {
            const validationErrors = err.response?.data?.errors;
            const firstErr = validationErrors ? Object.values(validationErrors).flat()[0] : null;
            setCreateError(firstErr || err.response?.data?.message || 'Failed to create user.');
        } finally {
            setCreateSubmitting(false);
        }
    };

    const openEditModal = (user) => {
        const details = user.user_details || {};
        setEditingUser(user);
        setEditError(null);
        setEditForm({
            lrn: user.lrn || '',
            email: user.email || details.email || '',
            password: '',
            role_id: details.role_id ? String(details.role_id) : '',
            name: details.name || '',
            gender: details.gender || 'Male',
            birthdate: details.birthdate || '2000-01-01',
            contact_number: details.contact_number || '',
        });
    };

    const handleUpdateUser = async (e) => {
        e.preventDefault();
        if (!editingUser) return;
        setEditError(null);

        try {
            setEditSubmitting(true);
            const payload = {
                lrn: editForm.lrn,
                email: editForm.email.trim() || null,
                role_id: editForm.role_id ? Number(editForm.role_id) : undefined,
                name: editForm.name,
                gender: editForm.gender,
                birthdate: editForm.birthdate,
                contact_number: editForm.contact_number,
            };
            if (editForm.password.trim()) {
                payload.password = editForm.password.trim();
            }

            await api.put(`/superadmin/users/${editingUser.id}`, payload);
            setEditingUser(null);
            setNotice('User account updated successfully.');
            loadUsers();
        } catch (err) {
            const validationErrors = err.response?.data?.errors;
            const firstErr = validationErrors ? Object.values(validationErrors).flat()[0] : null;
            setEditError(firstErr || err.response?.data?.message || 'Failed to update user.');
        } finally {
            setEditSubmitting(false);
        }
    };

    const handleToggleStatus = async (user) => {
        setError(null);
        setNotice(null);
        try {
            setTogglingId(user.id);
            const nextActive = !(user.is_active ?? true);
            const res = await api.patch(`/superadmin/users/${user.id}/status`, {
                is_active: nextActive,
            });
            setNotice(res.data?.message || 'Account status updated.');
            loadUsers();
        } catch (err) {
            setError(err.response?.data?.message || 'Could not update account status.');
        } finally {
            setTogglingId(null);
        }
    };

    return (
        <AdminLayout showFooter>
            {/* Header */}
            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                        SUPERADMIN &nbsp;/&nbsp; USERS &amp; ACCOUNTS
                    </p>
                    <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                        User Management
                    </h1>
                    <p className="mt-1 text-xs text-[#6B7280]">
                        Create accounts, assign roles, reset passwords, and activate or deactivate users.
                    </p>
                </div>

                <button
                    type="button"
                    onClick={() => {
                        setCreateError(null);
                        setShowCreateModal(true);
                    }}
                    className="inline-flex items-center gap-2 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] transition-colors cursor-pointer"
                >
                    <UserPlus className="h-3.5 w-3.5" />
                    Create User
                </button>
            </div>

            {notice && (
                <div className="mb-4 flex items-center justify-between rounded-xl border border-[#BBF7D0] bg-[#ECFDF5] px-4 py-2.5 text-xs font-medium text-[#176444]">
                    <span>{notice}</span>
                    <button type="button" onClick={() => setNotice(null)} className="cursor-pointer">
                        <X className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}

            {error && (
                <div className="mb-4 flex items-center justify-between rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-700">
                    <span>{error}</span>
                    <button type="button" onClick={() => setError(null)} className="cursor-pointer">
                        <X className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}

            {/* Search & Filter Bar */}
            <form
                onSubmit={handleSearchSubmit}
                className="mb-5 flex flex-col gap-3 rounded-2xl border border-[#E2E4DC] bg-white p-4 sm:flex-row sm:items-center"
            >
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9CA3AF]" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            setPage(1);
                        }}
                        placeholder="Search by name, 12-digit LRN, or email..."
                        className="w-full rounded-full border border-[#DCE0D5] bg-white py-2 pl-10 pr-4 text-xs text-[#1A1A1A] placeholder:text-[#9CA3AF] focus:border-[#176444] focus:outline-none"
                    />
                </div>

                <select
                    value={roleFilter}
                    onChange={(e) => {
                        setRoleFilter(e.target.value);
                        setPage(1);
                    }}
                    className="rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-medium text-[#374151] focus:border-[#176444] focus:outline-none"
                >
                    <option value="">All Roles</option>
                    {roles.map((r) => (
                        <option key={r.id} value={r.slug}>
                            {r.name}
                        </option>
                    ))}
                </select>

                <select
                    value={statusFilter}
                    onChange={(e) => {
                        setStatusFilter(e.target.value);
                        setPage(1);
                    }}
                    className="rounded-full border border-[#DCE0D5] bg-white px-4 py-2 text-xs font-medium text-[#374151] focus:border-[#176444] focus:outline-none"
                >
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </form>

            {/* Users Table */}
            <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                <div className="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-base font-bold text-[#1A1A1A]">System Users</h2>
                        <p className="mt-0.5 text-xs text-[#6B7280]">
                            Showing {users.length} of {pagination.total} accounts
                        </p>
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left">
                        <thead>
                            <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                <th className="pb-3 pr-4">NAME</th>
                                <th className="pb-3 px-3">LRN</th>
                                <th className="pb-3 px-3">EMAIL</th>
                                <th className="pb-3 px-3">ROLE</th>
                                <th className="pb-3 px-3">STATUS</th>
                                <th className="pb-3 pl-3 text-right">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#F1F3EE] text-xs">
                            {loading ? (
                                <tr>
                                    <td colSpan={6} className="py-6 text-center text-xs text-[#6B7280]">
                                        Loading users...
                                    </td>
                                </tr>
                            ) : users.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="py-6 text-center text-xs text-[#6B7280]">
                                        No users match your filters.
                                    </td>
                                </tr>
                            ) : (
                                users.map((user) => {
                                    const details = user.user_details || {};
                                    const role = details.role;
                                    const isActive = user.is_active !== false;
                                    const isSelf = currentUserId === user.id;

                                    return (
                                        <tr key={user.id} className="hover:bg-[#FAFBF8] transition-colors">
                                            <td className="py-3.5 pr-4 font-semibold text-[#1A1A1A]">
                                                {details.name || `User #${user.id}`}
                                                {isSelf && (
                                                    <span className="ml-2 rounded-full bg-[#FEF9C3] px-2 py-0.5 text-[10px] font-semibold text-[#854D0E]">
                                                        You
                                                    </span>
                                                )}
                                            </td>
                                            <td className="py-3.5 px-3 font-mono text-[11px] text-[#6B7280]">
                                                {user.lrn}
                                            </td>
                                            <td className="py-3.5 px-3 text-[#6B7280]">
                                                {user.email || details.email || '—'}
                                            </td>
                                            <td className="py-3.5 px-3">
                                                <span className="inline-flex items-center rounded-full border border-[#DCE0D5] bg-[#FAFBF8] px-2.5 py-0.5 text-[11px] font-medium text-[#374151]">
                                                    {role?.name || 'Unassigned'}
                                                </span>
                                            </td>
                                            <td className="py-3.5 px-3">
                                                {isActive ? (
                                                    <span className="inline-flex items-center rounded-full bg-[#176444] px-3 py-0.5 text-[11px] font-medium text-white">
                                                        Active
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center rounded-full border border-[#E5E7EB] bg-[#F3F4F6] px-3 py-0.5 text-[11px] font-medium text-[#6B7280]">
                                                        Inactive
                                                    </span>
                                                )}
                                            </td>
                                            <td className="py-3.5 pl-3 text-right">
                                                <div className="inline-flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditModal(user)}
                                                        className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] bg-white px-3 py-1 text-[11px] font-medium text-[#374151] hover:border-[#176444] hover:text-[#176444] transition-colors cursor-pointer"
                                                    >
                                                        <Pencil className="h-3 w-3" />
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        disabled={togglingId === user.id}
                                                        onClick={() => handleToggleStatus(user)}
                                                        className={`inline-flex items-center gap-1 rounded-full border px-3 py-1 text-[11px] font-medium transition-colors cursor-pointer disabled:opacity-50 ${
                                                            isActive
                                                                ? 'border-red-200 bg-white text-red-700 hover:bg-red-50'
                                                                : 'border-[#DCE0D5] bg-white text-[#176444] hover:border-[#176444]'
                                                        }`}
                                                    >
                                                        <Power className="h-3 w-3" />
                                                        {isActive ? 'Deactivate' : 'Activate'}
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Pagination */}
                {pagination.last_page > 1 && (
                    <div className="mt-5 flex items-center justify-between border-t border-[#E5E7EB] pt-4 text-xs text-[#6B7280]">
                        <span>
                            Page {pagination.current_page} of {pagination.last_page}
                        </span>
                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                disabled={page <= 1}
                                onClick={() => setPage((p) => Math.max(1, p - 1))}
                                className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] bg-white px-3 py-1.5 text-xs font-medium text-[#374151] hover:border-[#176444] disabled:opacity-40 cursor-pointer"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                                Prev
                            </button>
                            <button
                                type="button"
                                disabled={page >= pagination.last_page}
                                onClick={() => setPage((p) => Math.min(pagination.last_page, p + 1))}
                                className="inline-flex items-center gap-1 rounded-full border border-[#DCE0D5] bg-white px-3 py-1.5 text-xs font-medium text-[#374151] hover:border-[#176444] disabled:opacity-40 cursor-pointer"
                            >
                                Next
                                <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                )}
            </div>

            {/* Create User Modal */}
            {showCreateModal && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                    onClick={() => setShowCreateModal(false)}
                >
                    <div
                        className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                                    NEW ACCOUNT
                                </p>
                                <h3 className="mt-1 text-xl font-bold text-[#1A1A1A]">
                                    Create User Account
                                </h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setShowCreateModal(false)}
                                className="flex h-8 w-8 items-center justify-center rounded-full border border-[#E5E7EB] text-[#6B7280] hover:bg-[#F3F4EF] cursor-pointer"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <hr className="my-4 border-[#E5E7EB]" />

                        {createError && (
                            <div className="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                {createError}
                            </div>
                        )}

                        <form onSubmit={handleCreateUser} className="space-y-3.5 text-xs">
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        12-Digit LRN *
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        maxLength={12}
                                        value={createForm.lrn}
                                        onChange={(e) => setCreateForm({ ...createForm, lrn: e.target.value })}
                                        placeholder="e.g. 999999999901"
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Role *
                                    </label>
                                    <select
                                        required
                                        value={createForm.role_id}
                                        onChange={(e) => setCreateForm({ ...createForm, role_id: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] bg-white px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    >
                                        {roles.map((r) => (
                                            <option key={r.id} value={r.id}>
                                                {r.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Full Name *
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={createForm.name}
                                        onChange={(e) => setCreateForm({ ...createForm, name: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Email
                                    </label>
                                    <input
                                        type="email"
                                        value={createForm.email}
                                        onChange={(e) => setCreateForm({ ...createForm, email: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Password (min 8 chars) *
                                    </label>
                                    <input
                                        type="password"
                                        required
                                        minLength={8}
                                        value={createForm.password}
                                        onChange={(e) => setCreateForm({ ...createForm, password: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Contact Number *
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={createForm.contact_number}
                                        onChange={(e) => setCreateForm({ ...createForm, contact_number: e.target.value })}
                                        placeholder="0917..."
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Gender *
                                    </label>
                                    <select
                                        value={createForm.gender}
                                        onChange={(e) => setCreateForm({ ...createForm, gender: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] bg-white px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    >
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Birthdate *
                                    </label>
                                    <input
                                        type="date"
                                        required
                                        value={createForm.birthdate}
                                        onChange={(e) => setCreateForm({ ...createForm, birthdate: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                            </div>

                            <hr className="my-4 border-[#E5E7EB]" />

                            <div className="flex justify-end gap-2">
                                <button
                                    type="button"
                                    onClick={() => setShowCreateModal(false)}
                                    className="rounded-full border border-[#DCE0D5] bg-white px-5 py-2 text-xs font-semibold text-[#1A1A1A] hover:bg-[#F3F4EF] cursor-pointer"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={createSubmitting}
                                    className="rounded-full bg-[#176444] px-5 py-2 text-xs font-semibold text-white hover:bg-[#135338] disabled:opacity-60 cursor-pointer"
                                >
                                    {createSubmitting ? 'Creating...' : 'Create Account'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Edit User Modal */}
            {editingUser && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                    onClick={() => setEditingUser(null)}
                >
                    <div
                        className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                                    EDIT ACCOUNT
                                </p>
                                <h3 className="mt-1 text-xl font-bold text-[#1A1A1A]">
                                    {editingUser.user_details?.name || editingUser.lrn}
                                </h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditingUser(null)}
                                className="flex h-8 w-8 items-center justify-center rounded-full border border-[#E5E7EB] text-[#6B7280] hover:bg-[#F3F4EF] cursor-pointer"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <hr className="my-4 border-[#E5E7EB]" />

                        {editError && (
                            <div className="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                {editError}
                            </div>
                        )}

                        <form onSubmit={handleUpdateUser} className="space-y-3.5 text-xs">
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        12-Digit LRN
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        maxLength={12}
                                        value={editForm.lrn}
                                        onChange={(e) => setEditForm({ ...editForm, lrn: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Role
                                    </label>
                                    <select
                                        value={editForm.role_id}
                                        onChange={(e) => setEditForm({ ...editForm, role_id: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] bg-white px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    >
                                        {roles.map((r) => (
                                            <option key={r.id} value={r.id}>
                                                {r.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Full Name
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={editForm.name}
                                        onChange={(e) => setEditForm({ ...editForm, name: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Email
                                    </label>
                                    <input
                                        type="email"
                                        value={editForm.email}
                                        onChange={(e) => setEditForm({ ...editForm, email: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Reset Password (optional)
                                    </label>
                                    <input
                                        type="password"
                                        minLength={8}
                                        placeholder="Leave blank to keep current"
                                        value={editForm.password}
                                        onChange={(e) => setEditForm({ ...editForm, password: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                        Contact Number
                                    </label>
                                    <input
                                        type="text"
                                        value={editForm.contact_number}
                                        onChange={(e) => setEditForm({ ...editForm, contact_number: e.target.value })}
                                        className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                    />
                                </div>
                            </div>

                            <hr className="my-4 border-[#E5E7EB]" />

                            <div className="flex justify-end gap-2">
                                <button
                                    type="button"
                                    onClick={() => setEditingUser(null)}
                                    className="rounded-full border border-[#DCE0D5] bg-white px-5 py-2 text-xs font-semibold text-[#1A1A1A] hover:bg-[#F3F4EF] cursor-pointer"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={editSubmitting}
                                    className="rounded-full bg-[#176444] px-5 py-2 text-xs font-semibold text-white hover:bg-[#135338] disabled:opacity-60 cursor-pointer"
                                >
                                    {editSubmitting ? 'Saving...' : 'Save Changes'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
