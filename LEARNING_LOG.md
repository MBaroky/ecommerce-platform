# Engineering & Architecture Learning Log

> Format: Problem -> Messy Code -> Refactor -> Official Name(s) -> 30-Sec Interview Pitch

### Log Entry #1: Custom PHP-FPM Docker Image & Multi-Stage Copy

* **What I Built / Fixed:**
  Built a custom Docker image for Laravel with PHP 8.3-FPM, PostgreSQL drivers (`pdo_pgsql`), and Composer, and fixed a Linux Docker socket permission error.

* **The Problem / Challenge:**
  Default PHP images don't include PostgreSQL drivers or Composer, and running `docker build` initially failed with `permission denied` on `/var/run/docker.sock`.

* **The Solution:**
  Chained `apt-get` installs and cleanup into a single `RUN` layer to keep the image small, pulled Composer directly from `composer:2` using `COPY --from`, and added my Linux user to the `docker` group (`usermod -aG docker $USER`).

* **Official Engineering Terminology:**
  Docker Image Layering, Multi-Stage Copy (`COPY --from`), FastCGI Process Manager (PHP-FPM), Unix Domain Socket Permissions.

* **30-Second Interview Explanation:**
  "Instead of installing PHP locally, I built a custom PHP-FPM Docker image. I chained package installation and cache cleanup into one `RUN` instruction to minimize image layers, and used a multi-stage `COPY --from=composer:2` to pull in Composer cleanly without bloating the container."

### Log Entry #2: Docker Networking, Reverse Proxy & Linux File Permissions

* **What I Built / Fixed:**
  Wired Nginx, PHP-FPM, and PostgreSQL on a private Docker network, connected Laravel to PostgreSQL, and fixed an HTTP 500 error caused by container file permissions.

* **The Problem / Challenge:**
  `php artisan migrate` worked (running as `root` via `docker compose exec`), but hitting `localhost:8000` returned `500 Internal Server Error` because PHP-FPM runs web requests as `www-data` and couldn't write to `storage/` or `bootstrap/cache/`.

* **The Solution:**
  Used Docker's internal DNS (`DB_HOST=db` and `fastcgi_pass app:9000`) to connect containers without hardcoded IPs, and granted `www-data` group write access (`chown -R $USER:www-data` and `chmod -R 775`) instead of using insecure `chmod 777`.

* **Official Engineering Terminology:**
  Reverse Proxy, Front Controller Pattern, Container Service Discovery (Docker DNS), Principle of Least Privilege (POSIX Permissions).

* **30-Second Interview Explanation:**
  "When containerizing Laravel with Nginx and PHP-FPM, CLI migrations succeeded as root while web requests failed with a 500 error because PHP-FPM runs as `www-data`. Instead of opening everything with `chmod 777`, I applied the Principle of Least Privilege by assigning `www-data` group ownership with `775` permissions strictly to `storage/` and `bootstrap/cache/`."

### Log Entry #3: Relational Schema Design, Exact Money Types & Denormalization

* **What I Built / Fixed:**
  Designed and migrated the core e-commerce PostgreSQL schema (`categories`, `products`, `orders`, `order_items`, and `users.role`).

* **The Problem / Challenge:**
  Storing prices as floats causes rounding drift, deleting referenced records can corrupt order history, and reading current product prices for old orders breaks historical invoices when prices change.

* **The Solution:**
  Used `DECIMAL(10,2)` (`numeric(10,2)`) for exact money calculations, enforced `ON DELETE RESTRICT` on products/categories and `ON DELETE CASCADE` on order items, and stored a `unit_price` snapshot on `order_items`.

* **Official Engineering Terminology:**
  Third Normal Form (3NF), Intentional Denormalization, Referential Integrity (`RESTRICT` vs `CASCADE`), Self-Referencing Foreign Key, Idempotency Key.

* **30-Second Interview Explanation:**
  "When designing the e-commerce schema in PostgreSQL, I used `DECIMAL(10,2)` instead of floats to avoid binary rounding errors, protected historical data with `ON DELETE RESTRICT`, and intentionally broke 3NF by storing a `unit_price` snapshot on `order_items` so future price updates never alter past invoices."

### Log Entry #4: Eloquent ORM, Mass Assignment & Batch Insertion

* **What I Built / Fixed:**
  Created Eloquent models (`Category`, `Product`, `Order`, `OrderItem`, and updated `User`) with typed relationships and casts, plus Factories and a DatabaseSeeder populating 5,000 products.

* **The Problem / Challenge:**
  Calling `create()` 5,000 times inside a seeder fires 5,000 separate SQL `INSERT` queries, which slows down database setup. Without explicit whitelists and casts, user input could overwrite restricted columns (like `role`) and PostgreSQL values return as raw types.

* **The Solution:**
  Used `make()` to build 500 records in PHP memory and `Product::insert()` to write them in chunks (10 SQL queries instead of 5,000). Added `$fillable` whitelists and `casts()` on every model, and verified the `Category` ↔ `Product` relation in Tinker.

* **Official Engineering Terminology:**
  Active Record Pattern (ORM), Mass Assignment Protection, Batch Insertion (Bulk Insert), Type Casting, Factory Pattern.

* **30-Second Interview Explanation:**
  "When seeding 5,000 products for SQL benchmarking, calling Eloquent's `create()` in a loop would have executed 5,000 separate `INSERT` statements. Instead, I used the Factory pattern with `make()` in memory and chunked `insert()` calls to cut it down to 10 bulk queries, while enforcing Mass Assignment protection with `$fillable` and strict type casting on all models."

### Log Entry #5: Stateless Token Authentication with Laravel Sanctum

* **What I Built / Fixed:**
  Installed Laravel Sanctum (`install:api`), enabled `routes/api.php`, added `HasApiTokens` to `User`, and implemented `POST /api/register`, `POST /api/login`, and `POST /api/logout`.

* **The Problem / Challenge:**
  APIs need stateless authentication without relying on browser session cookies, while preventing privilege escalation during signup and ensuring logout immediately invalidates the active token.

* **The Solution:**
  Hardcoded `'role' => 'customer'` on registration, verified credentials with `Hash::check()` (returning `401 Unauthorized` on mismatch and `422 Unprocessable Content` on validation errors), issued Bearer tokens via `createToken()`, and revoked only the active session on logout using `$request->user()->currentAccessToken()->delete()`.

* **Official Engineering Terminology:**
  Stateless Authentication, Bearer Token, Password Hashing (`bcrypt`/`Argon2`), Token Revocation, HTTP Status Semantics (`201`, `401`, `422`).

* **30-Second Interview Explanation:**
  "I implemented stateless API authentication using Laravel Sanctum. Registration enforces validation and hardcodes the `customer` role to prevent privilege escalation, login verifies hashed passwords with `Hash::check()` before issuing a Bearer token, and logout revokes only the current token via `currentAccessToken()->delete()` so other devices stay signed in."