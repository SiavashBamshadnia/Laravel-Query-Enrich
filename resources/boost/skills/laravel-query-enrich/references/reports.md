# Build a grouped report

Examples use the `DB` and `QE` imports in `SKILL.md`. Keep ordinary filters in Laravel so their values stay bound. `QE::count()` counts rows. `QE::count(QE::c('user_id'))` counts only rows with a non-null `user_id`.

## Count orders per day

Filter the original timestamp, then group by the computed day. Group using the unaliased expression so the query works on engines that reject a projection alias in `GROUP BY`. `as()` mutates the expression instance.

```php
use App\Models\Order;

$dailyOrders = Order::query();

$dailyOrders
    ->whereBetween($dailyOrders->qualifyColumn('created_at'), [$from, $through])
    ->select(
        QE::date(QE::c($dailyOrders->qualifyColumn('created_at')))
            ->as('order_date'),
        QE::count()
            ->as('order_count'),
    )
    ->groupBy(QE::date(QE::c($dailyOrders->qualifyColumn('created_at'))));
```

Test that orders on either side of midnight land in the expected bucket in the report's time zone. `whereBetween()` includes both endpoints. Use `>= $from` and `< $until` when the end is exclusive.

## Count read and unread notifications

Keep the user filter inside the left join so notifications without a reader row for that user survive. This join assumes one reader row per notification and user.

```php
$counts = DB::query()
    ->fromSub(
        DB::table('notifications')
            ->leftJoin('notification_readers', function ($join) use ($userId) {
                $join->on('notification_readers.notification_id', '=', 'notifications.id')
                    ->where('notification_readers.user_id', '=', $userId);
            })
            ->select(
                QE::case()
                    ->when(QE::isNull(QE::c('notification_readers.read_at')))
                    ->then('unread')
                    ->else('read')
                    ->as('status'),
            ),
        'classified_notifications',
    )
    ->select(
        'status',
        QE::count()
            ->as('notification_count'),
    )
    ->groupBy('status')
    ->pluck('notification_count', 'status')
    ->all();

$counts += ['read' => 0, 'unread' => 0];
```

Test that a notification read only by another user counts as unread and that a missing bucket is zero.

## Group users by related-profile existence

Build a distinct set of related user IDs for the left join, then classify each user using the nullable join result. Project the classification in a derived table so the outer query can group by the resulting column.

```php
$profileOwners = DB::table('legal_profiles')
    ->select('user_id')
    ->distinct();

$usersByType = DB::query()
    ->fromSub(
        DB::table('users')
            ->leftJoinSub($profileOwners, 'profile_owners', function ($join) {
                $join->on('profile_owners.user_id', '=', 'users.id');
            })
            ->select(
                QE::case()
                    ->when(QE::isNull(QE::c('profile_owners.user_id')))
                    ->then('individual')
                    ->else('organization')
                    ->as('profile_type'),
            ),
        'classified_users',
    )
    ->select(
        'profile_type',
        QE::count()
            ->as('user_count'),
    )
    ->groupBy('profile_type');
```

Test that a user with two matching profiles counts once and a user with no matching profile counts as an individual. Apply any profile filters inside `$profileOwners`.

## Summarize reactions and flag the current user

Aggregate an integer `CASE` to express whether any row belongs to the current user. This avoids relying on engine-specific support for aggregating a Boolean predicate.

```php
$summary = DB::table('reactions')
    ->where('article_id', $articleId)
    ->select(
        QE::count(QE::c('reactions.user_id'))
            ->as('reaction_count'),
        QE::coalesce(
            QE::max(
                QE::case()
                    ->when(QE::c('reactions.user_id'), '=', $userId)
                    ->then(1)
                    ->else(0),
            ),
            0,
        )
            ->as('user_reacted'),
    )
    ->first();
```

Test both an article with no reactions and one that has reactions from other users only. The flag should be zero in both cases, with different counts.
