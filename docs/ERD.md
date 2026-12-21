# TravelExplore — Entity Relationship Diagram (ERD)

This document describes the existing schema in `travel_explore.sql`. The Milestone 3 implementation uses these six tables without changing their columns.

- **PK** means Primary Key.
- **FK** means Foreign Key.
- **UK** means Unique Key.

```mermaid
erDiagram
    USERS ||--o{ GUIDES : authors
    USERS ||--o{ FAVORITES : saves
    DESTINATIONS ||--o{ FAVORITES : appears_in
    USERS ||--o{ REVIEWS : writes
    DESTINATIONS ||--o{ REVIEWS : receives
    USERS ||--o{ BOOKINGS : creates
    DESTINATIONS ||--o{ BOOKINGS : selected_for

    USERS {
        int user_id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        timestamp created_at
    }
    DESTINATIONS {
        int destination_id PK
        varchar name
        varchar country
        varchar category
        text description
        decimal estimated_budget
    }
    GUIDES {
        int guide_id PK
        int author_id FK
        varchar title
        text content
        timestamp created_at
    }
    FAVORITES {
        int favorite_id PK
        int user_id FK
        int destination_id FK
        timestamp created_at
    }
    REVIEWS {
        int review_id PK
        int user_id FK
        int destination_id FK
        int rating
        text comment
        timestamp created_at
    }
    BOOKINGS {
        int booking_id PK
        int user_id FK
        int destination_id FK
        date start_date
        date end_date
        varchar status
    }
```

## Entities

1. **USERS** — registered user records. `email` is unique and `password_hash` stores a password hash, never a plain-text password.
2. **DESTINATIONS** — travel destinations and their estimated budget.
3. **GUIDES** — travel guides. `author_id` references `users.user_id`.
4. **FAVORITES** — links users to saved destinations. A unique constraint prevents a user from saving the same destination twice.
5. **REVIEWS** — user ratings and comments for destinations. The database constraint limits `rating` to 1–5.
6. **BOOKINGS** — user trip bookings with start date, end date, and status.

## Relationships

- One user can author many guides; each guide has one author.
- One user can save many destinations; one destination can be saved by many users.
- One user can write many reviews; one destination can receive many reviews.
- One user can create many bookings; a destination can be associated with many bookings.
- `FAVORITES` resolves the many-to-many relationship between users and destinations.

## Database constraints

- `users.email` is unique.
- Foreign keys reference the users and destinations tables with `ON DELETE CASCADE`.
- `favorites(user_id, destination_id)` is unique.
- `reviews.rating` is constrained to the range 1–5.
- The service layer additionally validates booking date order and allowed booking statuses (`pending`, `confirmed`, `cancelled`).

## Diagram image

`ERD.png` is retained from the earlier milestone as a visual reference. This Markdown diagram and `travel_explore.sql` are the authoritative source for the exact implemented columns.
