# What would the test catch?

## The wrong value with the right type

For this experiment, work on a copy of the [companion material](README.md). In [availability.php](availability.php), find the line `'active' => $requested,` in the event. Replace `$requested` with `$previous` on that line. Leave the assignment to the variant alone.

```bash
php example.php tests/catalog-allowed.json
php test.php
```

The variant’s state now says `false`. The event says `true`. The event name is still right. If you read only the expectation in [catalog-allowed.json](tests/catalog-allowed.json), you might accept the result. The first test checks the contents of the event and fails. Undo the change before you try the next examples.

## What counts when we assign a value several times?

For the command in Chapter 25, we use a different little model. Suppose the entry starts out active. The command sets it to inactive, then to active, and finally to the requested value. Only then does it check permissions.

| Requested state | Allowed? | Final state | New events |
| --- | --- | --- | ---: |
| Active | Yes | Active | 0 |
| Inactive | Yes | Inactive | 1 |
| Inactive | No | Active | 0 |

When the command succeeds, `on change` compares the initial and final values. If the command is rejected, even the intermediate changes have to disappear. To find out what happens to the database if saving the event fails, we need to test the storage adapter. Our PHP example runs in memory.

## Which button helps my colleague at 9:32 a.m.?

We can use two questions to check the idea for the new store in Chapter 26.

| Request | Did availability change? | Did we request an update to the marketplace? |
| --- | --- | --- |
| Deactivate an active variant | Yes | Yes |
| Deactivate the same variant again | No | No |
| Resend the current state | No | Yes |

That last row is my proposal for the business team. Even if we sent the request successfully, I’d still like to see whether I can order the T-shirt on the marketplace.
