<?php
/**
 * Returns a client-safe message for a caught Throwable.
 *
 * Since PHP 8.1, mysqli throws mysqli_sql_exception on driver errors by
 * default (no mysqli_report() call in this codebase disables that), so a
 * plain `catch (Exception $e)` around any DB call can receive a raw MySQL
 * error string (table/column names, SQL fragments, etc.) instead of one of
 * this app's own, intentionally safe, validation messages. This helper lets
 * every message pass through except that one case, which falls back to a
 * generic message instead.
 *
 * Callers are still responsible for error_log()-ing $e->getMessage() for
 * diagnostics; this function only decides what the client gets to see.
 */
function safeErrorMessage(\Throwable $e, string $fallback = 'An error occurred. Please try again later.'): string
{
    if ($e instanceof \mysqli_sql_exception) {
        return $fallback;
    }
    return $e->getMessage();
}
