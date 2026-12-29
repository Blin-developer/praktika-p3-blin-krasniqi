import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { apiRequest } from '../../api/client';

export function QuotationFormPage() {
  const { id } = useParams();
  const isEdit = Boolean(id);
  const navigate = useNavigate();

  const [clients, setClients] = useState([]);
  const [contacts, setContacts] = useState([]);
  const [catalog, setCatalog] = useState([]);
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  const today = new Date().toISOString().slice(0, 10);
  const in15Days = new Date(Date.now() + 15 * 86400000).toISOString().slice(0, 10);

  const [form, setForm] = useState({
    client_id: '',
    contact_id: '',
    issue_date: today,
    valid_until: in15Days,
    discount_percent: '0',
    terms: 'Pagesa 50% në fillim, 50% pas dorëzimit.',
    notes: '',
    items: [
      { product_service_id: '', name: '', unit: 'njësi', quantity: '1', unit_price: '0', tax_rate: '18' },
    ],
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
    if (!form.client_id) {
      setContacts([]);
      return;
    }
    apiRequest(`/clients/${form.client_id}`)
      .then((res) => setContacts(res.client?.contacts || []))
      .catch(() => setContacts([]));
  }, [form.client_id]);

  useEffect(() => {
    if (!isEdit) return;
    apiRequest(`/quotations/${id}`)
      .then((res) => {
        const q = res.quotation;
        setForm({
          client_id: String(q.client_id),
          contact_id: q.contact_id ? String(q.contact_id) : '',
          issue_date: q.issue_date?.slice(0, 10) || today,
          valid_until: q.valid_until?.slice(0, 10) || in15Days,
          discount_percent: String(q.discount_percent ?? 0),
          terms: q.terms || '',
          notes: q.notes || '',
          items: (q.items || []).map((it) => ({
            product_service_id: it.product_service_id ? String(it.product_service_id) : '',
            name: it.name,
            unit: it.unit,
            quantity: String(it.quantity),
            unit_price: String(it.unit_price),
            tax_rate: String(it.tax_rate),
          })),
        });
      })
      .catch((err) => setError(err.message || 'Nuk u gjet oferta.'));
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

  const addLine = () => {
    setForm((prev) => ({
      ...prev,
      items: [...prev.items, { product_service_id: '', name: '', unit: 'njësi', quantity: '1', unit_price: '0', tax_rate: '18' }],
    }));
  };

  const removeLine = (idx) => {
    if (form.items.length <= 1) return;
    setForm((prev) => ({ ...prev, items: prev.items.filter((_, i) => i !== idx) }));
  };

  // UI preview only (official totals are computed on server)
  const previewSubtotal = form.items.reduce((sum, it) => sum + (Number(it.quantity) || 0) * (Number(it.unit_price) || 0), 0);
  const previewDiscount = previewSubtotal * ((Number(form.discount_percent) || 0) / 100);
  const previewNet = previewSubtotal - previewDiscount;

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setSaving(true);
    try {
      const payload = {
        client_id: Number(form.client_id),
        contact_id: form.contact_id ? Number(form.contact_id) : null,
        issue_date: form.issue_date,
        valid_until: form.valid_until,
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
        ? await apiRequest(`/quotations/${id}`, { method: 'PUT', body: payload })
        : await apiRequest('/quotations', { method: 'POST', body: payload });

      navigate(`/quotations/${res.quotation.id}`, { replace: true });
    } catch (err) {
      setError(err.message || 'Ruajtja e ofertës dështoi.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <Link to="/quotations" className="mb-2 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline">
          <ArrowLeft className="h-3.5 w-3.5" /> Lista e ofertave
        </Link>
        <h1 className="text-2xl font-bold text-slate-900">
          {isEdit ? 'Ndrysho ofertën (Draft)' : 'Krijo ofertë të re'}
        </h1>
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

      <form onSubmit={handleSubmit} className="space-y-6 rounded-xl border border-slate-200 bg-white p-6">
        <div className="grid gap-4 md:grid-cols-4">
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Klienti *</label>
            <select value={form.client_id} onChange={(e) => setForm({ ...form, client_id: e.target.value, contact_id: '' })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
              <option value="">Zgjidh klientin...</option>
              {clients.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Kontakti</label>
            <select value={form.contact_id} onChange={(e) => setForm({ ...form, contact_id: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
              <option value="">Zgjidh kontaktin...</option>
              {contacts.map((ct) => <option key={ct.id} value={ct.id}>{ct.name} {ct.is_primary ? '(Kryesor)' : ''}</option>)}
            </select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Data e lëshimit *</label>
            <input type="date" value={form.issue_date} onChange={(e) => setForm({ ...form, issue_date: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">E vlefshme deri *</label>
            <input type="date" value={form.valid_until} onChange={(e) => setForm({ ...form, valid_until: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          </div>
        </div>

        {/* Items */}
        <div className="space-y-3">
          <div className="flex items-center justify-between">
            <h2 className="text-sm font-semibold text-slate-700 uppercase">Rreshtat e ofertës</h2>
            <button type="button" onClick={addLine} className="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">
              <Plus className="h-3.5 w-3.5" /> Shto rresht
            </button>
          </div>

          {form.items.map((line, idx) => (
            <div key={idx} className="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-12">
              <select value={line.product_service_id} onChange={(e) => selectCatalogItem(idx, e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-3">
                <option value="">Artikull nga katalogu...</option>
                {catalog.map((cat) => <option key={cat.id} value={cat.id}>{cat.code} — {cat.name}</option>)}
              </select>
              <input type="text" placeholder="Emri i artikullit *" value={line.name} onChange={(e) => updateLine(idx, 'name', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-3" required />
              <input type="number" step="0.01" min="0.01" placeholder="Sasia" value={line.quantity} onChange={(e) => updateLine(idx, 'quantity', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-2" required />
              <input type="number" step="0.01" min="0" placeholder="Çmimi (€)" value={line.unit_price} onChange={(e) => updateLine(idx, 'unit_price', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-2" required />
              <input type="number" step="0.01" min="0" max="100" placeholder="TVSH %" value={line.tax_rate} onChange={(e) => updateLine(idx, 'tax_rate', e.target.value)} className="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs md:col-span-1" required />
              <button type="button" onClick={() => removeLine(idx)} className="flex items-center justify-center rounded border border-slate-300 bg-white p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-700 md:col-span-1">
                <Trash2 className="h-4 w-4" />
              </button>
            </div>
          ))}
        </div>

        <div className="grid gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-600">Zbritja e ofertës (%)</label>
            <input type="number" step="0.01" min="0" max="100" value={form.discount_percent} onChange={(e) => setForm({ ...form, discount_percent: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-xs font-medium text-slate-600">Kushtet</label>
            <input type="text" value={form.terms} onChange={(e) => setForm({ ...form, terms: e.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
        </div>

        <div className="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-4">
          <div className="text-sm text-slate-600">
            Preview neto: <strong className="text-slate-900">{previewNet.toFixed(2)} €</strong>{' '}
            <span className="text-xs text-slate-400">(shuma zyrtare llogaritet nga serveri)</span>
          </div>
          <button type="submit" disabled={saving} className="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
            {saving ? 'Duke ruajtur...' : 'Ruaj si Draft'}
          </button>
        </div>
      </form>
    </div>
  );
}
