# Diagrami ER — Client & Business Management System (Java 1–2)

Ky dokument përshkruan entitetet e implementuara deri në Ditën 3 (Identiteti, Rolet, Audit Log, dhe CRM: Klientët, Kontaktet, Komunikimet, Dokumentet).

```mermaid
erDiagram
    users ||--o{ user_roles : has
    roles ||--o{ user_roles : assigned_to
    users ||--o{ audit_logs : triggers
    users ||--o{ clients : owns
    clients ||--o{ contacts : has
    clients ||--o{ communications : logs
    users ||--o{ communications : writes
    clients ||--o{ client_documents : stores
    users ||--o{ client_documents : uploads

    users {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        boolean is_active
        timestamp email_verified_at
        string remember_token
        timestamps created_updated
    }

    roles {
        bigint id PK
        string name
        string slug UK
        string description
        timestamps created_updated
    }

    user_roles {
        bigint id PK
        bigint user_id FK
        bigint role_id FK
        timestamps created_updated
    }

    company_settings {
        bigint id PK
        string company_name
        string business_id
        string email
        string phone
        string address
        string city
        string country
        string currency
        decimal default_tax_rate
        string quotation_prefix
        string invoice_prefix
        string logo_path
        timestamps created_updated
    }

    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
        string ip_address
        string user_agent
        timestamp created_at
    }

    clients {
        bigint id PK
        string name
        enum type
        string business_id
        string email
        string phone
        string address
        string city
        string country
        enum status
        bigint owner_id FK
        bigint user_id FK
        text notes
        timestamp archived_at
        timestamps created_updated
    }

    contacts {
        bigint id PK
        bigint client_id FK
        string name
        string role
        string email
        string phone
        boolean is_primary
        timestamps created_updated
    }

    communications {
        bigint id PK
        bigint client_id FK
        bigint user_id FK
        enum type
        timestamp communicated_at
        text summary
        boolean is_internal
        timestamps created_updated
    }

    client_documents {
        bigint id PK
        bigint client_id FK
        bigint uploaded_by FK
        string name
        string category
        string file_path
        string original_name
        string mime_type
        bigint file_size
        boolean is_visible_to_client
        timestamps created_updated
    }
```
