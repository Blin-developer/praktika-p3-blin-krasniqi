# Dokumentimi i API — CRM (Klientët, Kontaktet, Komunikimet, Dokumentet)

Base URL: `http://localhost:8000/api`  
Autorizimi: `Authorization: Bearer <token>`

---

## 1. Klientët (`/clients`)

| Metoda | Endpoint | Rolet e lejuara | Përshkrimi |
|---|---|---|---|
| `GET` | `/clients` | `admin`, `sales_manager`, `finance_manager`, `project_manager` | Listë me kërkim (`q`), filtra (`status`, `type`, `owner_id`, `archived`), renditje dhe faqezim |
| `GET` | `/clients/owners` | Staff CRM | Lista e përdoruesve përgjegjës |
| `GET` | `/clients/{id}` | Staff CRM | Profili i klientit me kontaktet, komunikimet dhe dokumentet |
| `POST` | `/clients` | `admin`, `sales_manager` | Krijon klient të ri (dhe kontaktin kryesor opsional) |
| `PUT` | `/clients/{id}` | `admin`, `sales_manager` | Përditëson klientin |
| `DELETE` | `/clients/{id}` | `admin`, `sales_manager` | Arkivon klientin (soft delete) |
| `POST` | `/clients/{id}/restore` | `admin`, `sales_manager` | Rikthen klientin e arkivuar |

---

## 2. Kontaktet (`/clients/{client}/contacts`)
- `POST /clients/{client}/contacts` (`admin`, `sales_manager`) — shton kontakt; nëse `is_primary=true`, heq statusin kryesor nga kontaktet e tjera.
- `PUT /clients/{client}/contacts/{contact}` (`admin`, `sales_manager`) — përditëson kontaktin.
- `DELETE /clients/{client}/contacts/{contact}` (`admin`, `sales_manager`) — fshin kontaktin.

---

## 3. Komunikimet (`/clients/{client}/communications`)
- `POST /clients/{client}/communications` (`admin`, `sales_manager`, `project_manager`) — regjistron telefonatë, email, takim ose shënim (`is_internal` fsheh shënimin nga portali i klientit).
- `DELETE /clients/{client}/communications/{communication}` (`admin`, `sales_manager`).

---

## 4. Dokumentet Private (`/clients/{client}/documents`)
- `POST /clients/{client}/documents` (`admin`, `sales_manager`) — `multipart/form-data` (`pdf, png, jpg, jpeg, doc, docx, xlsx, txt`, max 10MB). Ruhet privatisht në `storage/app/private/clients/{id}/`.
- `GET /clients/{client}/documents/{document}/download` — stafi i autorizuar ose pronari `client` vetëm kur `is_visible_to_client=true`.
- `DELETE /clients/{client}/documents/{document}` (`admin`, `sales_manager`).
