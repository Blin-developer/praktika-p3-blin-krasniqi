import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Archive, Plus, RotateCcw, Search } from 'lucide-react';
import { apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

const STATUS_BADGES = {
  potential: 'bg-amber-50 text-amber-700 border-amber-200',
  active: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  inactive: 'bg-slate-100 text-slate-600 border-slate-200',
};

const STATUS_LABELS = {
  potential: 'Potencial',
  active: 'Aktiv',
  inactive: 'Joaktiv',
};

export function ClientsPage() {
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'sales_manager']);

  const [clients, setClients] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [owners, setOwners] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [filters, setFilters] = useState({
    q: '',
    status: '',
    type: '',
    owner_id: '',
    archived: '',
    sort_by: 'created_at',
    sort_dir: 'desc',
    page: 1,
  });

  const [showCreate, setShowCreate] = useState(false);
  const [saving, setSaving] = useState(false);
  const [form, setForm] = useState({
    name: '',
    type: 'business',
    business_id: '',
    email: '',
    phone: '',
    city: '',
    status: 'potential',
    owner_id: '',
    notes: '',
    contact_name: '',
    contact_role: '',
    contact_email: '',
    contact_phone: '',
  });

  const loadClients = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams();
      Object.entries(filters).forEach(([key, val]) => {
        if (val !== '' && val !== null) params.set(key, String(val));
      });
      const data = await apiRequest(`/clients?${params.toString()}`);
      setClients(data.data || []);
      setMeta({
        current_page: data.current_page || 1,
        last_page: data.last_page || 1,
        total: data.total || 0,
      });
    } catch (err) {
      setError(err.message || 'Nuk u arrit të ngarkohen klientët.');
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadClients();
  }, [loadClients]);

  useEffect(() => {
    apiRequest('/clients/owners')
      .then((res) => setOwners(res.owners || []))
      .catch(() => {});
  }, []);

  const handleCreate = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    setSaving(true);
    try {
      const payload = {
        name: form.name,
        type: form.type,
        business_id: form.business_id || null,
        email: form.email || null,
        phone: form.phone || null,
        city: form.city || null,
        status: form.status,
        owner_id: form.owner_id ? Number(form.owner_id) : null,
        notes: form.notes || null,
      };
      if (form.contact_name.trim()) {
        payload.primary_contact = {
          name: form.contact_name.trim(),
          role: form.contact_role || null,
          email: form.contact_email || null,
          phone: form.contact_phone || null,
        };
      }
      await apiRequest('/clients', { method: 'POST', body: payload });
      setSuccess('Klienti u regjistrua me sukses.');
      setShowCreate(false);
      setForm({
        name: '',
        type: 'business',
        business_id: '',
        email: '',
        phone: '',
        city: '',
        status: 'potential',
        owner_id: '',
        notes: '',
        contact_name: '',
        contact_role: '',
        contact_email: '',
        contact_phone: '',
      });
      loadClients();
    } catch (err) {
      setError(err.message || 'Regjistrimi i klientit dështoi.');
    } finally {
      setSaving(false);
    }
  };

  const handleArchive = async (client) => {
    if (!window.confirm(`A jeni i sigurt që doni ta arkivoni klientin "${client.name}"?`)) {
      return;
    }
    setError('');
    setSuccess('');
    try {
      await apiRequest(`/clients/${client.id}`, { method: 'DELETE' });
      setSuccess(`Klienti "${client.name}" u arkivua.`);
      loadClients();
    } catch (err) {
      setError(err.message || 'Arkivimi dështoi.');
    }
  };

  const handleRestore = async (client) => {
    setError('');
    setSuccess('');
    try {
      await apiRequest(`/clients/${client.id}/restore`, { method: 'POST' });
      setSuccess(`Klienti "${client.name}" u rikthye.`);
      loadClients();
    } catch (err) {
      setError(err.message || 'Rikthimi dështoi.');
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Klientët (CRM)</h1>
          <p className="mt-1 text-sm text-slate-600">
            Menaxhimi i klientëve individë dhe bizneseve ({meta.total} gjithsej).
          </p>
        </div>
        {canWrite && (
          <button
            type="button"
            onClick={() => setShowCreate((prev) => !prev)}
            className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
          >
            <Plus className="h-4 w-4" />
            {showCreate ? 'Mbyll formularin' : 'Klient i ri'}
          </button>
        )}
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

      {/* Create Client Form */}
      {showCreate && canWrite && (
        <form
          onSubmit={handleCreate}
          className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs"
        >
          <h2 className="text-base font-semibold text-slate-900">Regjistro klient të ri</h2>
          <div className="grid gap-4 md:grid-cols-3">
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Emri / Kompania *</label>
              <input
                type="text"
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                required
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Lloji *</label>
              <select
                value={form.type}
                onChange={(e) => setForm({ ...form, type: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              >
                <option value="business">Biznes</option>
                <option value="individual">Individ</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Statusi</label>
              <select
                value={form.status}
                onChange={(e) => setForm({ ...form, status: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              >
                <option value="potential">Potencial</option>
                <option value="active">Aktiv</option>
                <option value="inactive">Joaktiv</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Nr. Biznesit (opsional)</label>
              <input
                type="text"
                value={form.business_id}
                onChange={(e) => setForm({ ...form, business_id: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Email</label>
              <input
                type="email"
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Telefon</label>
              <input
                type="text"
                value={form.phone}
                onChange={(e) => setForm({ ...form, phone: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Qyteti</label>
              <input
                type="text"
                value={form.city}
                onChange={(e) => setForm({ ...form, city: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">Përgjegjësi i brendshëm</label>
              <select
                value={form.owner_id}
                onChange={(e) => setForm({ ...form, owner_id: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              >
                <option value="">Vetvetiu (unë)</option>
                {owners.map((o) => (
                  <option key={o.id} value={o.id}>
                    {o.name}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className="border-t border-slate-100 pt-4">
            <h3 className="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">
              Kontakti kryesor (opsional)
            </h3>
            <div className="grid gap-3 md:grid-cols-4">
              <input
                type="text"
                placeholder="Emri i kontaktit"
                value={form.contact_name}
                onChange={(e) => setForm({ ...form, contact_name: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <input
                type="text"
                placeholder="Roli (p.sh. CEO)"
                value={form.contact_role}
                onChange={(e) => setForm({ ...form, contact_role: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <input
                type="email"
                placeholder="Email i kontaktit"
                value={form.contact_email}
                onChange={(e) => setForm({ ...form, contact_email: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <input
                type="text"
                placeholder="Telefoni i kontaktit"
                value={form.contact_phone}
                onChange={(e) => setForm({ ...form, contact_phone: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
          </div>

          <div className="flex justify-end gap-2">
            <button
              type="button"
              onClick={() => setShowCreate(false)}
              className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
              Anulo
            </button>
            <button
              type="submit"
              disabled={saving}
              className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
            >
              {saving ? 'Duke ruajtur...' : 'Ruaj klientin'}
            </button>
          </div>
        </form>
      )}

      {/* Search & Filters */}
      <div className="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-6">
        <div className="relative md:col-span-2">
          <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
          <input
            type="search"
            placeholder="Kërko emër, email, nr. biznesi..."
            value={filters.q}
            onChange={(e) => setFilters({ ...filters, q: e.target.value, page: 1 })}
            className="w-full rounded-lg border border-slate-300 py-2 pr-3 pl-9 text-sm"
          />
        </div>
        <select
          value={filters.status}
          onChange={(e) => setFilters({ ...filters, status: e.target.value, page: 1 })}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
          <option value="">Të gjitha statuset</option>
          <option value="potential">Potencial</option>
          <option value="active">Aktiv</option>
          <option value="inactive">Joaktiv</option>
        </select>
        <select
          value={filters.type}
          onChange={(e) => setFilters({ ...filters, type: e.target.value, page: 1 })}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
          <option value="">Të gjitha llojet</option>
          <option value="business">Biznes</option>
          <option value="individual">Individ</option>
        </select>
        <select
          value={filters.archived}
          onChange={(e) => setFilters({ ...filters, archived: e.target.value, page: 1 })}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
          <option value="">Vetëm aktivët</option>
          <option value="only">Vetëm të arkivuarit</option>
          <option value="with">Të gjithë (me arkiv)</option>
        </select>
        <select
          value={`${filters.sort_by}:${filters.sort_dir}`}
          onChange={(e) => {
            const [sort_by, sort_dir] = e.target.value.split(':');
            setFilters({ ...filters, sort_by, sort_dir, page: 1 });
          }}
          className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
          <option value="created_at:desc">Më të rinjtë</option>
          <option value="name:asc">Emri (A-Z)</option>
          <option value="name:desc">Emri (Z-A)</option>
          <option value="status:asc">Statusi</option>
        </select>
      </div>

      {/* Table */}
      <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead className="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Klienti</th>
              <th className="px-4 py-3">Lloji</th>
              <th className="px-4 py-3">Kontakti</th>
              <th className="px-4 py-3">Përgjegjësi</th>
              <th className="px-4 py-3">Statusi</th>
              <th className="px-4 py-3 text-right">Veprime</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-slate-500">
                  Duke ngarkuar klientët...
                </td>
              </tr>
            ) : clients.length === 0 ? (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-slate-500">
                  Nuk u gjet asnjë klient sipas filtrave.
                </td>
              </tr>
            ) : (
              clients.map((c) => (
                <tr key={c.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3">
                    <Link
                      to={`/clients/${c.id}`}
                      className="font-semibold text-indigo-700 hover:underline"
                    >
                      {c.name}
                    </Link>
                    {c.city && <p className="text-xs text-slate-500">{c.city}</p>}
                  </td>
                  <td className="px-4 py-3 text-slate-600">
                    {c.type === 'business' ? 'Biznes' : 'Individ'}
                  </td>
                  <td className="px-4 py-3 text-slate-600">
                    <div>{c.email || '—'}</div>
                    <div className="text-xs text-slate-400">
                      {c.contacts_count ?? 0} kontakte · {c.documents_count ?? 0} dok.
                    </div>
                  </td>
                  <td className="px-4 py-3 text-slate-600">{c.owner?.name || '—'}</td>
                  <td className="px-4 py-3">
                    <span
                      className={`inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium ${
                        STATUS_BADGES[c.status] || STATUS_BADGES.potential
                      }`}
                    >
                      {STATUS_LABELS[c.status] || c.status}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-right">
                    <div className="inline-flex items-center gap-2">
                      <Link
                        to={`/clients/${c.id}`}
                        className="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                      >
                        Hap profilin
                      </Link>
                      {canWrite && !c.archived_at && (
                        <button
                          type="button"
                          onClick={() => handleArchive(c)}
                          title="Arkivo"
                          className="rounded-md border border-slate-300 p-1 text-slate-600 hover:bg-red-50 hover:text-red-700"
                        >
                          <Archive className="h-3.5 w-3.5" />
                        </button>
                      )}
                      {canWrite && c.archived_at && (
                        <button
                          type="button"
                          onClick={() => handleRestore(c)}
                          title="Rikthe"
                          className="rounded-md border border-emerald-300 p-1 text-emerald-700 hover:bg-emerald-50"
                        >
                          <RotateCcw className="h-3.5 w-3.5" />
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {/* Pagination */}
      {meta.last_page > 1 && (
        <div className="flex items-center justify-between">
          <p className="text-xs text-slate-500">
            Faqja {meta.current_page} nga {meta.last_page}
          </p>
          <div className="flex gap-2">
            <button
              type="button"
              disabled={meta.current_page <= 1}
              onClick={() => setFilters({ ...filters, page: meta.current_page - 1 })}
              className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium disabled:opacity-50"
            >
              Prapa
            </button>
            <button
              type="button"
              disabled={meta.current_page >= meta.last_page}
              onClick={() => setFilters({ ...filters, page: meta.current_page + 1 })}
              className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium disabled:opacity-50"
            >
              Para
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
