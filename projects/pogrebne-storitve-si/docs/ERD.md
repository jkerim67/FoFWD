# Entity-Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ ORDERS : creates
    SERVICES ||--o{ ORDERS : includes
    LOCATIONS ||--o{ ORDERS : hosts
    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        enum role
    }
    SERVICES {
        int id PK
        varchar name
        text description
        decimal price
    }
    LOCATIONS {
        int id PK
        varchar name
        varchar address
        varchar city
    }
    ORDERS {
        int id PK
        int user_id FK
        int service_id FK
        int location_id FK
        date date
        varchar status
    }
    PRICE_LISTS {
        int id PK
        varchar name
        varchar item
        decimal price
    }
```
