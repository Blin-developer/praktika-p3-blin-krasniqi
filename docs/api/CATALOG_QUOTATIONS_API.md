# Dokumentimi i API — Katalogu & Ofertat (Java 2 · Dita 4)

Base URL: `http://localhost:8000/api`  
Autorizimi: `Authorization: Bearer <token>`

---

## 1. Kategoritë & Katalogu (`/categories`, `/catalog`)
- `GET /categories` — lista e kategorive dinamike (`?active_only=1`).
- `POST /categories`, `PUT /categories/{id}` (`admin`, `sales_manager`).
- `GET /catalog` — kërkim (`q`), filtra (`type`, `category_id`, `is_active`), faqezim.
- `POST /catalog`, `PUT /catalog/{id}` (`admin`, `sales_manager`). Artikujt joaktivë nuk lejohen në oferta të reja; ndryshimi i çmimit nuk prek ofertat ekzistuese.

---

## 2. Ofertat (`/quotations`)
- `GET /quotations` — listë me kërkim (`q`), filtër (`status`, `client_id`), faqezim.
- `GET /quotations/{id}` — detajet e ofertës me rreshtat dhe historikun (`client` sheh vetëm ofertat e veta jo-draft).
- `POST /quotations` (`admin`, `sales_manager`) — krijon draft me numër unik `QUO-YYYY-NNNN` dhe llogaritje me decimal në server (`DocumentCalculator`).
- `PUT /quotations/{id}` (`admin`, `sales_manager`) — lejohet vetëm kur `status === 'draft'`.
- `POST /quotations/{id}/send` (`admin`, `sales_manager`) — kalon nga `draft` në `sent`.
- `POST /quotations/{id}/approve` (`admin`, `sales_manager`, ose `client` pronar) — refuzohet (`422`) nëse është e skaduar ose jo `sent`.
- `POST /quotations/{id}/reject` (`admin`, `sales_manager`, ose `client` pronar) — kërkon `reason`, refuzohet (`422`) nëse është e skaduar.
- `POST /quotations/{id}/new-version` (`admin`, `sales_manager`) — krijon draft të ri `v+1` të lidhur me ofertën prind.
