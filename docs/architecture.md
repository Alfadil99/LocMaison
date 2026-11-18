# Architecture LocMaison

Laravel MVC, Eloquent et PostgreSQL. Les pages sont des vues Blade; `public/css/platform.css` et `public/js/platform.js` portent la présentation et les interactions client. Les contrôleurs valident à nouveau les données au serveur. Les images sont enregistrées sur le disque public après redimensionnement GD.

```mermaid
erDiagram
    USERS ||--o{ LISTINGS : owns
    USERS ||--o{ BOOKINGS : requests
    USERS ||--o{ REVIEWS : writes
    USERS ||--o{ MESSAGES : sends
    USERS ||--o| AGENCIES : manages
    AGENCIES ||--o{ LISTINGS : publishes
    LISTINGS ||--o{ LISTING_PHOTOS : contains
    LISTINGS ||--o{ RENTAL_RATES : prices
    LISTINGS ||--o{ BOOKINGS : receives
    LISTINGS ||--o{ REVIEWS : collects
    LISTINGS }o--o{ AMENITIES : offers
    BOOKINGS ||--o| REVIEWS : may_receive
    USERS }o--o{ LISTINGS : favorites
    USERS ||--o{ CMS_PAGES : authors

    USERS { bigint id PK string role string status string email }
    AGENCIES { bigint id PK bigint user_id FK string status string slug }
    LISTINGS { bigint id PK bigint owner_id FK bigint agency_id FK string status string city }
    LISTING_PHOTOS { bigint id PK bigint listing_id FK string path }
    RENTAL_RATES { bigint id PK bigint listing_id FK string period decimal price }
    BOOKINGS { bigint id PK bigint listing_id FK bigint tenant_id FK bigint rate_id FK date starts_on date ends_on string status }
    AMENITIES { bigint id PK string name }
    REVIEWS { bigint id PK bigint listing_id FK bigint author_id FK bigint booking_id FK string status }
    CMS_PAGES { bigint id PK bigint author_id FK string slug boolean is_published }
    PARTNERS { bigint id PK string name boolean is_active }
    MESSAGES { bigint id PK bigint booking_id FK bigint listing_id FK bigint sender_id FK bigint recipient_id FK text body }
```

La création d’une réservation verrouille l’annonce dans une transaction, recalcule les unités depuis la période tarifaire et rejette toute demande qui chevauche une réservation en attente ou confirmée. Une annonce n’est publique que si elle est approuvée, active et, le cas échéant, liée à une agence approuvée.

Les tables `messages`, partenaires, services et pages CMS sont présentes. Les notifications externes et paiements ne sont pas configurés dans cette version.
