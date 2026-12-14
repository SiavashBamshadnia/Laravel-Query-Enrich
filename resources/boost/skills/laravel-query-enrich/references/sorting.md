# Sort catalog results

Examples use the `QE` import in `SKILL.md`. Use a validated `asc` or `desc` direction. Give paginated queries a stable tie-breaker.

## Keep nullable priorities last

Sort by a numeric null flag first, then by the priority in the requested direction. Use a numeric `CASE` so the sort works on engines such as SQL Server that cannot order by a bare predicate.

```php
use App\Models\Product;

$products = Product::query();

$products
    ->orderBy(
        QE::case()
            ->when(QE::isNull(QE::c($products->qualifyColumn('priority'))))
            ->then(1)
            ->else(0),
    )
    ->orderBy($products->qualifyColumn('priority'), $direction)
    ->orderBy($products->getModel()->getQualifiedKeyName());
```

With priorities `1`, `2`, `3`, and two nulls, test for `[1, 2, 3, null, null]` ascending and `[3, 2, 1, null, null]` descending. The null flag always sorts ascending.

## Sort by matching variant prices

Build the correlated variant query once and reuse its filters for product eligibility and pricing. Use the minimum visible price for ascending order and the maximum visible price for descending order.

```php
use App\Models\Product;
use App\Models\ProductVariant;

$products = Product::query();
$matchingVariants = ProductVariant::query();

$matchingVariants
    ->whereColumn(
        $matchingVariants->qualifyColumn('product_id'),
        $products->getModel()->getQualifiedKeyName(),
    )
    ->where($matchingVariants->qualifyColumn('is_visible'), true)
    ->where($matchingVariants->qualifyColumn('color_id'), $colorId);

$products
    ->whereExists($matchingVariants)
    ->orderBy(
        (clone $matchingVariants)->select(
            $direction === 'asc'
                ? QE::min(QE::c($matchingVariants->qualifyColumn('price')))
                : QE::max(QE::c($matchingVariants->qualifyColumn('price'))),
        ),
        $direction,
    )
    ->orderBy($products->getModel()->getQualifiedKeyName());
```

Test with a cheaper hidden variant and a more expensive variant excluded by the selected color. Neither should determine the product's position. If matching prices can be null, define where products without a usable price should sort.

For a busy catalog, inspect the query plan on the target engine with representative data and filters. Check the work required to find matching variants and sort products before changing indexes or choosing a different query shape.

## Preserve an existing ID ranking

Use one `CASE` branch per ranked ID to replace an engine-specific ordering function such as MySQL's `FIELD()`. Start with a bounded list of unique IDs. Build the expression only for a non-empty list.

```php
use App\Models\Product;

$rankedIds = array_values($rankedIds);
$products = Product::query()->whereKey($rankedIds);

if ($rankedIds !== []) {
    $productKey = $products->getModel()->getQualifiedKeyName();

    $products
        ->orderBy(
            array_reduce(
                array_keys($rankedIds),
                fn ($case, $position) => $case
                    ->when(QE::c($productKey), '=', $rankedIds[$position])
                    ->then($position),
                QE::case(),
            ),
        )
        ->orderBy($productKey);
}

$page = $products->paginate(20);
```

Test that a rank of `[3, 1, 2]` is preserved across pages and that an empty rank returns an empty page. For large rankings, keep the position in the source query or join to a relation that carries it to avoid growing the SQL with each ID.

These ordering examples are suitable for offset pagination. Before switching to `cursorPaginate()`, check Laravel's requirements for unique, non-null order keys and selected aliases for order expressions. Laravel disallows parameters in cursor pagination order expressions.
