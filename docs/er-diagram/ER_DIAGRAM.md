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
    categories ||--o{ products_services : groups
    clients ||--o{ quotations : receives
    quotations ||--o{ quotation_items : contains
    products_services ||--o{ quotation_items : referenced_in
    quotations ||--o{ quotation_history : tracks
    clients ||--o{ contracts : signs
    quotations ||--o{ contracts : originates
    contracts ||--o{ contract_history : tracks
    clients ||--o{ invoices : billed_to
    quotations ||--o{ invoices : converted_from
    invoices ||--o{ invoice_items : contains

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

    categories {
        bigint id PK
        string name
        string slug UK
        string description
        boolean is_active
        timestamps created_updated
    }

    products_services {
        bigint id PK
        bigint category_id FK
        string code UK
        string name
        enum type
        string unit
        decimal price
        decimal tax_rate
        text description
        boolean is_active
        timestamps created_updated
    }

    quotations {
        bigint id PK
        string quotation_number UK
        int version
        bigint parent_quotation_id FK
        bigint client_id FK
        bigint contact_id FK
        bigint created_by FK
        date issue_date
        date valid_until
        enum status
        decimal discount_percent
        decimal subtotal
        decimal discount_amount
        decimal net_total
        decimal tax_total
        decimal total
        timestamps created_updated
    }

    quotation_items {
        bigint id PK
        bigint quotation_id FK
        bigint product_service_id FK
        string item_code
        string name
        string unit
        decimal quantity
        decimal unit_price
        decimal discount_percent
        decimal tax_rate
        decimal line_net
        decimal line_tax
        decimal line_total
        timestamps created_updated
    }

    quotation_history {
        bigint id PK
        bigint quotation_id FK
        bigint user_id FK
        string action
        string from_status
        string to_status
        text comment
        timestamp created_at
    }

    contracts {
        bigint id PK
        string contract_number UK
        bigint client_id FK
        bigint quotation_id FK
        bigint owner_id FK
        string title
        date start_date
        date end_date
        decimal value
        enum status
        boolean is_visible_to_client
        string document_path
        timestamps created_updated
    }

    contract_history {
        bigint id PK
        bigint contract_id FK
        bigint user_id FK
        string from_status
        string to_status
        text comment
        timestamp created_at
    }

    invoice_sequences {
        smallint year PK
        int last_number
        timestamps created_updated
    }

    invoices {
        bigint id PK
        string invoice_number UK
        bigint client_id FK
        bigint quotation_id FK
        bigint created_by FK
        date issue_date
        date due_date
        enum status
        enum payment_status
        decimal total
        decimal paid_amount
        decimal balance_due
        json company_snapshot
        json client_snapshot
        timestamps created_updated
    }

    invoice_items {
        bigint id PK
        bigint invoice_id FK
        bigint product_service_id FK
        string item_code
        string name
        decimal quantity
        decimal unit_price
        decimal tax_rate
        decimal line_net
        decimal line_tax
        decimal line_total
        timestamps created_updated
    }
```
