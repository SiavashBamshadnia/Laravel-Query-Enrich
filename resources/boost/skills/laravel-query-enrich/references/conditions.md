# Predicates, CASE, and subqueries

Examples use the imports in `SKILL.md`.

## Comparisons and grouping

- `QE::condition($left, $right)` means equality. `QE::condition($left, $operator, $right)` accepts `=`, `<>`, `!=`, `<`, `>`, `<=`, `>=`, `like`, `not like`, `is`, `is not`, `in`, and `not in`. Use lowercase operator keywords. Pass a non-empty array of values for `in` and `not in`.
- `QE::and(...$conditions)` and `QE::or(...$conditions)` group predicates. `QE::not($predicate)` prefixes `NOT`; use a grouped predicate when negating a compound expression. Use `QE::isNull($expression)` or `QE::condition($expression, 'is not', null)` to test nullability inside QE expressions.
- For a mixed filter, use a Laravel `where()` closure to preserve grouping and keep ordinary values in builder bindings. For column-to-column comparisons in ordinary builder clauses, use `whereColumn()`.

## Conditional projections

`QE::case()` accepts `when($left, $right)`, `when($left, $operator, $right)`, and `when()` with one or more `QE::condition(...)` expressions joined by AND. A single `QE::isNull(...)` is also supported. Follow each `when()` with `then()` and add `else()` when a fallback is needed. Use compatible result types across branches.

```php
use App\Models\Book;

$books = Book::query();

$books
    ->select(
        $books->getModel()->getQualifiedKeyName(),
        QE::case()
            ->when(QE::c($books->qualifyColumn('price')), '>', 100)
            ->then('expensive')
            ->when(
                QE::condition(QE::c($books->qualifyColumn('price')), '>', 50),
                QE::condition(QE::c($books->qualifyColumn('price')), '<=', 100),
            )
            ->then('moderate')
            ->else('affordable')
            ->as('price_category'),
    );
```

For two branches, `QE::if(QE::condition(...), $then, $else)` is supported. SQLite and PostgreSQL implement it through CASE and inherit the `when()` parser's restrictions. That parser rejects a lone `QE::and()`, `QE::or()`, `QE::not()`, or `QE::exists()` expression. Use consecutive CASE branches for OR logic with a common result. `QE::coalesce(...$expressions)` selects the first non-null value.

For a listing category based on multiple attributes, pass one `QE::condition()` per attribute and order CASE branches from highest to lowest precedence. For membership checks, pass a non-empty list of allowed values as the third argument to `QE::condition($column, 'in', $values)`. QE normalizes backed enums to their values and unit enums to their names. Test a listing that matches more than one branch to confirm which category wins.

## Correlated existence

Use `whereExists()` for a native existence filter. Use `QE::exists($builder)` when existence is a projected value. It takes a Query Builder or Eloquent Builder and embeds the subquery. Correlate it with `whereColumn()` so both operands are identifiers.

```php
use App\Models\Author;
use App\Models\Book;

$authors = Author::query();

$authors
    ->select(
        $authors->getModel()->getQualifiedKeyName(),
        QE::exists(
            Book::query()
                ->whereColumn(
                    (new Book())->qualifyColumn('author_id'),
                    $authors->getModel()->getQualifiedKeyName(),
                ),
        )
            ->as('has_books'),
    );
```

SQL Server renders aliased `exists()`, `isNull()`, `condition()`, and the string predicates as `CASE` expressions returning `1` or `0`. Use `and()`, `or()`, and `not()` in filters. Projecting those three operators directly is unsupported on SQL Server.

An existing `when(QE::raw(QE::exists($subquery)))` relies on converting the expression to SQL before the CASE parser sees it. `QE::raw()` counts question marks as placeholders, so the wrapper can fail even when a question mark is part of a rendered value. For grouped reports, derive the existence flag from a left-joined set of matching IDs.
