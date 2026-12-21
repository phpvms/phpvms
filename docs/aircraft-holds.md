# Aircraft Holds

When **Operations → Block aircraft** (`operations.block_aircraft`) is on, an
aircraft can be held by one thing at a time: a bid, a SimBrief flight plan, a
PIREP, a tour run, or a model from your module. A hold is for a pilot, so that
pilot's other bids and flights can still use the aircraft, and it can expire.
Two holders racing for the same aircraft can't both win: the database decides.

The hold is stored on the `aircraft` row (`held_by_type`, `held_by_id`,
`held_for_user_id`, `held_until`). Don't write those columns yourself; use the
actions below, resolved from the container.

## Holding an aircraft from a module

A trips module that books an aircraft for a pilot's whole trip:

1. **Check availability.** `Aircraft::availableTo($pilot)` (query scope) or
   `$aircraft->isAvailableTo($pilot)`.
2. **Hold it** for the pilot, with your trip model as holder:

   ```php
   use App\Features\AircraftHolds\Actions\HoldAircraft;
   use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;

   try {
       $held = app(HoldAircraft::class)->handle($aircraft, $trip, forUser: $pilot, until: now()->addDays(7));
   } catch (AircraftAlreadyHeld $e) {
       // Someone else holds it. $e->getMessage() names the holder.
   }
   ```

   `false` means blocking is off site-wide: nothing was held, and nothing needs
   to be. Calling it again with the same holder updates the pilot and expiry.
3. **Place bids** for the pilot with that aircraft. They use the hold you lent
   the pilot, they don't need their own.
4. **Renew** as the trip progresses:
   `app(RenewAircraftHold::class)->handle($aircraft, $trip, now()->addDays(7))`.
   It returns `false` once your hold has gone (expired or overridden).
5. **Release** at the end: `app(ReleaseAircraft::class)->handle($aircraft, $trip)`.
   If the pilot still uses that aircraft, the hold is handed on rather than
   freed: to their flight in progress on it, else their oldest bid on it (the
   trip's remaining legs, say), else their oldest unused flight plan on it.
   It then ends with that holder. Remove the trip's bids first if the aircraft
   should be free at once. A hold that expires is handed on the same way.

`TransferAircraftHold::handle($aircraft, $from, $to, $until)` hands a hold to
another holder in one step, keeping the pilot. A new holder for the *same*
pilot may also take over a hold directly with `HoldAircraft`.

Only the super admin can free an aircraft held by someone else, from the
aircraft's admin page (`ForceReleaseAircraft`).

## Events

Both live in `App\Features\AircraftHolds\Events` and fire after the database
transaction commits. The holder is passed as `holderType` (its morph class) and
`holderId` (its key, as a string), since the holder row may already be gone.

| Event              | Fired when                                    | Extra fields        |
| ------------------ | --------------------------------------------- | ------------------- |
| `AircraftHeld`     | a holder takes, retakes or is handed the hold | `forUserId`, `until` |
| `AircraftReleased` | a holder loses the hold                       | `forUserId`, `reason` |

`reason` is an `AircraftReleaseReason`: `Released` (the holder released it),
`Expired`, `Overridden` (the super admin forced it free) or `Transferred`
(another holder took it over). Listen to it to learn that your hold expired or
was overridden.

## Showing your holder

Implement `App\Features\AircraftHolds\Contracts\HoldsAircraft` on your model so
the "Held by" card on the aircraft's admin page, and the messages that refuse
an aircraft, name your holder usefully:

```php
public function aircraftHoldLabel(): string
{
    return 'Trip #'.$this->id;
}

public function aircraftHoldUrl(): ?string
{
    return route('trips.admin.show', $this);
}
```

Only the label is shown for now; `aircraftHoldUrl()` is part of the contract
so a link can be added later. Without the contract, the holder is shown by
class name and id (`Trip #12`), which also covers holders whose module was
removed.
