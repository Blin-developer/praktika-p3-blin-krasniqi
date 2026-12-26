import { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, Download, Star, Trash2 } from 'lucide-react';
import { apiDownload, apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

const TABS = [
  { id: 'overview', label: 'Përmbledhje' },
  { id: 'contacts', label: 'Kontaktet' },
  { id: 'communications', label: 'Komunikimet' },
  { id: 'documents', label: 'Dokumentet' },
];

export function ClientDetailPage() {
  const { id } = useParams();
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'sales_manager']);
  const canLogComm = hasAnyRole(['admin', 'sales_manager', 'project_manager']);

  const [client, setClient] = useState(null);
  const [activeTab, setActiveTab] = useState('overview');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  // Forms
  const [contactForm, setContactForm] = useState({
    name: '',
    role: '',
    email: '',
    phone: '',
    is_primary: false,
  });
  const [commForm, setCommForm] = useState({
    type: 'phone',
    summary: '',
    is_internal: false,
  });
  const [docForm, setDocForm] = useState({
    name: '',
    category: 'contract',
    is_visible_to_client: false,
    file: null,
  });

  const loadClient = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await apiRequest(`/clients/${id}`);
      setClient(data.client);
    } catch (err) {
      setError(err.message || 'Klienti nuk u gjet.');
    } finally {
      setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    loadClient();
  }, [loadClient]);

  const handleAddContact = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    try {
      await apiRequest(`/clients/${id}/contacts`, {
        method: 'POST',
        body: contactForm,
      });
      setContactForm({ name: '', role: '', email: '', phone: '', is_primary: false });
      setSuccess('Kontakti u shtua.');
      loadClient();
    } catch (err) {
      setError(err.message || 'Shtimi i kontaktit dështoi.');
    }
  };

  const handleSetPrimary = async (contactId) => {
    setError('');
    try {
      await apiRequest(`/clients/${id}/contacts/${contactId}`, {
        method: 'PUT',
        body: { is_primary: true },
      });
      loadClient();
    } catch (err) {
      setError(err.message || 'Ndryshimi dështoi.');
    }
  };

  const handleDeleteContact = async (contactId) => {
    setError('');
    try {
      await apiRequest(`/clients/${id}/contacts/${contactId}`, { method: 'DELETE' });
      loadClient();
    } catch (err) {
      setError(err.message || 'Fshirja dështoi.');
    }
  };

  const handleAddComm = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    try {
      await apiRequest(`/clients/${id}/communications`, {
        method: 'POST',
        body: commForm,
      });
      setCommForm({ type: 'phone', summary: '', is_internal: false });
      setSuccess('Komunikimi u regjistrua.');
      loadClient();
    } catch (err) {
      setError(err.message || 'Regjistrimi i komunikimit dështoi.');
    }
  };

  const handleUploadDoc = async (e) => {
    e.preventDefault();
    if (!docForm.file) {
      setError('Ju lutem zgjidhni një skedar.');
      return;
    }
    setError('');
    setSuccess('');
    try {
      const fd = new FormData();
      fd.append('name', docForm.name);
      fd.append('category', docForm.category);
      fd.append('is_visible_to_client', docForm.is_visible_to_client ? '1' : '0');
      fd.append('file', docForm.file);

      await apiRequest(`/clients/${id}/documents`, {
        method: 'POST',
        body: fd,
      });
      setDocForm({ name: '', category: 'contract', is_visible_to_client: false, file: null });
      setSuccess('Dokumenti u ngarkua me sukses.');
      loadClient();
    } catch (err) {
      setError(err.message || 'Ngarkimi i dokumentit dështoi.');
    }
  };

  if (loading) {
    return <div className="py-12 text-center text-slate-500">Duke ngarkuar profilin...</div>;
  }

  if (!client) {
    return (
      <div className="space-y-4">
        <Link to="/clients" className="inline-flex items-center gap-1 text-sm text-indigo-600">
          <ArrowLeft className="h-4 w-4" /> Kthehu te klientët
        </Link>
        <div className="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
          {error || 'Klienti nuk u gjet.'}
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <Link to="/clients" className="mb-2 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline">
            <ArrowLeft className="h-3.5 w-3.5" /> Lista e klientëve
          </Link>
          <h1 className="text-2xl font-bold text-slate-900">{client.name}</h1>
          <p className="text-sm text-slate-500">
            {client.type === 'business' ? 'Biznes' : 'Individ'} · Statusi: {client.status}
            {client.business_id ? ` · Nr. Biznesit: ${client.business_id}` : ''}
          </p>
        </div>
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

      {/* Tabs */}
      <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        {TABS.map((tab) => (
          <button
            key={tab.id}
            type="button"
            onClick={() => setActiveTab(tab.id)}
            className={`rounded-lg px-3.5 py-2 text-sm font-medium transition ${
              activeTab === tab.id
                ? 'bg-indigo-600 text-white'
                : 'bg-white text-slate-600 hover:bg-slate-100'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {/* Overview Tab */}
      {activeTab === 'overview' && (
        <div className="grid gap-4 md:grid-cols-2">
          <div className="rounded-xl border border-slate-200 bg-white p-5">
            <h2 className="mb-3 text-sm font-semibold text-slate-500 uppercase">Të dhënat e klientit</h2>
            <dl className="space-y-2 text-sm">
              <div className="flex justify-between">
                <dt className="text-slate-500">Email:</dt>
                <dd className="font-medium text-slate-900">{client.email || '—'}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-slate-500">Telefoni:</dt>
                <dd className="font-medium text-slate-900">{client.phone || '—'}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-slate-500">Adresa:</dt>
                <dd className="font-medium text-slate-900">
                  {[client.address, client.city, client.country].filter(Boolean).join(', ') || '—'}
                </dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-slate-500">Përgjegjësi:</dt>
                <dd className="font-medium text-slate-900">{client.owner?.name || '—'}</dd>
              </div>
            </dl>
          </div>
          <div className="rounded-xl border border-slate-200 bg-white p-5">
            <h2 className="mb-3 text-sm font-semibold text-slate-500 uppercase">Shënime të brendshme</h2>
            <p className="text-sm whitespace-pre-wrap text-slate-700">
              {client.notes || 'Nuk ka shënime të shtuara.'}
            </p>
          </div>
        </div>
      )}

      {/* Contacts Tab */}
      {activeTab === 'contacts' && (
        <div className="space-y-4">
          {canWrite && (
            <form
              onSubmit={handleAddContact}
              className="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-6"
            >
              <input
                type="text"
                placeholder="Emri *"
                value={contactForm.name}
                onChange={(e) => setContactForm({ ...contactForm, name: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                required
              />
              <input
                type="text"
                placeholder="Roli"
                value={contactForm.role}
                onChange={(e) => setContactForm({ ...contactForm, role: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <input
                type="email"
                placeholder="Email"
                value={contactForm.email}
                onChange={(e) => setContactForm({ ...contactForm, email: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <input
                type="text"
                placeholder="Telefon"
                value={contactForm.phone}
                onChange={(e) => setContactForm({ ...contactForm, phone: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <label className="flex items-center gap-2 text-xs text-slate-700">
                <input
                  type="checkbox"
                  checked={contactForm.is_primary}
                  onChange={(e) => setContactForm({ ...contactForm, is_primary: e.target.checked })}
                />
                Kontakt kryesor
              </label>
              <button
                type="submit"
                className="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
              >
                Shto kontakt
              </button>
            </form>
          )}

          <div className="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
            {client.contacts?.length === 0 ? (
              <p className="p-6 text-center text-sm text-slate-500">Nuk ka kontakte të regjistruara.</p>
            ) : (
              client.contacts.map((c) => (
                <div key={c.id} className="flex flex-wrap items-center justify-between gap-4 p-4">
                  <div>
                    <div className="flex items-center gap-2">
                      <span className="font-semibold text-slate-900">{c.name}</span>
                      {c.is_primary && (
                        <span className="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                          <Star className="h-3 w-3" /> Kryesor
                        </span>
                      )}
                    </div>
                    <p className="text-xs text-slate-500">
                      {[c.role, c.email, c.phone].filter(Boolean).join(' · ') || '—'}
                    </p>
                  </div>
                  {canWrite && (
                    <div className="flex gap-2">
                      {!c.is_primary && (
                        <button
                          type="button"
                          onClick={() => handleSetPrimary(c.id)}
                          className="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        >
                          Bëj kryesor
                        </button>
                      )}
                      <button
                        type="button"
                        onClick={() => handleDeleteContact(c.id)}
                        className="rounded border border-slate-300 p-1 text-slate-500 hover:bg-red-50 hover:text-red-700"
                      >
                        <Trash2 className="h-4 w-4" />
                      </button>
                    </div>
                  )}
                </div>
              ))
            )}
          </div>
        </div>
      )}

      {/* Communications Tab */}
      {activeTab === 'communications' && (
        <div className="space-y-4">
          {canLogComm && (
            <form onSubmit={handleAddComm} className="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
              <div className="flex flex-wrap gap-3">
                <select
                  value={commForm.type}
                  onChange={(e) => setCommForm({ ...commForm, type: e.target.value })}
                  className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
                  <option value="phone">Telefon</option>
                  <option value="email">Email</option>
                  <option value="meeting">Takim</option>
                  <option value="note">Shënim</option>
                </select>
                <label className="flex items-center gap-2 text-xs text-slate-700">
                  <input
                    type="checkbox"
                    checked={commForm.is_internal}
                    onChange={(e) => setCommForm({ ...commForm, is_internal: e.target.checked })}
                  />
                  Shënim i brendshëm (nuk shfaqet në portal)
                </label>
              </div>
              <textarea
                rows={2}
                placeholder="Përmbledhja e komunikimit..."
                value={commForm.summary}
                onChange={(e) => setCommForm({ ...commForm, summary: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                required
              />
              <button
                type="submit"
                className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
              >
                Regjistro komunikimin
              </button>
            </form>
          )}

          <div className="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
            {client.communications?.length === 0 ? (
              <p className="p-6 text-center text-sm text-slate-500">Nuk ka komunikime të regjistruara.</p>
            ) : (
              client.communications.map((comm) => (
                <div key={comm.id} className="p-4">
                  <div className="flex items-center justify-between text-xs text-slate-500">
                    <div className="flex items-center gap-2">
                      <span className="rounded bg-slate-100 px-2 py-0.5 font-medium text-slate-700 uppercase">
                        {comm.type}
                      </span>
                      {comm.is_internal && (
                        <span className="rounded bg-amber-100 px-2 py-0.5 font-medium text-amber-800">
                          I brendshëm
                        </span>
                      )}
                      <span>nga {comm.author?.name || 'Stafi'}</span>
                    </div>
                    <span>{new Date(comm.communicated_at).toLocaleString()}</span>
                  </div>
                  <p className="mt-2 text-sm text-slate-800">{comm.summary}</p>
                </div>
              ))
            )}
          </div>
        </div>
      )}

      {/* Documents Tab */}
      {activeTab === 'documents' && (
        <div className="space-y-4">
          {canWrite && (
            <form
              onSubmit={handleUploadDoc}
              className="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-5"
            >
              <input
                type="text"
                placeholder="Emri i dokumentit *"
                value={docForm.name}
                onChange={(e) => setDocForm({ ...docForm, name: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                required
              />
              <select
                value={docForm.category}
                onChange={(e) => setDocForm({ ...docForm, category: e.target.value })}
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
              >
                <option value="contract">Kontratë</option>
                <option value="id">Identifikim</option>
                <option value="brief">Brief / Specifikim</option>
                <option value="other">Tjetër</option>
              </select>
              <input
                type="file"
                onChange={(e) => setDocForm({ ...docForm, file: e.target.files?.[0] || null })}
                className="rounded-lg border border-slate-300 px-2 py-1.5 text-xs"
                required
              />
              <label className="flex items-center gap-2 text-xs text-slate-700">
                <input
                  type="checkbox"
                  checked={docForm.is_visible_to_client}
                  onChange={(e) =>
                    setDocForm({ ...docForm, is_visible_to_client: e.target.checked })
                  }
                />
                I dukshëm për klientin
              </label>
              <button
                type="submit"
                className="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
              >
                Ngarko
              </button>
            </form>
          )}

          <div className="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
            {client.documents?.length === 0 ? (
              <p className="p-6 text-center text-sm text-slate-500">Nuk ka dokumente të ngarkuara.</p>
            ) : (
              client.documents.map((doc) => (
                <div key={doc.id} className="flex flex-wrap items-center justify-between gap-4 p-4">
                  <div>
                    <p className="font-semibold text-slate-900">{doc.name}</p>
                    <p className="text-xs text-slate-500">
                      {doc.category} · {doc.original_name} · nga {doc.uploader?.name || 'Stafi'}
                      {doc.is_visible_to_client ? ' · Publikuar në portal' : ''}
                    </p>
                  </div>
                  <button
                    type="button"
                    onClick={() =>
                      apiDownload(`/clients/${id}/documents/${doc.id}/download`, doc.original_name)
                    }
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                  >
                    <Download className="h-3.5 w-3.5" /> Shkarko
                  </button>
                </div>
              ))
            )}
          </div>
        </div>
      )}
    </div>
  );
}
