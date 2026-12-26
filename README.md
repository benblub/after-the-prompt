# After the Prompt · Try the Soul examples

Benjamin Knecht · Companion material for Chapters 23–26 · Version 1.0.0

How many times can you deactivate a T-shirt that’s already inactive? The first time around, I was almost happy with “As many times as you like.” Then my colleague on the catalog team lost her permission while she was out getting coffee.

## Two experiments with the same command

You’ll need PHP 8.2 or later on the command line. Open a terminal in the directory containing this file. All the examples run locally. You won’t need any extra packages, a database, or a network connection.

```bash
php example.php tests/catalog-allowed.json
php example.php tests/catalog-allowed.json
```

Both times, you’ll find one event under `events`. Both times, the blue T-shirt in size M starts out active. Each time you start the script, it reads the [initial data](tests/catalog-allowed.json) afresh.

```bash
php example.php tests/catalog-allowed.json --twice
```

Now the second call starts where the first one left off. Both requests succeed. Only the first one produces an event. Take a look at what happened to the blue T-shirt in size L and the red one in size M, too.

## My colleague comes back from her coffee break

```bash
php example.php tests/catalog-denied.json
```

The account in the [second example](tests/catalog-denied.json) is active and has the `Customer` role. You should get `CatalogManagerRequired`. What happens if you make a copy of the file and set `initialState.Variant.blue-M.active` to `false`? Leave the account active. Run the example with the path to your copy.

## Checking the results

Both sample files use an active account. One has the `CatalogManager` role, the other the `Customer` role. For the “Account status before role” test, I disable the account with the `Customer` role. Which combination of account status and role are we still missing?

```bash
php test.php
```

In the ninth test, I disable the account from `catalog-allowed.json` and leave the `CatalogManager` role in place. Now the only reason the request can fail is the account status. I expect `AccountDisabled`. The T-shirt stays active, and the lists of changes and events stay empty.

The [tests](test.php) cover the three calls in the table in Chapter 25, among other cases. For the first event, they check its name, the variant, who made the change, and the new value. The first JSON file specifies only the event name under `expect`. You can inspect the output of `example.php` yourself. The tests in `test.php` call `setAvailability()` directly and compare its results with the expected values.

The [additional checks](additional-checks.md) take us from a mix-up between two values in an event to the question of why you can still order a T-shirt on the marketplace long after someone deactivated it.

## What’s in this directory

- [product.soul](product.soul) contains the model excerpt from Chapter 23. The full store model also defines `Product` and `User`.
- [availability.php](availability.php) is a standalone implementation of the rule I wrote by hand in PHP. It keeps the data in memory for the duration of the run.
- The two JSON files use simplified inputs with IDs I made up for the book. The PHP example also shows the complete state after each call.

The version of Soul described in the book, `7b0b8088`, generates PHP. The `bin/soul` commands in Chapter 25 assume you’ve set up the development project. The compiler and the full store are outside the scope of this package. The PHP implementation doesn’t read the Soul file. Checking whether the compiler translates the rule correctly is a separate exercise.
