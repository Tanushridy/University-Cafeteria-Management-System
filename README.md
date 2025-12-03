## Installation (How to Run)
1.  **Download:** Clone this repository to your `htdocs` folder (XAMPP) or `www` folder (WAMP).
2.  **Database:**
    * Open phpMyAdmin.
    * Create a database named `mylittlecafe`.
    * Import `database/database.sql` from this folder.
3.  **Configure:**
    * Open `includes/db_connect.php`.
    * Ensure `$username` is "root" and `$password` is "" (default for XAMPP).



## 🔐 Login Credentials
To test the system, use these default accounts:

### Admin Panel
* **URL:** `/admin/login.php`
* **Username:** `admin` or `admin@example.com`
* **Password:** `password` 


### Student Panel
* **Username:** `student@example.com`
* **Password:** `123456`




## 📊 Database Architecture
```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    USERS ||--o{ USER_DISCOUNTS : uses
    USERS ||--o{ DISCOUNT_USAGE : tracks

    CATEGORIES ||--o{ FOODS : contains

    FOODS ||--o{ ORDER_ITEMS : "included in"
    FOODS ||--o{ FOOD_REVIEWS : "has reviews"
    FOODS ||--o{ DISCOUNT_FOODS : "eligible for"

    ORDERS ||--|{ ORDER_ITEMS : contains
    ORDERS ||--o{ USER_DISCOUNTS : "applies coupon"
    ORDERS ||--o{ DISCOUNT_USAGE : "logs usage"

    DISCOUNTS ||--o{ DISCOUNT_FOODS : "specific items"
    DISCOUNTS ||--o{ USER_DISCOUNTS : "redeemed in"
    DISCOUNTS ||--o{ DISCOUNT_USAGE : "usage log"

    USERS {
        int id PK
        string username
        enum role "admin, student, guest"
    }

    ORDERS {
        int id PK
        int user_id FK
        enum status "pending, completed"
        decimal total_amount
    }

    FOODS {
        int id PK
        string name
        decimal price
        int category_id FK
    }

    DISCOUNTS {
        int id PK
        string code
        enum type "percentage, fixed"
        datetime start_date
        datetime end_date
    }

    DISCOUNT_FOODS {
        int id PK
        int discount_id FK
        int food_id FK
    }
```
