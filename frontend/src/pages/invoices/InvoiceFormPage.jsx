import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { apiRequest } from '../../api/client';

export function InvoiceFormPage() {
  const { id } = useParams();
  const isEdit = Boolean(id);
  const navigate = useNavigate();

  const [clients, setClients] = useState([]);
  const [catalog, setCatalog] = useState([]);
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  const today = new Date().toISOString().slice(0, 10);
  const in15Days = new Date(Date.now() + 15 * 86400000).toISOString().slice(0, 10);

  const [form, setForm] = useState({
    client_id: '',
    issue_date: today,
    due_date: in15Days,
    discount_percent: '0',
    terms: 'Afati i pagesës 15 ditë nga lëshimi.',
    notes: '',
    items: [{ product_service_id: '', name: '', unit: 'njësi', quantity: '1', unit_price: '0', tax_rate: '18' }],
  });

  useEffect(() => {
    Promise.all([
      apiRequest('/clients?per_page=50'),
      apiRequest('/catalog?is_active=1&per_page=100'),
    ])
      .then(([cRes, catRes]) => {
        setClients(cRes.data || []);
        setCatalog(catRes.data || []);
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    if (!isEdit) return;
    apiRequest(`/invoices/${id}`)
      .then((res) => {
        const inv = res.invoice;
        setForm({
          client_id: String(inv.client_id),
          issue_date: inv.issue_date?.slice(0, 10) || today,
          due_date: inv.due_date?.slice(0, 10) || in15Days,
          discount_percent: String(inv.discount_percent ?? 0),
          terms: inv.terms || '',
          notes: inv.notes || '',
          items: (inv.items || []).map((it) => ({
            product_service_id: it.product_service_id ? String(it.product_service_id) : '',
            name: it.name,
            unit: it.unit,
            quantity: String(it.quantity),
            unit_price: String(it.unit_price),
            tax_rate: String(it.tax_rate),
          })),
        });
      })
      .catch((err) => setError(err.message || 'Fatura nuk u gjet.'));
  }, [id, isEdit, today, in15Days]);

  const selectCatalogItem = (idx, catalogId) => {
    const selected = catalog.find((c) => String(c.id) === String(catalogId));
    setForm((prev) => {
      const next = [...prev.items];
      if (!selected) {
        next[idx] = { ...next[idx], product_service_id: '' };
      } else {
        next[idx] = {
          ...next[idx],
          product_service_id: String(selected.id),
          name: selected.name,
          unit: selected.unit,
          unit_price: String(selected.price),
          tax_rate: String(selected.tax_rate),
        };
      }
      return { ...prev, items: next };
    });
  };

  const updateLine = (idx, field, value) => {
    setForm((prev) => {
      const next = [...prev.items];
      next[idx] = { ...next[idx], [field]: value };
      return { ...prev, items: next };
    });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setSaving(true);
    try {
      const payload = {
        client_id: Number(form.client_id),
        issue_date: form.issue_date,
        due_date: form.due_date,
        discount_percent: Number(form.discount_percent) || 0,
        terms: form.terms || null,
        notes: form.notes || null,
        items: form.items.map((it) => ({
          product_service_id: it.product_service_id ? Number(it.product_service_id) : null,
          name: it.name,
          unit: it.unit,
          quantity: Number(it.quantity),
          unit_price: Number(it.unit_price),
          tax_rate: Number(it.tax_rate),
        })),
      };

      const res = isEdit
        ? await apiRequest(`/invoices/${id}`, { method: 'PUT', body: payload })
        : await apiRequest('/invoices', { method: 'POST', body: payload });

      navigate(`/invoices/${res.invoice.id}`, { replace: true });
    } catch (err) {
      setError(err.message || 'Ruajtja dështoi.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <Link to="/invoices" className="mb-2 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline">
          <ArrowLeft className="h-3.5 w-3.5" /> Lista e faturave
        </Link>
        <h1 className="text-2xl font-bold text-slate-900">{isEdit ? 'Ndrysho faturën (Draft)' : 'Faturë e re'}</h1>
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

      <form onSubmit={handleSubmit} className="space-y-6 rounded-xl border border-slate-200 bg-white p-6">
        <div className="grid gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Klienti *</label>
            <select value={form.client_id} onChange={(e) => setForm({ ...form, client_id: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
              <option value="">Zgjidh klientin...</option>
              {clients.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Data e lëshimit *</label>
            <input type="date" value={form.issue_date} onChange={(e) => setForm({ ...form, issue_date: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Afati i pagesës *</label>
            <input type="date" value={form.due_date} onChange={(e) => setForm({ ...form, due_date: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          </div>
        </div>

        <div className="space-y-3">
          <div className="flex items-center justify-between">
            <h2 className="text-sm font-semibold text-slate-700 uppercase">Artikujt</h2>
            <button type="button" onClick={() => setForm((p) => ({ ...p, items: [...p.items, { product_service_id: '', name: '', unit: 'njësi', quantity: '1', unit_price: '0', tax_rate: '18' }] }))} className="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">
              <Plus className="h-3.5 w-3.5" /> Shto rresht
            </button>
          </div>

          {form.items.map((line, idx) => (
            <div key={idx} className="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-12">
              <select value={line.product_service_id} onChange={(e) => selectCatalogItem(idx, e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-3">
                <option value="">Nga katalogu...</option>
                {catalog.map((cat) => <option key={cat.id} value={cat.id}>{cat.code} — {cat.name}</option>)}
              </select>
              <input type="text" placeholder="Emri *" value={line.name} onChange={(e) => updateLine(idx, 'name', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-3" required />
              <input type="number" step="0.01" min="0.01" value={line.quantity} onChange={(e) => updateLine(idx, 'quantity', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-2" required />
              <input type="number" step="0.01" min="0" value={line.unit_price} onChange={(e) => updateLine(idx, 'unit_price', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-2" required />
              <input type="number" step="0.01" min="0" max="100" value={line.tax_rate} onChange={(e) => updateLine(idx, 'tax_rate', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-1" required />
              <button type="button" onClick={() => form.items.length > 1 && setForm((p) => ({ ...p, items: p.items.filter((_, i) => i !== idx) }))} className="flex items-center justify-center rounded border border-slate-300 bg-white p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-700 md:col-span-1">
                <Trash2 className="h-4 w-4" />
              </button>
            </div>
          ))}
        </div>

        <div className="grid gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Zbritja (%)</label>
            <input type="number" step="0.01" min="0" max="100" value={form.discount_percent} onChange={(e) => setForm({ ...form, discount_percent: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-xs font-medium text-slate-600">Kushtet</label>
            <input type="text" value={form.terms} onChange={(e) => setForm({ ...form, terms: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
        </div>

        <button type="submit" disabled={saving} className="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
          {saving ? 'Duke ruajtur...' : 'Ruaj si Draft'}
        </button>
      </form>
    </div>
  );
}
