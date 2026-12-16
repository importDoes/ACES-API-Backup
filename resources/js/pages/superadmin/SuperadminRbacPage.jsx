import React, { useCallback, useEffect, useState } from 'react';
import { Lock, Plus, Trash2, Save, X, ShieldCheck, KeyRound } from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

const PROTECTED_SUPERADMIN_ACTIONS = new Set([
    'manage_users',
    'manage_roles',
    'manage_permissions',
]);

export default function SuperadminRbacPage() {
    const [activeTab, setActiveTab] = useState('matrix');
    const [roles, setRoles] = useState([]);
    const [permissions, setPermissions] = useState([]);
    const [matrixDraft, setMatrixDraft] = useState({});
    const [savingRoleId, setSavingRoleId] = useState(null);

    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [notice, setNotice] = useState(null);

    const [roleForm, setRoleForm] = useState({ slug: '', name: '', description: '' });
    const [roleSubmitting, setRoleSubmitting] = useState(false);

    const [permForm, setPermForm] = useState({ action: '', description: '' });
    const [permSubmitting, setPermSubmitting] = useState(false);

    const loadMatrix = useCallback(async () => {
        try {
            setLoading(true);
            setError(null);
            const res = await api.get('/superadmin/permission-roles');
            const roleList = Array.isArray(res.data?.data?.roles) ? res.data.data.roles : [];
            const permList = Array.isArray(res.data?.data?.permissions) ? res.data.data.permissions : [];

            setRoles(roleList);
            setPermissions(permList);

            const draft = {};
            for (const r of roleList) {
                draft[r.id] = new Set((r.permissions || []).map((p) => p.id));
            }
            setMatrixDraft(draft);
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to load roles and permissions.');
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        loadMatrix();
    }, [loadMatrix]);

    const togglePermissionForRole = (role, permission) => {
        if (role.slug === 'superadmin' && PROTECTED_SUPERADMIN_ACTIONS.has(permission.action)) {
            return;
        }

        setMatrixDraft((prev) => {
            const nextSet = new Set(prev[role.id] || []);
            if (nextSet.has(permission.id)) {
                nextSet.delete(permission.id);
            } else {
                nextSet.add(permission.id);
            }
            return { ...prev, [role.id]: nextSet };
        });
    };

    const saveRolePermissions = async (role) => {
        setError(null);
        setNotice(null);
        try {
            setSavingRoleId(role.id);
            const permissionIds = Array.from(matrixDraft[role.id] || []);
            await api.put(`/superadmin/roles/${role.id}/permissions`, {
                permission_ids: permissionIds,
            });
            setNotice(`Permissions updated for "${role.name}".`);
            await loadMatrix();
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to save role permissions.');
        } finally {
            setSavingRoleId(null);
        }
    };

    const handleCreateRole = async (e) => {
        e.preventDefault();
        setError(null);
        setNotice(null);
        try {
            setRoleSubmitting(true);
            await api.post('/superadmin/roles', roleForm);
            setRoleForm({ slug: '', name: '', description: '' });
            setNotice('Role created successfully.');
            await loadMatrix();
        } catch (err) {
            const validationErrors = err.response?.data?.errors;
            const firstErr = validationErrors ? Object.values(validationErrors).flat()[0] : null;
            setError(firstErr || err.response?.data?.message || 'Failed to create role.');
        } finally {
            setRoleSubmitting(false);
        }
    };

    const handleDeleteRole = async (role) => {
        if (role.slug === 'superadmin') return;
        setError(null);
        setNotice(null);
        try {
            await api.delete(`/superadmin/roles/${role.id}`);
            setNotice(`Role "${role.name}" deleted.`);
            await loadMatrix();
        } catch (err) {
            setError(err.response?.data?.message || 'Could not delete role.');
        }
    };

    const handleCreatePermission = async (e) => {
        e.preventDefault();
        setError(null);
        setNotice(null);
        try {
            setPermSubmitting(true);
            await api.post('/superadmin/permissions', permForm);
            setPermForm({ action: '', description: '' });
            setNotice('Permission created successfully.');
            await loadMatrix();
        } catch (err) {
            const validationErrors = err.response?.data?.errors;
            const firstErr = validationErrors ? Object.values(validationErrors).flat()[0] : null;
            setError(firstErr || err.response?.data?.message || 'Failed to create permission.');
        } finally {
            setPermSubmitting(false);
        }
    };

    const handleDeletePermission = async (permission) => {
        setError(null);
        setNotice(null);
        try {
            await api.delete(`/superadmin/permissions/${permission.id}`);
            setNotice(`Permission "${permission.action}" deleted.`);
            await loadMatrix();
        } catch (err) {
            setError(err.response?.data?.message || 'Could not delete permission.');
        }
    };

    return (
        <AdminLayout showFooter>
            {/* Header */}
            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                        SUPERADMIN &nbsp;/&nbsp; ACCESS CONTROL
                    </p>
                    <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                        Roles &amp; Permissions
                    </h1>
                    <p className="mt-1 text-xs text-[#6B7280]">
                        Configure system roles, permission definitions, and the role-permission access matrix.
                    </p>
                </div>

                {/* Pill Tabs */}
                <div className="inline-flex rounded-full border border-[#E2E4DC] bg-white p-1">
                    {[
                        { id: 'matrix', label: 'Permission Matrix' },
                        { id: 'roles', label: 'Roles' },
                        { id: 'permissions', label: 'Permissions' },
                    ].map((tab) => (
                        <button
                            key={tab.id}
                            type="button"
                            onClick={() => setActiveTab(tab.id)}
                            className={`rounded-full px-4 py-1.5 text-xs font-semibold transition-colors cursor-pointer ${
                                activeTab === tab.id
                                    ? 'bg-[#176444] text-white'
                                    : 'text-[#6B7280] hover:text-[#1A1A1A]'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>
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

            {/* Matrix Tab */}
            {activeTab === 'matrix' && (
                <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-base font-bold text-[#1A1A1A]">
                                Role × Permission Matrix
                            </h2>
                            <p className="mt-0.5 text-xs text-[#6B7280]">
                                Core superadmin permissions (<code className="font-mono">manage_users</code>,{' '}
                                <code className="font-mono">manage_roles</code>,{' '}
                                <code className="font-mono">manage_permissions</code>) are locked to prevent accidental lockout.
                            </p>
                        </div>
                    </div>

                    {loading ? (
                        <p className="py-8 text-center text-xs text-[#6B7280]">Loading matrix...</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr className="border-b border-[#E5E7EB] text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                        <th className="pb-3 pr-4">PERMISSION</th>
                                        {roles.map((role) => (
                                            <th key={role.id} className="px-3 pb-3 text-center">
                                                <div className="inline-flex flex-col items-center gap-1">
                                                    <span className="text-[#1A1A1A]">{role.name}</span>
                                                    <button
                                                        type="button"
                                                        disabled={savingRoleId === role.id}
                                                        onClick={() => saveRolePermissions(role)}
                                                        className="inline-flex items-center gap-1 rounded-full bg-[#176444] px-2.5 py-0.5 text-[10px] font-semibold text-white hover:bg-[#135338] disabled:opacity-50 cursor-pointer"
                                                    >
                                                        <Save className="h-2.5 w-2.5" />
                                                        {savingRoleId === role.id ? 'Saving...' : 'Save'}
                                                    </button>
                                                </div>
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#F1F3EE]">
                                    {permissions.map((perm) => (
                                        <tr key={perm.id} className="hover:bg-[#FAFBF8]">
                                            <td className="py-3 pr-4">
                                                <p className="font-mono text-[11px] font-semibold text-[#1A1A1A]">
                                                    {perm.action}
                                                </p>
                                                {perm.description && (
                                                    <p className="text-[11px] text-[#6B7280]">{perm.description}</p>
                                                )}
                                            </td>
                                            {roles.map((role) => {
                                                const checked = matrixDraft[role.id]?.has(perm.id) ?? false;
                                                const locked =
                                                    role.slug === 'superadmin' &&
                                                    PROTECTED_SUPERADMIN_ACTIONS.has(perm.action);

                                                return (
                                                    <td key={role.id} className="px-3 py-3 text-center">
                                                        {locked ? (
                                                            <span
                                                                title="Protected superadmin permission"
                                                                className="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#FEF9C3] text-[#854D0E]"
                                                            >
                                                                <Lock className="h-3 w-3" />
                                                            </span>
                                                        ) : (
                                                            <input
                                                                type="checkbox"
                                                                checked={checked}
                                                                onChange={() => togglePermissionForRole(role, perm)}
                                                                className="h-4 w-4 rounded border-[#DCE0D5] accent-[#176444] cursor-pointer"
                                                            />
                                                        )}
                                                    </td>
                                                );
                                            })}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            )}

            {/* Roles Tab */}
            {activeTab === 'roles' && (
                <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-4 flex items-center gap-2">
                            <ShieldCheck className="h-4 w-4 text-[#176444]" />
                            <h2 className="text-base font-bold text-[#1A1A1A]">Add Role</h2>
                        </div>
                        <form onSubmit={handleCreateRole} className="space-y-3 text-xs">
                            <div>
                                <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                    Slug *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={roleForm.slug}
                                    onChange={(e) => setRoleForm({ ...roleForm, slug: e.target.value })}
                                    placeholder="e.g. auditor"
                                    className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                    Display Name *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={roleForm.name}
                                    onChange={(e) => setRoleForm({ ...roleForm, name: e.target.value })}
                                    placeholder="e.g. System Auditor"
                                    className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                    Description
                                </label>
                                <textarea
                                    rows={3}
                                    value={roleForm.description}
                                    onChange={(e) => setRoleForm({ ...roleForm, description: e.target.value })}
                                    className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={roleSubmitting}
                                className="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] disabled:opacity-60 cursor-pointer"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                {roleSubmitting ? 'Creating...' : 'Create Role'}
                            </button>
                        </form>
                    </div>

                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6 lg:col-span-2">
                        <h2 className="mb-4 text-base font-bold text-[#1A1A1A]">Existing Roles</h2>
                        <div className="divide-y divide-[#F1F3EE] text-xs">
                            {roles.map((role) => (
                                <div key={role.id} className="flex items-center justify-between gap-4 py-3.5">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <span className="font-semibold text-[#1A1A1A]">{role.name}</span>
                                            <span className="rounded-full bg-[#F3F4F6] px-2.5 py-0.5 font-mono text-[10px] text-[#374151]">
                                                {role.slug}
                                            </span>
                                            {role.slug === 'superadmin' && (
                                                <span className="inline-flex items-center gap-1 rounded-full bg-[#FEF9C3] px-2 py-0.5 text-[10px] font-semibold text-[#854D0E]">
                                                    <Lock className="h-2.5 w-2.5" />
                                                    Protected
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-0.5 text-[11px] text-[#6B7280]">
                                            {role.description || 'No description'}
                                        </p>
                                    </div>
                                    {role.slug !== 'superadmin' && (
                                        <button
                                            type="button"
                                            onClick={() => handleDeleteRole(role)}
                                            className="inline-flex items-center gap-1 rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                        >
                                            <Trash2 className="h-3 w-3" />
                                            Delete
                                        </button>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {/* Permissions Tab */}
            {activeTab === 'permissions' && (
                <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-4 flex items-center gap-2">
                            <KeyRound className="h-4 w-4 text-[#176444]" />
                            <h2 className="text-base font-bold text-[#1A1A1A]">Add Permission</h2>
                        </div>
                        <form onSubmit={handleCreatePermission} className="space-y-3 text-xs">
                            <div>
                                <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                    Action Key *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={permForm.action}
                                    onChange={(e) => setPermForm({ ...permForm, action: e.target.value })}
                                    placeholder="e.g. audit_ai_logs"
                                    className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 font-mono text-xs focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="mb-1 block text-[11px] font-semibold text-[#374151]">
                                    Description
                                </label>
                                <textarea
                                    rows={3}
                                    value={permForm.description}
                                    onChange={(e) => setPermForm({ ...permForm, description: e.target.value })}
                                    className="w-full rounded-xl border border-[#DCE0D5] px-3 py-2 text-xs focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={permSubmitting}
                                className="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#176444] px-4 py-2 text-xs font-semibold text-white hover:bg-[#135338] disabled:opacity-60 cursor-pointer"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                {permSubmitting ? 'Creating...' : 'Create Permission'}
                            </button>
                        </form>
                    </div>

                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6 lg:col-span-2">
                        <h2 className="mb-4 text-base font-bold text-[#1A1A1A]">
                            System Permissions ({permissions.length})
                        </h2>
                        <div className="divide-y divide-[#F1F3EE] text-xs">
                            {permissions.map((perm) => (
                                <div key={perm.id} className="flex items-center justify-between gap-4 py-3">
                                    <div>
                                        <p className="font-mono text-[11px] font-semibold text-[#1A1A1A]">
                                            {perm.action}
                                        </p>
                                        <p className="mt-0.5 text-[11px] text-[#6B7280]">
                                            {perm.description || 'No description'}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => handleDeletePermission(perm)}
                                        className="inline-flex items-center gap-1 rounded-full border border-red-200 px-3 py-1 text-[11px] font-medium text-red-700 hover:bg-red-50 cursor-pointer"
                                    >
                                        <Trash2 className="h-3 w-3" />
                                        Delete
                                    </button>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
