## Login Credentials
To test the system, use these default accounts:

### Admin Panel
* **URL:** `/admin/login.php`
* **Username:** `admin` or `admin@example.com`
* **Password:** `password` 


### Student Panel
* **Username:** `student@example.com`
* **Password:** `123456`


## Installation (How to Run)
1.  **Download:** Clone this repository to your `htdocs` folder (XAMPP) or `www` folder (WAMP).
2.  **Database:**
    * Open phpMyAdmin.
    * Create a database named `mylittlecafe`.
    * Import `database/database.sql` from this folder.
3.  **Configure:**
    * Open `includes/db_connect.php`.
    * Ensure `$username` is "root" and `$password` is "" (default for XAMPP).