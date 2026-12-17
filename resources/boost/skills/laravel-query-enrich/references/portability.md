# Database portability

## Match the connection

QE renders SQL for the driver under `database.connections[database.default]`. `mysql` and `mariadb` share a dialect, and `pgsql`, `sqlite`, and `sqlsrv` have their own. Selecting a connection with `DB::connection()` or setting a model's connection leaves QE's dialect selection tied to the configured default. Keep outer builders and subqueries on that default when using QE. For applications with multiple connections, verify the configuration and target connection before composing a QE expression.

Some SQLite functions use custom PHP callbacks registered on the default PDO connection. Registration is tracked per expression class in the PHP process. Test reconnects, separate in-memory databases, or long-running workers when those are part of the application's execution model.

## Keep identifiers and values distinct

- `QE::c()` quotes qualified identifier segments and `as()` quotes the alias. Use fixed application-defined names or map dynamic keys through an allowlist. These methods wrap identifier text, so keep user-supplied identifier strings out of them.
- QE escapes values inside expressions and renders them inline. Laravel's ordinary builder values still use bindings. QE treats numeric strings as numbers, so keep text identifiers such as zero-padded codes in native bound clauses where possible. QE also has special paths for timestamps, enums, and LIKE patterns. Verify these where preserving the exact type or text matters.
- `QE::raw($sql, $bindings)` keeps the supplied SQL dialect and substitutes escaped values into `?` placeholders. It emits SQL text with those values inline. For portable queries, use a supported QE expression or compose with native Laravel methods. If neither can reproduce the required behavior, identify the missing operation before introducing engine-specific SQL.

## Check function semantics

- `QE::date()` extracts the date. For buckets that use MySQL's `DATE_FORMAT`, preserve the original bucket boundaries and time zone before replacing it. `QE::dateDiff($left, $right)` uses left-minus-right order, and time components can affect the result differently across engines. For date arithmetic, pass a numeric amount and a `sbamtr\LaravelQueryEnrich\Date\Unit` case.
- Verify numeric precision and null behavior when using division, `greatest()`, or `least()`. PostgreSQL rejects a seed passed to `QE::rand()`.
- SQLite concatenation through `QE::concat()` or `QE::concatWS()` propagates nulls. String length and LIKE matching can vary by engine, collation, and input. The current `QE::rtrim()` implementation renders `ltrim()`. Check the installed version before choosing it for trailing-only trimming.

## Verify results on target engines

Use the query builder's `toSql()` and `getBindings()` locally to inspect the compiled query. QE values may already be present in the SQL text. Where available, Boost's Database Connections and Database Schema tools can help confirm the application driver and column types. Use existing application tests on the target databases to confirm results, including nulls, types, and date or string edge cases relevant to the query.
