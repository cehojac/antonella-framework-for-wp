<?php

namespace CH\Models;

defined('ABSPATH') or exit;

/**
 * Lightweight base model backed by $wpdb (no ORM dependency).
 *
 * Strategy per v2 spec: plain $wpdb models by default; an optional
 * Eloquent module may replace this layer when the plugin needs a
 * full ORM.
 *
 * Usage:
 *   class Book extends Model { protected static string $table = 'books'; }
 *   Book::find(1); Book::insert(['title' => 'x']);
 *
 * Table names are resolved with the site prefix: 'books' -> 'wp_books'.
 * Declare the table in config/database.php so Install creates it.
 */
abstract class Model
{
    /** Table name WITHOUT the WP prefix (e.g. 'books'). */
    protected static string $table = '';

    /** Primary key column. */
    protected static string $primary_key = 'id';

    protected static function db(): \wpdb
    {
        global $wpdb;
        return $wpdb;
    }

    /** Fully-prefixed table name. */
    public static function table(): string
    {
        return static::db()->prefix . static::$table;
    }

    /** SQL identifier validation — column names must be plain identifiers. */
    protected static function validIdent(string $ident): string
    {
        if (!preg_match('/^[A-Za-z_]\w*$/', $ident)) {
            throw new \InvalidArgumentException('Invalid SQL identifier: ' . var_export($ident, true)); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception message for developers, never printed to output
        }
        return $ident;
    }

    /**
     * Find a row by primary key.
     *
     * @return array<string,mixed>|null
     */
    public static function find(int|string $id): ?array
    {
        $row = static::db()->get_row(
            static::db()->prepare(
                'SELECT * FROM %i WHERE %i = %s LIMIT 1',
                static::table(),
                static::validIdent(static::$primary_key),
                $id
            ),
            ARRAY_A
        );
        return $row ?: null;
    }

    /**
     * Fetch rows matching a column/value, or all rows when no filter given.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function where(?string $column = null, mixed $value = null, int $limit = 0): array
    {
        $sql = 'SELECT * FROM %i';
        $params = [static::table()];
        if ($column !== null) {
            // %i for the identifier — request-driven column names are a
            // sink without it; validIdent rejects anything non-identifier.
            $sql .= ' WHERE %i = %s';
            $params[] = static::validIdent($column);
            $params[] = $value;
        }
        if ($limit > 0) {
            $sql .= ' LIMIT %d';
            $params[] = $limit;
        }
        return static::db()->get_results(static::db()->prepare($sql, ...$params), ARRAY_A) ?: [];
    }

    /**
     * Insert a row. Returns the inserted ID or false on failure.
     */
    public static function insert(array $data): int|false
    {
        return static::db()->insert(static::table(), $data) ? (int) static::db()->insert_id : false;
    }

    /**
     * Update a row by primary key. Returns affected rows or false on failure.
     */
    public static function update(int|string $id, array $data): int|false
    {
        return static::db()->update(static::table(), $data, [static::$primary_key => $id]);
    }

    /**
     * Delete a row by primary key. Returns affected rows or false on failure.
     */
    public static function delete(int|string $id): int|false
    {
        return static::db()->delete(static::table(), [static::$primary_key => $id]);
    }
}
