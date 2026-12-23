import { useCallback, useEffect, useState } from 'react';
import { apiRequest } from '../../api/client';

export function UsersPage() {
  const [users, setUsers] = useState([]);
  const [roles, setRoles] = useState([]);
  const [search, setSearch] = useState('');
  const [roleFilter, setRoleFilter] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [form, setForm] = useState({
    name: '',
    email: '',
    phone: '',
    password: '',
    role_id: '',
  });
  const [creating, setCreating] = useState(false);

  const fetchData = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams();
      if (search.trim()) params.set('q', search.trim());
      if (roleFilter) params.set('role', roleFilter);

      const [usersRes, rolesRes] = await Promise.all([
        apiRequest(`/users?${params.toString()}`),
        apiRequest('/roles'),
      ]);
      setUsers(usersRes.data || []);
      setRoles(rolesRes.roles || []);
      if (!form.role_id && rolesRes.roles?.length) {
        setForm((prev) => ({ ...prev, role_id: String(rolesRes.roles[0].id) }));
      }
    } catch (err) {
      setError(err.message || 'Nuk u arrit të ngarkohen përdoruesit.');
    } finally {
      setLoading(false);
    }
  }, [search, roleFilter, form.role_id]);

  useEffect(() => {
    fetchData();
  }, [fetchData]);

  const handleCreate = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    setCreating(true);
    try {
      await apiRequest('/users', {
        method: 'POST',
        body: {
          name: form.name,
          email: form.email,
          phone: form.phone || null,
          password: form.password,
          role_ids: [Number(form.role_id)],
        },
      });
      setSuccess('Përdoruesi u krijua me sukses.');
      setForm((prev) => ({ ...prev, name: '', email: '', phone: '', password: '' }));
      fetchData();
    } catch (err) {
      setError(err.message || 'Krijimi i përdoruesit dështoi.');
    } finally {
      setCreating(false);
    }
  };

  const toggleActive = async (targetUser) => {
    setError('');
    setSuccess('');
    try {
      await apiRequest(`/users/${targetUser.id}`, {
        method: 'PUT',
        body: { is_active: !targetUser.is_active },
      });
      setSuccess(`Statusi i ${targetUser.name} u përditësua.`);
      fetchData();
    } catch (err) {
      setError(err.message || 'Përditësimi i statusit dështoi.');
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">Përdoruesit &amp; Rolet</h1>
        <p className="mt-1 text-sm text-slate-600">
          Menaxhimi i llogarive dhe roleve (vetëm Administrator).
        </p>
      </div>

      {error && (
        <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
          {error}
        </div>
      )}
      {success && (
        <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
          {success}
        </div>
      )}

      {/* Create User Form */}
      <form
        onSubmit={handleCreate}
        className="grid gap-3 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-5"
      >
        <input
          type="text"
          placeholder="Emri i plotë"
          value={form.name}
          onChange={(e) => setForm({ ...form, name: e.target.value })}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
          required
        />
        <input
          type="email"
          placeholder="Email"
          value={form.email}
          onChange={(e) => setForm({ ...form, email: e.target.value })}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
          required
        />
        <input
          type="password"
          placeholder="Fjalëkalimi (min 8)"
          value={form.password}
          onChange={(e) => setForm({ ...form, password: e.target.value })}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
          minLength={8}
          required
        />
        <select
          value={form.role_id}
          onChange={(e) => setForm({ ...form, role_id: e.target.value })}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
          required
        >
          {roles.map((r) => (
            <option key={r.id} value={r.id}>
              {r.name}
            </option>
          ))}
        </select>
        <button
          type="submit"
          disabled={creating}
          className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
        >
          {creating ? 'Duke shtuar...' : 'Shto përdorues'}
        </button>
      </form>

      {/* Filters */}
      <div className="flex flex-wrap gap-3">
        <input
          type="search"
          placeholder="Kërko sipas emrit ose email-it..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
        />
        <select
          value={roleFilter}
          onChange={(e) => setRoleFilter(e.target.value)}
          className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
        >
          <option value="">Të gjitha rolet</option>
          {roles.map((r) => (
            <option key={r.id} value={r.slug}>
              {r.name}
            </option>
          ))}
        </select>
      </div>

      {/* Users Table */}
      <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead className="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Emri</th>
              <th className="px-4 py-3">Email</th>
              <th className="px-4 py-3">Rolet</th>
              <th className="px-4 py-3">Statusi</th>
              <th className="px-4 py-3 text-right">Veprime</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={5} className="px-4 py-6 text-center text-slate-500">
                  Duke ngarkuar përdoruesit...
                </td>
              </tr>
            ) : users.length === 0 ? (
              <tr>
                <td colSpan={5} className="px-4 py-6 text-center text-slate-500">
                  Nuk u gjet asnjë përdorues.
                </td>
              </tr>
            ) : (
              users.map((u) => (
                <tr key={u.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 font-medium text-slate-900">{u.name}</td>
                  <td className="px-4 py-3 text-slate-600">{u.email}</td>
                  <td className="px-4 py-3">
                    <div className="flex flex-wrap gap-1">
                      {u.roles?.map((r) => (
                        <span
                          key={r.id}
                          className="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700"
                        >
                          {r.name}
                        </span>
                      ))}
                    </div>
                  </td>
                  <td className="px-4 py-3">
                    <span
                      className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${
                        u.is_active
                          ? 'bg-emerald-50 text-emerald-700'
                          : 'bg-slate-100 text-slate-600'
                      }`}
                    >
                      {u.is_active ? 'Aktiv' : 'Joaktiv'}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-right">
                    <button
                      type="button"
                      onClick={() => toggleActive(u)}
                      className="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                    >
                      {u.is_active ? 'Çaktivizo' : 'Aktivizo'}
                    </button>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
