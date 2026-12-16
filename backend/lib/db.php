<?php
/**
 * db.php — PDO-SQLite-Verbindung + automatische Schema-Erstellung.
 */

declare(strict_types=1);

function pu_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = pu_config();
    $path = $cfg['db_path'] ?? (DATA_DIR . '/anfragen.sqlite');

    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }

    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');

    pu_db_migrate($pdo);

    return $pdo;
}

function pu_db_migrate(PDO $pdo): void
{
    $sql = <<<SQL
CREATE TABLE IF NOT EXISTS anfragen (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    ref          TEXT    NOT NULL UNIQUE,
    angelegt_am  TEXT    NOT NULL,
    status       TEXT    NOT NULL DEFAULT 'neu',
    auszug       TEXT    NOT NULL,
    einzug       TEXT    NOT NULL,
    flaeche      TEXT    NOT NULL DEFAULT '',
    leistung     TEXT    NOT NULL,
    termin       TEXT    NOT NULL DEFAULT '',
    name         TEXT    NOT NULL,
    telefon      TEXT    NOT NULL,
    email        TEXT    NOT NULL,
    nachricht    TEXT    NOT NULL DEFAULT '',
    ip_hash      TEXT    NOT NULL DEFAULT '',
    mail_status  TEXT    NOT NULL DEFAULT 'pending',
    user_agent   TEXT    NOT NULL DEFAULT ''
)
SQL;
    $pdo->exec($sql);

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_anfragen_status ON anfragen(status)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_anfragen_angelegt ON anfragen(angelegt_am)');

    $pdo->exec('CREATE TABLE IF NOT EXISTS rate_limits (ip_hash TEXT NOT NULL, ts INTEGER NOT NULL)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_rate_ip ON rate_limits(ip_hash, ts)');

    pu_db_add_column($pdo, 'anfragen', 'mail_status_customer', "TEXT NOT NULL DEFAULT 'pending'");
    pu_db_add_column($pdo, 'anfragen', 'angebot_token', "TEXT NOT NULL DEFAULT ''");
    pu_db_add_column($pdo, 'anfragen', 'angebot_json', "TEXT NOT NULL DEFAULT ''");
}

/**
 * Fügt eine Spalte hinzu, falls sie noch nicht existiert (idempotente Migration).
 */
function pu_db_add_column(PDO $pdo, string $table, string $column, string $definition): void
{
    $cols = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll();
    foreach ($cols as $col) {
        if (($col['name'] ?? '') === $column) {
            return;
        }
    }
    $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
}

/** Erlaubte Statuswerte zentral definieren. */
function pu_statuses(): array
{
    return [
        'neu'           => 'Neu',
        'in_bearbeitung' => 'In Bearbeitung',
        'erledigt'      => 'Erledigt',
        'abgelehnt'     => 'Abgelehnt',
    ];
}
