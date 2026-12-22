# Client & Business Management System (Projekti 03)

**Praktika Profesionale 2026/27 · Shkolla Digjitale Lipjan**  
**Afati i dorëzimit:** 31 janar 2027 · ora 23:59 (Europe/Pristina)  
**Stack:** React · Laravel · MySQL

---

## Përshkrimi

Platformë Full Stack për menaxhimin e marrëdhënieve me klientët (CRM), katalogut të shërbimeve, ofertave, kontratave, projekteve, detyrave, orëve të punës, faturimit, pagesave, shpenzimeve, ticket-eve të mbështetjes dhe portalit të klientit.

---

## Struktura e Projektit

```text
praktika-p3-blin-krasniqi/
├── backend/          # Laravel REST API, autorizimi, PDF, transaksionet & MySQL migrations/seeders
├── frontend/         # React SPA (ndërfaqja e stafit dhe portali i klientit)
├── docs/
│   ├── architecture/ # Vendimet teknike dhe analiza e platformave referuese
│   ├── er-diagram/   # Diagrami ER i databazës
│   ├── api/          # Dokumentimi i endpoint-eve dhe kodet e gabimit
│   └── testing/      # Raporti i testimit (T01–T20) dhe evidenca
├── .gitignore
└── README.md
```

---

## Rrjedha e Zhvillimit (Git)

- `development`: Dega kryesore e punës ditore (feature branches bashkohen këtu përmes Pull Request).
- `main`: Dega finale e dorëzimit dhe demonstrimit.

---

## Modulet Kryesore

1. **Autentikimi & Rolet:** Administrator, Sales Manager, Finance Manager, Project Manager, Employee, Client.
2. **CRM & Katalogu:** Klientët, kontaktet, komunikimet, dokumentet dhe produktet/shërbimet.
3. **Ofertat & Kontratat:** Gjenerimi i ofertave (`QUO-VITI-NUMËR`), PDF, aprovimi nga portali, kontratat.
4. **Faturimi & Pagesat:** Faturat (`INV-VITI-NUMËR`), llogaritjet me decimal në server, pagesat e pjesshme/të plota, bilancet dhe audit log.
5. **Projektet, Orët, Shpenzimet & Suporti:** Detyrat, Kanban, time tracking, shpenzimet dhe support tickets.
6. **Portali i Klientit & Raportet:** Qasje e izoluar për klientin, dashboard sipas rolit, eksport CSV.

---

## Instalimi (Do të plotësohet me nisjen e implementimit)

### Backend (`backend/`)
- PHP 8.2+, Composer, MySQL
- Kopjo `backend/.env.example` në `backend/.env`

### Frontend (`frontend/`)
- Node.js 20+, npm
- Kopjo `frontend/.env.example` në `frontend/.env`
