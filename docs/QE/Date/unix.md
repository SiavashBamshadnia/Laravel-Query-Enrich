# unix

`QE::unix($parameter)` converts a date or datetime to whole seconds since `1970-01-01 00:00:00 UTC`.
It accepts date and datetime strings, PHP `DateTimeInterface` values, and SQL date or datetime expressions such as column references.
Call `QE::unix()` to use the database's current time. An explicit `QE::unix(null)` or a `NULL` column value produces SQL `NULL`.

```php
use sbamtr\LaravelQueryEnrich\QE;

$books = Book::query()->select([
    'id',
    QE::unix(QE::c('created_at'))->as('created_at_unix'),
])->get();
```

Use UTC for dates without an offset and set the database session to UTC when you need portable results. MySQL and MariaDB interpret dates without an offset in the session time zone and retain the range limits of `UNIX_TIMESTAMP`. PostgreSQL uses the session time zone for strings without an offset and preserves the type of SQL date and datetime expressions. PHP date objects use their own time zone. Fractional input follows the precision of the database's date parser.
