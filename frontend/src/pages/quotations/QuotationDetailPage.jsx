import { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Copy, Download, FileCheck, Send, XCircle } from 'lucide-react';
import { apiDownload, apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

export function QuotationDetailPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'sales_manager']);

  const [quotation, setQuotation] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [rejectReason, setRejectReason] = useState('');
  const [showReject, setShowReject] = useState(false);

  const loadQuotation = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await apiRequest(`/quotations/${id}`);
      setQuotation(res.quotation);
    } catch (err) {
      setError(err.message || 'Oferta nuk u gjet.');
    } finally {
      setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    loadQuotation();
  }, [loadQuotation]);

  const handleAction = async (endpoint, body = null, msg = 'Veprimi u krye.') => {
    setError('');
    setSuccess('');
    try {
      const res = await apiRequest(`/quotations/${id}/${endpoint}`, { method: 'POST', body });
      if (endpoint === 'new-version') {
        navigate(`/quotations/${res.quotation.id}/edit`);
        return;
      }
      if (endpoint === 'convert-to-invoice') {
        navigate(`/invoices/${res.invoice.id}`);
        return;
      }
      setSuccess(msg);
      setShowReject(false);
      loadQuotation();
    } catch (err) {
      setError(err.message || 'Veprimi dështoi.');
    }
  };

  if (loading) return <div className="py-12 text-center text-slate-500">Duke ngarkuar ofertën...</div>;
  if (!quotation) return <div className="text-red-600">{error || 'Oferta nuk u gjet.'}</div>;

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <Link to="/quotations" className="mb-2 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline">
            <ArrowLeft className="h-3.5 w-3.5" /> Lista e ofertave
          </Link>
          <h1 className="text-2xl font-bold text-slate-900">
            {quotation.quotation_number} <span className="text-base font-normal text-slate-500">(v{quotation.version})</span>
          </h1>
          <p className="text-sm text-slate-600">
            Klienti: <strong>{quotation.client?.name}</strong> · Statusi: <strong className="uppercase">{quotation.status}</strong>
          </p>
        </div>

        <div className="flex flex-wrap gap-2">
          <button
            type="button"
            onClick={() => apiDownload(`/quotations/${id}/pdf`, `${quotation.quotation_number}.pdf`)}
            className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            <Download className="h-4 w-4" /> Shkarko PDF
          </button>

          {canWrite && (
            <>
              {quotation.status === 'draft' && (
                <>
                  <Link to={`/quotations/${id}/edit`} className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Ndrysho Draft
                  </Link>
                  <button type="button" onClick={() => handleAction('send', null, 'Oferta u dërgua.')} className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    <Send className="h-4 w-4" /> Dërgo ofertën
                  </button>
                </>
              )}
              {quotation.status === 'sent' && (
                <>
                  <button type="button" onClick={() => handleAction('approve', null, 'Oferta u aprovua.')} className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    <CheckCircle2 className="h-4 w-4" /> Aprovo
                  </button>
                  <button type="button" onClick={() => setShowReject((p) => !p)} className="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700">
                    <XCircle className="h-4 w-4" /> Refuzo
                  </button>
                </>
              )}
              {quotation.status === 'approved' && (
                <button type="button" onClick={() => handleAction('convert-to-invoice')} className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                  <FileCheck className="h-4 w-4" /> Konverto në Faturë
                </button>
              )}
              {quotation.status !== 'draft' && (
                <button type="button" onClick={() => handleAction('new-version')} className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                  <Copy className="h-4 w-4" /> Version i ri
                </button>
              )}
            </>
          )}
        </div>
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}
      {success && <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{success}</div>}

      {showReject && (
        <div className="flex flex-wrap gap-2 rounded-xl border border-red-200 bg-red-50 p-4">
          <input
            type="text"
            placeholder="Arsyeja e refuzimit *"
            value={rejectReason}
            onChange={(e) => setRejectReason(e.target.value)}
            className="flex-1 rounded-lg border border-red-300 bg-white px-3 py-2 text-sm"
          />
          <button
            type="button"
            onClick={() => handleAction('reject', { reason: rejectReason }, 'Oferta u refuzua.')}
            className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
          >
            Konfirmo refuzimin
          </button>
        </div>
      )}

      {/* Items Table */}
      <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead className="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Artikulli</th>
              <th className="px-4 py-3">Sasia</th>
              <th className="px-4 py-3">Çmimi</th>
              <th className="px-4 py-3">Neto</th>
              <th className="px-4 py-3">TVSH</th>
              <th className="px-4 py-3 text-right">Totali</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {quotation.items?.map((it) => (
              <tr key={it.id}>
                <td className="px-4 py-3 font-medium text-slate-900">{it.name}</td>
                <td className="px-4 py-3 text-slate-600">{Number(it.quantity)} {it.unit}</td>
                <td className="px-4 py-3 text-slate-600">{Number(it.unit_price).toFixed(2)} €</td>
                <td className="px-4 py-3 text-slate-600">{Number(it.line_net).toFixed(2)} €</td>
                <td className="px-4 py-3 text-slate-600">{Number(it.line_tax).toFixed(2)} € ({Number(it.tax_rate)}%)</td>
                <td className="px-4 py-3 text-right font-semibold text-slate-900">{Number(it.line_total).toFixed(2)} €</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {/* Totals & History */}
      <div className="grid gap-4 md:grid-cols-2">
        <div className="rounded-xl border border-slate-200 bg-white p-5">
          <h2 className="mb-3 text-sm font-semibold text-slate-500 uppercase">Historiku</h2>
          <div className="space-y-2 text-xs text-slate-600">
            {quotation.history?.map((h) => (
              <div key={h.id} className="flex justify-between border-b border-slate-100 pb-1.5">
                <span><strong className="uppercase">{h.action}</strong> — {h.comment} ({h.user?.name || 'Sistem'})</span>
                <span>{new Date(h.created_at).toLocaleString()}</span>
              </div>
            ))}
          </div>
        </div>
        <div className="rounded-xl border border-slate-200 bg-white p-5 text-sm">
          <div className="flex justify-between py-1"><span className="text-slate-500">Nëntotali:</span><span>{Number(quotation.subtotal).toFixed(2)} €</span></div>
          <div className="flex justify-between py-1"><span className="text-slate-500">Zbritja ({Number(quotation.discount_percent)}%):</span><span>-{Number(quotation.discount_amount).toFixed(2)} €</span></div>
          <div className="flex justify-between py-1"><span className="text-slate-500">Baza neto:</span><span>{Number(quotation.net_total).toFixed(2)} €</span></div>
          <div className="flex justify-between py-1"><span className="text-slate-500">Tatimi:</span><span>{Number(quotation.tax_total).toFixed(2)} €</span></div>
          <div className="mt-2 flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
            <span>Totali:</span><span>{Number(quotation.total).toFixed(2)} €</span>
          </div>
        </div>
      </div>
    </div>
  );
}
