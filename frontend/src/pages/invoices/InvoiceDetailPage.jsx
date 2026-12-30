import { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Download, XCircle } from 'lucide-react';
import { apiDownload, apiRequest } from '../../api/client';
import { useAuth } from '../../context/AuthContext';

export function InvoiceDetailPage() {
  const { id } = useParams();
  const { hasAnyRole } = useAuth();
  const canWrite = hasAnyRole(['admin', 'finance_manager']);

  const [invoice, setInvoice] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [cancelReason, setCancelReason] = useState('');
  const [showCancel, setShowCancel] = useState(false);

  const loadInvoice = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await apiRequest(`/invoices/${id}`);
      setInvoice(res.invoice);
    } catch (err) {
      setError(err.message || 'Fatura nuk u gjet.');
    } finally {
      setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    loadInvoice();
  }, [loadInvoice]);

  const handleIssue = async () => {
    if (!window.confirm('Lëshimi rezervon numrin unik të faturës dhe e bën të pandryshueshme. Vazhdo?')) return;
    setError('');
    setSuccess('');
    try {
      await apiRequest(`/invoices/${id}/issue`, { method: 'POST' });
      setSuccess('Fatura u lëshua me sukses.');
      loadInvoice();
    } catch (err) {
      setError(err.message || 'Lëshimi dështoi.');
    }
  };

  const handleCancel = async () => {
    setError('');
    setSuccess('');
    try {
      await apiRequest(`/invoices/${id}/cancel`, {
        method: 'POST',
        body: { reason: cancelReason },
      });
      setSuccess('Fatura u anulua.');
      setShowCancel(false);
      loadInvoice();
    } catch (err) {
      setError(err.message || 'Anulimi dështoi.');
    }
  };

  if (loading) return <div className="py-12 text-center text-slate-500">Duke ngarkuar faturën...</div>;
  if (!invoice) return <div className="text-red-600">{error || 'Fatura nuk u gjet.'}</div>;

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <Link to="/invoices" className="mb-2 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline">
            <ArrowLeft className="h-3.5 w-3.5" /> Lista e faturave
          </Link>
          <h1 className="text-2xl font-bold text-slate-900">
            {invoice.invoice_number || `DRAFT-${invoice.id}`}
          </h1>
          <p className="text-sm text-slate-600">
            Klienti: <strong>{invoice.client?.name}</strong> · Statusi: <strong className="uppercase">{invoice.status}</strong>
            {invoice.status === 'issued' && ` · Pagesa: ${invoice.payment_status}`}
          </p>
        </div>

        <div className="flex flex-wrap gap-2">
          <button
            type="button"
            onClick={() => apiDownload(`/invoices/${id}/pdf`, `${invoice.invoice_number || `DRAFT-${id}`}.pdf`)}
            className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            <Download className="h-4 w-4" /> Shkarko PDF
          </button>

          {canWrite && invoice.status === 'draft' && (
            <>
              <Link to={`/invoices/${id}/edit`} className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Ndrysho Draft
              </Link>
              <button type="button" onClick={handleIssue} className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                <CheckCircle2 className="h-4 w-4" /> Lësho Faturën
              </button>
            </>
          )}

          {canWrite && invoice.status === 'issued' && (
            <button type="button" onClick={() => setShowCancel((p) => !p)} className="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700">
              <XCircle className="h-4 w-4" /> Anulo
            </button>
          )}
        </div>
      </div>

      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}
      {success && <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{success}</div>}

      {showCancel && (
        <div className="flex flex-wrap gap-2 rounded-xl border border-red-200 bg-red-50 p-4">
          <input type="text" placeholder="Arsyeja e anulimit *" value={cancelReason} onChange={(e) => setCancelReason(e.target.value)} className="flex-1 rounded-lg border border-red-300 bg-white px-3 py-2 text-sm" />
          <button type="button" onClick={handleCancel} className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
            Konfirmo anulimin
          </button>
        </div>
      )}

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
            {invoice.items?.map((it) => (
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

      <div className="ml-auto max-w-sm rounded-xl border border-slate-200 bg-white p-5 text-sm">
        <div className="flex justify-between py-1"><span className="text-slate-500">Nëntotali:</span><span>{Number(invoice.subtotal).toFixed(2)} €</span></div>
        <div className="flex justify-between py-1"><span className="text-slate-500">Zbritja ({Number(invoice.discount_percent)}%):</span><span>-{Number(invoice.discount_amount).toFixed(2)} €</span></div>
        <div className="flex justify-between py-1"><span className="text-slate-500">Baza neto:</span><span>{Number(invoice.net_total).toFixed(2)} €</span></div>
        <div className="flex justify-between py-1"><span className="text-slate-500">Tatimi:</span><span>{Number(invoice.tax_total).toFixed(2)} €</span></div>
        <div className="mt-2 flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
          <span>Totali:</span><span>{Number(invoice.total).toFixed(2)} €</span>
        </div>
        <div className="mt-2 flex justify-between text-xs text-slate-600">
          <span>Paguar: {Number(invoice.paid_amount).toFixed(2)} €</span>
          <span>Mbetja: <strong>{Number(invoice.balance_due).toFixed(2)} €</strong></span>
        </div>
      </div>
    </div>
  );
}
