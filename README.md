# Battleships
Web app dev project to make a fully working online multiplayer Battleships game

## Run locally

Use PHP 8.0 or newer with the `pdo_sqlite` extension enabled. Start the server from the project directory.

```bash
 php -S localhost:8000
```

The SQLite database is created on first use in `Battleships-data/users.sqlite`, next to the web root. Set `BATTLESHIPS_DB_PATH (auth.php)` to an absolute path outside the web root to use a different location. PHP needs write access to the database directory.

