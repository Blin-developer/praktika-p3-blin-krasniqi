# Dokumentimi i API — Autentikimi, Rolet & Konfigurimet (Java 1)

Base URL: `http://localhost:8000/api`  
Autorizimi: `Authorization: Bearer <token>` (Laravel Sanctum)

---

## 1. Autentikimi

### `POST /auth/login`
- **Qasja:** Publike (Rate limit: 10 kërkesa/min për email + IP).
- **Kërkesa:**
```json
{
  "email": "admin@cbms.demo",
  "password": "Password123!"
}
```
- **Përgjigjja (`200 OK`):**
```json
{
  "token": "1|...",
  "user": {
    "id": 1,
    "name": "Admin Demo",
    "email": "admin@cbms.demo",
    "phone": "+383 44 111 001",
    "is_active": true,
    "roles": [{ "id": 1, "name": "Administrator", "slug": "admin" }],
    "role_slugs": ["admin"]
  }
}
```
- **Gabimet:** `401` kredenciale të pasakta, `403` llogari joaktive, `422` gabim validimi, `429` tejkalim i rate limit.

### `GET /auth/me`
- **Qasja:** Çdo përdorues i autentikuar dhe aktiv.
- **Përgjigjja (`200 OK`):** Profili i përdoruesit me `roles` dhe `role_slugs`.

### `POST /auth/logout`
- **Qasja:** Çdo përdorues i autentikuar. Fshin token-in aktual dhe regjistron `auth.logout` në `audit_logs`.

---

## 2. Përdoruesit & Rolet (Vetëm `admin`)

### `GET /users?q=&role=`
- **Qasja:** `role:admin` (`403` për rolet e tjera).
- **Përgjigjja (`200 OK`):** Lista e faqezuar e përdoruesve me rolet e tyre.

### `POST /users`
- **Qasja:** `role:admin`
- **Kërkesa:** `{ "name", "email", "phone?", "password", "is_active?", "role_ids": [1] }`
- **Përgjigjja (`201 Created`):** Përdoruesi i krijuar; regjistron `user.created` në `audit_logs`.

### `PUT /users/{id}`
- **Qasja:** `role:admin`
- **Kërkesa:** Fushat e profilit, `is_active`, `role_ids`.
- **Rregull:** Administratori nuk mund ta çaktivizojë llogarinë e vet (`422`).

### `GET /roles`
- **Qasja:** `role:admin`. Kthen të 6 rolet e sistemit.

---

## 3. Cilësimet e Kompanisë

### `GET /settings/company`
- **Qasja:** Çdo përdorues i autentikuar.

### `PUT /settings/company`
- **Qasja:** `role:admin`. Përditëson të dhënat e kompanisë, monedhën, normën tatimore dhe prefikset, me `audit_logs`.
