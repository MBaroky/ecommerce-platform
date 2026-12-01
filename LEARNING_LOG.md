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