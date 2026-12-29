import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Search } from 'lucide-react';
import { apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

const STATUS_STYLE = {
  draft: 'bg-slate-100 text-slate-700',
  sent: 'bg-blue-50 text-blue-700',
  approved: 'bg-emerald-50 text-emerald-700',
  rejected: 'bg-red-50 text-red-700',
  expired: 'bg-amber-50 text-amber-700',
};

const STATUS_LABEL = {
  draft: 'Draft',
  sent: 'Dërguar',
  approved: 'Aprovuar',
  rejected: 'Refuzuar',
  expired: 'Skaduar',
};

export function QuotationsPage() {
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'sales_manager']);

  const [quotations, setQuotations] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [filters, setFilters] = useState({ q: '', status: '', page: 1 });

  const loadQuotations = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams();
      if (filters.q.trim()) params.set('q', filters.q.trim());
      if (filters.status) params.set('status', filters.status);
      params.set('page', String(filters.page));

      const data = await apiRequest(`/quotations?${params.toString()}`);
      setQuotations(data.data || []);
      setMeta({ current_page: data.current_page || 1, last_page: data.last_page || 1, total: data.total || 0 });
    } catch (err) {
      setError(err.message || 'Nuk u arrit të ngarkohen ofertat.');
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadQuotations();
  }, [loadQuotations]);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Ofertat (Quotations)</h1>
          <p className="mt-1 text-sm text-slate-600">{meta.total} oferta gjithsej.</p>
        </div>
        {canWrite && (
          <Link
            to="/quotations/new"
            className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
          >
            <Plus className="h-4 w-4" /> Ofertë e re
          </Link>
        )}
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

      <div className="flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <div className="relative flex-1 min-w-[220px]">
          <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
          <input
            type="search"
            placeholder="Kërko nr. oferte ose klient..."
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
          <option value="draft">Draft</option>
          <option value="sent">Dërguar</option>
          <option value="approved">Aprovuar</option>
          <option value="rejected">Refuzuar</option>
          <option value="expired">Skaduar</option>
        </select>
      </div>

      <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead className="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Nr. Oferta</th>
              <th className="px-4 py-3">Klienti</th>
              <th className="px-4 py-3">Data / Afati</th>
              <th className="px-4 py-3">Totali</th>
              <th className="px-4 py-3">Statusi</th>
              <th className="px-4 py-3 text-right">Veprime</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-500">Duke ngarkuar ofertat...</td></tr>
            ) : quotations.length === 0 ? (
              <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-500">Nuk u gjet asnjë ofertë.</td></tr>
            ) : (
              quotations.map((q) => (
                <tr key={q.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 font-mono text-xs font-semibold text-indigo-700">
                    <Link to={`/quotations/${q.id}`} className="hover:underline">
                      {q.quotation_number} (v{q.version})
                    </Link>
                  </td>
                  <td className="px-4 py-3 font-medium text-slate-900">{q.client?.name || '—'}</td>
                  <td className="px-4 py-3 text-xs text-slate-600">
                    {q.issue_date?.slice(0, 10)} → {q.valid_until?.slice(0, 10)}
                  </td>
                  <td className="px-4 py-3 font-semibold text-slate-900">{Number(q.total).toFixed(2)} €</td>
                  <td className="px-4 py-3">
                    <span className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${STATUS_STYLE[q.status] || STATUS_STYLE.draft}`}>
                      {STATUS_LABEL[q.status] || q.status}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-right">
                    <Link to={`/quotations/${q.id}`} className="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                      Shiko
                    </Link>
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
