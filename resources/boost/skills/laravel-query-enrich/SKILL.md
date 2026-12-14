---
name: laravel-query-enrich
description: Builds and refactors portable database expressions in Laravel with sbamtr/laravel-query-enrich. Use for grouped reports, CASE projections, conditional sorting, and bulk backfills that need computed SQL expressions inside Eloquent or query builder. Also use when replacing handwritten SQL in DB::raw, selectRaw, or whereRaw, editing QE expressions, or moving queries between database engines.
---

# Laravel Query Enrich

Keep the query in Eloquent or Laravel's query builder. Use native builder methods for ordinary comparisons, joins, null checks, membership, grouping, and existence filters. Use `QE` for expressions the builder cannot express directly, such as computed projections and database-side arithmetic. Match the behavior of the query being replaced, including aliases, selected columns, grouping, null handling, and which rows match.

## Compose expressions

Import `sbamtr\LaravelQueryEnrich\QE`. Inside a QE expression, `QE::c($products->qualifyColumn('sku'))` refers to a column. Pass a literal or a variable such as `$sku` directly when it represents a value. Qualify columns in joins and correlated subqueries. Use application-defined or allowlisted identifiers and aliases.

Pass QE expressions directly to the builder call that uses them. Start from an Eloquent model when the query should apply its scopes or return models. In Eloquent, use `qualifyColumn()` for model columns and `getQualifiedKeyName()` for the primary key. Use `whereKey()` when filtering a model by its primary key.

```php
use App\Models\Author;
use Illuminate\Support\Facades\DB;
use sbamtr\LaravelQueryEnrich\Date\Unit;
use sbamtr\LaravelQueryEnrich\QE;

$authors = Author::query();

$authors
    ->select($authors->getModel()->getQualifiedKeyName())
    ->addSelect(
        QE::concatWS(
            ' ',
            QE::c($authors->qualifyColumn('first_name')),
            QE::c($authors->qualifyColumn('last_name')),
        )
            ->as('full_name'),
    )
    ->where(
        $authors->qualifyColumn('created_at'),
        '>=',
        QE::subDate(QE::now(), 7, Unit::DAY),
    );

$matchingAuthors = DB::table('authors')
    ->whereRaw(
        QE::startsWith(QE::c('last_name'), 'Wal')
            ->toSql(),
    );
```

Pass QE expressions directly to `select()` or `addSelect()` and use `as()` for projected names. Prefer `where($columnOrExpression, $operator, $value)` for comparisons with runtime values so Laravel binds them. QE renders values inside its own expressions as SQL literals. For a complete QE predicate, pass its `toSql()` result to `whereRaw()` or `orWhereRaw()`. Keep aliases off predicates and nested expressions. Avoid `QE::raw()` for portable queries.

## Verify the behavior

- Confirm the target builder uses the application's configured default connection. QE uses that configuration to choose the dialect and uses the default connection for escaping and SQLite function registration.
- Check the SQL and builder bindings for the target engine. Test returned rows or values on each database engine the application needs to support, especially when replacing queries that depend on date boundaries, collation, nulls, or numeric precision.
- Check the installed package source at `vendor/sbamtr/laravel-query-enrich/src/QE.php` and the mapped class if a signature or engine behavior is unclear.

## References

- [Build a grouped report](references/reports.md) for daily counts, read status, correlated profile classification, and reaction summaries.
- [Sort catalog results](references/sorting.md) for nulls-last ordering, visible variant prices, and preserving an existing ranking.
- [Select representative rows and backfill data](references/data-changes.md) for one row per group, column-to-column updates, and bulk string replacements.
- [Predicates, CASE, and subqueries](references/conditions.md) for composed filters, conditional projections, and correlated existence checks.
- [Database portability](references/portability.md) for connection selection, escaping, and verification across engines.
