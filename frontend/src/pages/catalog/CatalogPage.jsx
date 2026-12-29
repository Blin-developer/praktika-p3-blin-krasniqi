import { useCallback, useEffect, useState } from 'react';
import { Plus, Search } from 'lucide-react';
import { apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

export function CatalogPage() {
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'sales_manager']);

  const [items, setItems] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [filters, setFilters] = useState({ q: '', type: '', category_id: '', is_active: '' });
  const [showForm, setShowForm] = useState(false);
  const [newCategoryName, setNewCategoryName] = useState('');

  const [form, setForm] = useState({
    code: '',
    name: '',
    category_id: '',
    type: 'service',
    unit: 'njësi',
    price: '',
    tax_rate: '18',
    description: '',
  });

  const loadCatalog = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams();
      Object.entries(filters).forEach(([k, v]) => {
        if (v !== '') params.set(k, v);
      });
      const [catRes, itemRes] = await Promise.all([
        apiRequest('/categories'),
        apiRequest(`/catalog?${params.toString()}`),
      ]);
      setCategories(catRes.categories || []);
      setItems(itemRes.data || []);
    } catch (err) {
      setError(err.message || 'Nuk u arrit të ngarkohet katalogu.');
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadCatalog();
  }, [loadCatalog]);

  const handleAddCategory = async (e) => {
    e.preventDefault();
    if (!newCategoryName.trim()) return;
    setError('');
    try {
      await apiRequest('/categories', { method: 'POST', body: { name: newCategoryName.trim() } });
      setNewCategoryName('');
      setSuccess('Kategoria u shtua.');
      loadCatalog();
    } catch (err) {
      setError(err.message || 'Shtimi i kategorisë dështoi.');
    }
  };

  const handleCreateItem = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    try {
      await apiRequest('/catalog', {
        method: 'POST',
        body: {
          ...form,
          category_id: form.category_id ? Number(form.category_id) : null,
          price: Number(form.price),
          tax_rate: Number(form.tax_rate),
        },
      });
      setSuccess('Artikulli u shtua në katalog.');
      setShowForm(false);
      setForm({ code: '', name: '', category_id: '', type: 'service', unit: 'njësi', price: '', tax_rate: '18', description: '' });
      loadCatalog();
    } catch (err) {
      setError(err.message || 'Shtimi i artikullit dështoi.');
    }
  };

  const toggleActive = async (item) => {
    setError('');
    try {
      await apiRequest(`/catalog/${item.id}`, {
        method: 'PUT',
        body: { is_active: !item.is_active },
      });
      loadCatalog();
    } catch (err) {
      setError(err.message || 'Përditësimi dështoi.');
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Katalogu i Produkteve &amp; Shërbimeve</h1>
          <p className="mt-1 text-sm text-slate-600">
            Artikujt aktivë përdoren direkt në formularin e ofertave.
          </p>
        </div>
        {canWrite && (
          <button
            type="button"
            onClick={() => setShowForm((p) => !p)}
            className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
          >
            <Plus className="h-4 w-4" />
            {showForm ? 'Mbyll formularin' : 'Artikull i ri'}
          </button>
        )}
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}
      {success && <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{success}</div>}

      {canWrite && (
        <form onSubmit={handleAddCategory} className="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white p-4">
          <span className="text-xs font-semibold text-slate-500 uppercase">Kategori e re:</span>
          <input
            type="text"
            placeholder="Emri i kategorisë..."
            value={newCategoryName}
            onChange={(e) => setNewCategoryName(e.target.value)}
            className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
          />
          <button type="submit" className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">
            Shto kategori
          </button>
        </form>
      )}

      {showForm && canWrite && (
        <form onSubmit={handleCreateItem} className="grid gap-3 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-4">
          <input type="text" placeholder="Kodi unik (p.sh. SRV-01) *" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          <input type="text" placeholder="Emri i produktit/shërbimit *" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          <select value={form.category_id} onChange={(e) => setForm({ ...form, category_id: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Pa kategori</option>
            {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
          <select value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="service">Shërbim</option>
            <option value="product">Produkt</option>
          </select>
          <input type="text" placeholder="Njësia (orë, muaj, projekt)" value={form.unit} onChange={(e) => setForm({ ...form, unit: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          <input type="number" step="0.01" min="0" placeholder="Çmimi (€) *" value={form.price} onChange={(e) => setForm({ ...form, price: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          <input type="number" step="0.01" min="0" max="100" placeholder="Tatimi (%)" value={form.tax_rate} onChange={(e) => setForm({ ...form, tax_rate: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
          <button type="submit" className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ruaj artikullin</button>
        </form>
      )}

      {/* Filters */}
      <div className="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-4">
        <div className="relative">
          <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
          <input type="search" placeholder="Kërko kod ose emër..." value={filters.q} onChange={(e) => setFilters({ ...filters, q: e.target.value })} className="w-full rounded-lg border border-slate-300 py-2 pr-3 pl-9 text-sm" />
        </div>
        <select value={filters.category_id} onChange={(e) => setFilters({ ...filters, category_id: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Të gjitha kategoritë</option>
          {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>
        <select value={filters.type} onChange={(e) => setFilters({ ...filters, type: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Të gjitha llojet</option>
          <option value="service">Shërbim</option>
          <option value="product">Produkt</option>
        </select>
        <select value={filters.is_active} onChange={(e) => setFilters({ ...filters, is_active: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Të gjitha statuset</option>
          <option value="1">Aktiv</option>
          <option value="0">Joaktiv</option>
        </select>
      </div>

      <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead className="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Kodi</th>
              <th className="px-4 py-3">Emri</th>
              <th className="px-4 py-3">Kategoria</th>
              <th className="px-4 py-3">Çmimi</th>
              <th className="px-4 py-3">Tatimi</th>
              <th className="px-4 py-3">Statusi</th>
              {canWrite && <th className="px-4 py-3 text-right">Veprime</th>}
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr><td colSpan={7} className="px-4 py-8 text-center text-slate-500">Duke ngarkuar katalogun...</td></tr>
            ) : items.length === 0 ? (
              <tr><td colSpan={7} className="px-4 py-8 text-center text-slate-500">Nuk ka artikuj.</td></tr>
            ) : (
              items.map((item) => (
                <tr key={item.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 font-mono text-xs text-slate-700">{item.code}</td>
                  <td className="px-4 py-3 font-medium text-slate-900">
                    {item.name}
                    <span className="ml-2 text-xs text-slate-400">({item.type === 'service' ? 'Shërbim' : 'Produkt'} / {item.unit})</span>
                  </td>
                  <td className="px-4 py-3 text-slate-600">{item.category?.name || '—'}</td>
                  <td className="px-4 py-3 font-semibold text-slate-900">{Number(item.price).toFixed(2)} €</td>
                  <td className="px-4 py-3 text-slate-600">{Number(item.tax_rate).toFixed(0)}%</td>
                  <td className="px-4 py-3">
                    <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>
                      {item.is_active ? 'Aktiv' : 'Joaktiv'}
                    </span>
                  </td>
                  {canWrite && (
                    <td className="px-4 py-3 text-right">
                      <button type="button" onClick={() => toggleActive(item)} className="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                        {item.is_active ? 'Çaktivizo' : 'Aktivizo'}
                      </button>
                    </td>
                  )}
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
