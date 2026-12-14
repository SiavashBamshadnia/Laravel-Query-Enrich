# Select representative rows and backfill data

Examples use the `DB` and `QE` imports in `SKILL.md`.

## Pick one complete row per group

Select the minimum ID for each group in a subquery. Fetch the full rows with `whereIn()`. This makes the choice deterministic without selecting ungrouped columns in the grouped query.

```php
use App\Models\Reaction;

$representativeIds = DB::table('reactions')
    ->select(
        QE::min(QE::c('reactions.id'))
            ->as('id'),
    )
    ->groupBy('reactions.category_id');

$representatives = Reaction::query();
$representatives->whereIn($representatives->getModel()->getQualifiedKeyName(), $representativeIds);
```

Test that each category returns the row with the smallest ID and that the other selected columns come from that same row. In deduplication, group by every column in the planned unique key and verify the retained IDs before changing data. Check the target engine's rules before using a same-table subquery in a delete.

## Backfill a column from each row's current value

Use a column expression as the update value. Keep the affected-row filter in the builder. For a backfill, a null check preserves existing publication timestamps and makes repeated runs harmless.

```php
$updatedComments = DB::table('comments')
    ->where('status', 'approved')
    ->whereNull('published_at')
    ->update([
        'published_at' => QE::c('updated_at'),
    ]);
```

Test two approved comments with different timestamps, an approved comment with a publication date, and a pending comment. For a joined update, qualify the source column and verify the target grammar exposes the joined source in the update expression. Framework and engine support for joined updates differs.

## Replace a stored class-name prefix

Use `QE::replace()` for the per-row transformation and restrict the update to known legacy types. Define which types should change before running the migration.

```php
$legacyTypes = [
    'App\\Legacy\\Article',
    'App\\Legacy\\Comment',
];

$updatedActivities = DB::table('activities')
    ->whereIn('subject_type', $legacyTypes)
    ->update([
        'subject_type' => QE::replace(
            QE::c('subject_type'),
            'App\\Legacy\\',
            'App\\Models\\',
        ),
    ]);
```

Test that both legacy types change, an unrelated type stays intact, and a second run updates zero rows.
