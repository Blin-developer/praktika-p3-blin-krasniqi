import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Search } from 'lucide-react';
import { apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

const DOC_STATUS_STYLE = {
  draft: 'bg-slate-100 text-slate-700',
  issued: 'bg-blue-50 text-blue-700',
  cancelled: 'bg-red-50 text-red-700',
};

const PAY_STATUS_STYLE = {
  unpaid: 'bg-amber-50 text-amber-700',
  partially_paid: 'bg-indigo-50 text-indigo-700',
  paid: 'bg-emerald-50 text-emerald-700',
};

export function InvoicesPage() {
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'finance_manager']);

  const [invoices, setInvoices] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [filters, setFilters] = useState({ q: '', status: '', payment_status: '', overdue: false, page: 1 });

  const loadInvoices = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams();
      if (filters.q.trim()) params.set('q', filters.q.trim());
      if (filters.status) params.set('status', filters.status);
      if (filters.payment_status) params.set('payment_status', filters.payment_status);
      if (filters.overdue) params.set('overdue', '1');
      params.set('page', String(filters.page));

      const data = await apiRequest(`/invoices?${params.toString()}`);
      setInvoices(data.data || []);
      setMeta({ current_page: data.current_page || 1, last_page: data.last_page || 1, total: data.total || 0 });
    } catch (err) {
      setError(err.message || 'Nuk u arrit të ngarkohen faturat.');
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadInvoices();
  }, [loadInvoices]);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Faturat (Invoices)</h1>
          <p className="mt-1 text-sm text-slate-600">{meta.total} fatura gjithsej.</p>
        </div>
        {canWrite && (
          <Link to="/invoices/new" className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            <Plus className="h-4 w-4" /> Faturë e re
          </Link>
        )}
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

      <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <div className="relative flex-1 min-w-[200px]">
          <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
          <input type="search" placeholder="Kërko nr. fature ose klient..." value={filters.q} onChange={(e) => setFilters({ ...filters, q: e.target.value, page: 1 })} className="w-full rounded-lg border border-slate-300 py-2 pr-3 pl-9 text-sm" />
        </div>
        <select value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value, page: 1 })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Statusi i dokumentit</option>
          <option value="draft">Draft</option>
          <option value="issued">Lëshuar</option>
          <option value="cancelled">Anuluar</option>
        </select>
        <select value={filters.payment_status} onChange={(e) => setFilters({ ...filters, payment_status: e.target.value, page: 1 })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Statusi i pagesës</option>
          <option value="unpaid">E papaguar</option>
          <option value="partially_paid">Pjesërisht e paguar</option>
          <option value="paid">E paguar</option>
        </select>
        <label className="flex items-center gap-2 text-xs font-medium text-red-700">
          <input type="checkbox" checked={filters.overdue} onChange={(e) => setFilters({ ...filters, overdue: e.target.checked, page: 1 })} />
          Vetëm të vonuarat
        </label>
      </div>

      <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead className="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Nr. Fatura</th>
              <th className="px-4 py-3">Klienti</th>
              <th className="px-4 py-3">Afati</th>
              <th className="px-4 py-3">Totali / Mbetja</th>
              <th className="px-4 py-3">Statusi</th>
              <th className="px-4 py-3 text-right">Veprime</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-500">Duke ngarkuar faturat...</td></tr>
            ) : invoices.length === 0 ? (
              <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-500">Nuk u gjet asnjë faturë.</td></tr>
            ) : (
              invoices.map((inv) => (
                <tr key={inv.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 font-mono text-xs font-semibold text-indigo-700">
                    <Link to={`/invoices/${inv.id}`} className="hover:underline">
                      {inv.invoice_number || `DRAFT-${inv.id}`}
                    </Link>
                  </td>
                  <td className="px-4 py-3 font-medium text-slate-900">{inv.client?.name}</td>
                  <td className="px-4 py-3 text-xs text-slate-600">
                    {inv.due_date?.slice(0, 10)}
                    {inv.is_overdue && <span className="ml-2 rounded bg-red-100 px-1.5 py-0.5 font-semibold text-red-700">Vonuar</span>}
                  </td>
                  <td className="px-4 py-3">
                    <div className="font-semibold text-slate-900">{Number(inv.total).toFixed(2)} €</div>
                    <div className="text-xs text-slate-500">Mbetja: {Number(inv.balance_due).toFixed(2)} €</div>
                  </td>
                  <td className="px-4 py-3">
                    <div className="flex flex-wrap gap-1">
                      <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${DOC_STATUS_STYLE[inv.status]}`}>{inv.status}</span>
                      {inv.status === 'issued' && (
                        <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${PAY_STATUS_STYLE[inv.payment_status]}`}>{inv.payment_status}</span>
                      )}
                    </div>
                  </td>
                  <td className="px-4 py-3 text-right">
                    <Link to={`/invoices/${inv.id}`} className="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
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
