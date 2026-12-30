import { useCallback, useEffect, useState } from 'react';
import { Download, Plus, Search, Upload } from 'lucide-react';
import { apiDownload, apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

const STATUS_STYLE = {
  draft: 'bg-slate-100 text-slate-700',
  active: 'bg-emerald-50 text-emerald-700',
  completed: 'bg-blue-50 text-blue-700',
  cancelled: 'bg-red-50 text-red-700',
};

export function ContractsPage() {
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'sales_manager']);

  const [contracts, setContracts] = useState([]);
  const [clients, setClients] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [filters, setFilters] = useState({ q: '', status: '', expiring_soon: false });
  const [showCreate, setShowCreate] = useState(false);

  const [form, setForm] = useState({
    client_id: '',
    title: '',
    start_date: new Date().toISOString().slice(0, 10),
    end_date: '',
    value: '0',
    services_summary: '',
    status: 'active',
    is_visible_to_client: true,
  });

  const loadContracts = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams();
      if (filters.q.trim()) params.set('q', filters.q.trim());
      if (filters.status) params.set('status', filters.status);
      if (filters.expiring_soon) params.set('expiring_soon', '1');

      const data = await apiRequest(`/contracts?${params.toString()}`);
      setContracts(data.data || []);
    } catch (err) {
      setError(err.message || 'Nuk u arrit të ngarkohen kontratat.');
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadContracts();
  }, [loadContracts]);

  useEffect(() => {
    apiRequest('/clients?per_page=50')
      .then((res) => setClients(res.data || []))
      .catch(() => {});
  }, []);

  const handleCreate = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    try {
      await apiRequest('/contracts', {
        method: 'POST',
        body: {
          ...form,
          client_id: Number(form.client_id),
          value: Number(form.value),
          end_date: form.end_date || null,
        },
      });
      setSuccess('Kontrata u krijua me sukses.');
      setShowCreate(false);
      loadContracts();
    } catch (err) {
      setError(err.message || 'Krijimi i kontratës dështoi.');
    }
  };

  const handleStatusChange = async (contractId, status) => {
    setError('');
    try {
      await apiRequest(`/contracts/${contractId}`, {
        method: 'PUT',
        body: { status },
      });
      loadContracts();
    } catch (err) {
      setError(err.message || 'Ndryshimi i statusit dështoi.');
    }
  };

  const handleUploadPdf = async (contractId, file) => {
    if (!file) return;
    setError('');
    setSuccess('');
    try {
      const fd = new FormData();
      fd.append('file', file);
      await apiRequest(`/contracts/${contractId}/document`, { method: 'POST', body: fd });
      setSuccess('Dokumenti PDF i kontratës u ngarkua.');
      loadContracts();
    } catch (err) {
      setError(err.message || 'Ngarkimi dështoi.');
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Kontratat</h1>
          <p className="mt-1 text-sm text-slate-600">Menaxhimi i kontratave, afateve dhe dokumenteve PDF.</p>
        </div>
        {canWrite && (
          <button type="button" onClick={() => setShowCreate((p) => !p)} className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            <Plus className="h-4 w-4" /> {showCreate ? 'Mbyll' : 'Kontratë e re'}
          </button>
        )}
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}
      {success && <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{success}</div>}

      {showCreate && canWrite && (
        <form onSubmit={handleCreate} className="grid gap-3 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-4">
          <select value={form.client_id} onChange={(e) => setForm({ ...form, client_id: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
            <option value="">Zgjidh klientin...</option>
            {clients.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
          <input type="text" placeholder="Titulli i kontratës *" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2" required />
          <input type="number" step="0.01" min="0" placeholder="Vlera (€) *" value={form.value} onChange={(e) => setForm({ ...form, value: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          <input type="date" value={form.start_date} onChange={(e) => setForm({ ...form, start_date: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          <input type="date" value={form.end_date} onChange={(e) => setForm({ ...form, end_date: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          <label className="flex items-center gap-2 text-xs text-slate-700">
            <input type="checkbox" checked={form.is_visible_to_client} onChange={(e) => setForm({ ...form, is_visible_to_client: e.target.checked })} />
            E dukshme në portal
          </label>
          <button type="submit" className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ruaj kontratën</button>
        </form>
      )}

      <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <div className="relative flex-1 min-w-[220px]">
          <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
          <input type="search" placeholder="Kërko nr., titull ose klient..." value={filters.q} onChange={(e) => setFilters({ ...filters, q: e.target.value })} className="w-full rounded-lg border border-slate-300 py-2 pr-3 pl-9 text-sm" />
        </div>
        <select value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Të gjitha statuset</option>
          <option value="draft">Draft</option>
          <option value="active">Aktive</option>
          <option value="completed">E përfunduar</option>
          <option value="cancelled">Anuluar</option>
        </select>
        <label className="flex items-center gap-2 text-xs font-medium text-amber-700">
          <input type="checkbox" checked={filters.expiring_soon} onChange={(e) => setFilters({ ...filters, expiring_soon: e.target.checked })} />
          Përfundojnë brenda 30 ditëve
        </label>
      </div>

      <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead className="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Nr. Kontrata</th>
              <th className="px-4 py-3">Klienti &amp; Titulli</th>
              <th className="px-4 py-3">Periudha</th>
              <th className="px-4 py-3">Vlera</th>
              <th className="px-4 py-3">Statusi</th>
              <th className="px-4 py-3 text-right">PDF</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-500">Duke ngarkuar...</td></tr>
            ) : contracts.length === 0 ? (
              <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-500">Nuk ka kontrata.</td></tr>
            ) : (
              contracts.map((c) => (
                <tr key={c.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 font-mono text-xs font-semibold text-indigo-700">{c.contract_number}</td>
                  <td className="px-4 py-3">
                    <div className="font-medium text-slate-900">{c.title}</div>
                    <div className="text-xs text-slate-500">{c.client?.name}</div>
                  </td>
                  <td className="px-4 py-3 text-xs text-slate-600">
                    {c.start_date?.slice(0, 10)} → {c.end_date ? c.end_date.slice(0, 10) : 'Pa afat'}
                  </td>
                  <td className="px-4 py-3 font-semibold text-slate-900">{Number(c.value).toFixed(2)} €</td>
                  <td className="px-4 py-3">
                    {canWrite ? (
                      <select value={c.status} onChange={(e) => handleStatusChange(c.id, e.target.value)} className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${STATUS_STYLE[c.status]}`}>
                        <option value="draft">Draft</option>
                        <option value="active">Aktive</option>
                        <option value="completed">E përfunduar</option>
                        <option value="cancelled">Anuluar</option>
                      </select>
                    ) : (
                      <span className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${STATUS_STYLE[c.status]}`}>{c.status}</span>
                    )}
                  </td>
                  <td className="px-4 py-3 text-right">
                    <div className="inline-flex items-center gap-2">
                      {c.document_path && (
                        <button type="button" onClick={() => apiDownload(`/contracts/${c.id}/document`, c.document_original_name || `${c.contract_number}.pdf`)} className="inline-flex items-center gap-1 rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-100">
                          <Download className="h-3.5 w-3.5" /> PDF
                        </button>
                      )}
                      {canWrite && (
                        <label className="inline-flex cursor-pointer items-center gap-1 rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-100">
                          <Upload className="h-3.5 w-3.5" /> Ngarko
                          <input type="file" accept=".pdf" className="hidden" onChange={(e) => handleUploadPdf(c.id, e.target.files?.[0])} />
                        </label>
                      )}
                    </div>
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
