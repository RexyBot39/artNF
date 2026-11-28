# artNF — Contemporary Art Observatory

<img src="public/img/artnf-logo.png" alt="artNF" width="320">

A private research workspace for an art historian who collects. It tracks criticism, emerging artists, collection evidence and auction results, and every finding links back to the article, object record or lot it came from.

This repository contains the pilot build described in the product plan (weeks 1–14 scope, single workspace). It runs on Laravel 13, PostgreSQL 16 and server-rendered Blade, with no front-end build step.

## Screens

| Screen | Route | What it does |
|---|---|---|
| Today | `/` | Briefing of what changed since yesterday, past week or past month, by first-seen date. Toggle between your watchlist and the full landscape. Reprints are folded into the original item. |
| Reading room | `/reading-room` | Recaps by outlet and issue. Each issue is marked fully indexed, quiet, missed, or limited access. |
| Editorial coverage | `/coverage` | Cover, substantial, interview and passing counts by artist and critic over 30, 90 or 365 days. Rates are per 100 items of each outlet's output, shown beside the raw counts. Also shows coverage by region and language. |
| Artists | `/artists`, `/artists/{id}`, `/artists/compare` | Four discovery paths: first critical attention, institutional recognition, new market evidence, and late-career rediscovery. Each artist gets a "why surfaced" panel and a dossier. Critical, institutional and market dimensions are kept separate. |
| Critic & movement atlas | `/atlas`, `/writers/{id}` | Label candidates, movement dossiers with counterarguments and artist rejections, and each critic's vocabulary over time. |
| Collectors & dealers | `/collectors/{id}` | "What are they collecting?" with counts and time window, plus holdings, gifts, loans, agency and consignment shown separately. Includes overlap with other collections. |
| Market comparison | `/market` | Auction comparables, sell-through, repeat sales, disclosed gallery sales, fair-reported ranges, asking prices and upcoming offers. Artists with no auction history show primary-market milestones instead. |
| Research notebook | `/notebook` | Private notes grouped by investigation, a watchlist, saved searches, and Markdown export of a dossier with bibliography. |
| Source directory | `/sources` | Rights, access depth, ingest method and last sync for every source. Readers can nominate publications. |
| Review queue | `/review` (editors) | Accept, dispute or retract ledger events. Confirm or split artist matches, review extracted claims and movement candidates, and see the audit log. |

## Rules the code enforces

The rules live in `app/Services` and are covered by `tests/Feature`.

- **No unsupported named purchase.** `LedgerService` refuses a self-reported or dealer-reported purchase that lacks a named buyer and the matching kind of evidence. Anonymous fair sales cannot name a buyer. Agents and consignors are never recorded as owners unless a source says so. Gifts and loans must keep the credit-line wording. Only editors can publish, and every publish re-checks these rules.
- **Contradictions are kept.** Conflicting accounts share a `contradiction_group` and both remain visible. Each correction writes an `event_revisions` row that keeps the earlier value.
- **Sell-through** is sold ÷ (sold + bought in). Withdrawn and unknown lots are reported beside the rate but not counted in it. With fewer than five comparable sales, the page lists the individual lots instead of a median or range. USD figures use the stored sale-day exchange rate, and the original currency is always shown.
- **Editions:** impressions are separate works, so two impressions of one edition never count as a repeat sale.
- **Discovery** is measured against the monitored archive, not against history. Sponsored items, passing mentions, syndicated copies and unconfirmed artist matches do not count. The "why surfaced" panel flags an artist when one gallery campaign accounts for at least half of their recent coverage.
- **Movement candidates** need at least three independent critics across two outlets (a heuristic, set in `MovementDetector`). Artist and curator statements are counted separately and never as critics. A dossier cannot be published without a working definition and counterarguments.
- **Rights come from the source record, never from the payload.** Import is refused for sources whose status is `target`, `declined` or `paused`. Text and claims are dropped if processing is not licensed, and excerpts are dropped if display is not licensed.
- **Matching:** homonyms and fuzzy matches go to review, with one review row per candidate. The matcher never silently picks one.
- **Privacy:** notes are visible only to their author. Collector-side records stay separate: an individual, their foundation, a dealer's personal collection and the gallery are distinct actors, and their totals are never merged.

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
# PostgreSQL: create role/database "observatory" (password "observatory"), plus "observatory_test" for the test suite
php artisan migrate --seed
php artisan serve
```

In `local` and `testing` environments, the seeder loads a **fictional** demo dataset. All artists, collectors, galleries, museums, auction houses, outlets and writers in it are invented. The real publications named in plan §3 are seeded only as acquisition targets, with no rights recorded. Nothing is ingested from them.

Demo accounts (local development only, never created when `APP_ENV` is anything else): `editor@observatory.test` and `historian@observatory.test`, password `observatory`.

```bash
php artisan test                                    # 51 tests against PostgreSQL
php artisan observatory:import meridian-review docs/samples/meridian-issue.json
php artisan observatory:sources-due                 # scheduled every 15 minutes
php artisan observatory:scan-movements --days=180   # add --open to open review records
```

## Deploying

See [`docs/deploy-railway.md`](docs/deploy-railway.md) for Railway. On any deployed site, demo logins are never created; add accounts with `php artisan observatory:create-user`.

## Data model

```
sources ─┬─ source_issues ── documents ─┬─ document_mentions ── artists ── works ── lots ── auction_sales
         └─ source_checks               ├─ claims ── movements (claim_movement, artist_movement, movement_terms)
                                        └─ event_evidence ── events ─┬─ event_actors ── actors
                                                                     └─ event_revisions
users ── notes · watchlist_items · saved_searches · audit_log
```

Source documents, claims and accepted events are separate records, and one event can cite several documents. Artists get a local ULID and an optional Getty ULAN id. Aliases, transliterations and collective memberships are stored as their own records.

## Not built yet

- **Licensing.** Every real source is still a `target`. Rights flags must be recorded per source once terms are agreed, and an auction-data provider has to be evaluated (plan §7).
- **Live fetchers.** Import runs from JSON (`observatory:import`). Feed, push and licensed-import adapters plug into `IngestPipeline` source by source.
- **Multilingual extraction worker** (Python) and vector search. Search currently uses PostgreSQL full-text search, and claims are entered by hand or come from upstream extractors through the import payload.
- Daily digest and weekly essay delivery, and watchlist notifications when a sale is corrected.
- Getty ULAN/AAT lookup, editor tools to merge duplicate works, and opt-in collector and gallery submission forms.
