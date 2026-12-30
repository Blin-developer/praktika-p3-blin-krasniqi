# Dokumentimi i API — Kontratat, Faturat & PDF (Java 3 · Dita 5)

Base URL: `http://localhost:8000/api`  
Autorizimi: `Authorization: Bearer <token>`

---

## 1. Kontratat (`/contracts`)
- `GET /contracts` — kërkim (`q`), filtër (`status`, `client_id`, `expiring_soon=1`), faqezim.
- `GET /contracts/{id}` — detajet dhe historiku i statusit.
- `POST /contracts`, `PUT /contracts/{id}` (`admin`, `sales_manager`).
- `POST /contracts/{id}/document`, `GET /contracts/{id}/document` — ngarkim/shkarkim privat i PDF-së së kontratës.

---

## 2. Konvertimi Ofertë → Faturë & PDF
- `POST /quotations/{id}/convert-to-invoice` (`admin`, `sales_manager`, `finance_manager`) — konverton vetëm ofertat `approved`; përsëritja kthen faturën ekzistuese pa dublikuar (`T06`).
- `GET /quotations/{id}/pdf` — shkarkon PDF-në e ofertës.

---

## 3. Faturat (`/invoices`)
- `GET /invoices` — kërkim (`q`), filtra (`status`, `payment_status`, `overdue=1`, `client_id`), faqezim.
- `POST /invoices`, `PUT /invoices/{id}` (`admin`, `finance_manager`) — editimi lejohet vetëm në `draft`.
- `POST /invoices/{id}/issue` (`admin`, `finance_manager`) — rezervon numrin unik `INV-YYYY-NNNN` në transaksion (`invoice_sequences` me `lockForUpdate`), ruan `company_snapshot` dhe `client_snapshot`, regjistron `audit_logs`.
- `POST /invoices/{id}/cancel` (`admin`, `finance_manager`) — kërkon `reason`; refuzohet (`422`) nëse fatura ka pagesa aktive (`T11`).
- `GET /invoices/{id}/pdf` — shkarkon PDF-në e faturës.
