# Contemporary Art Observatory — notes for agents

- Laravel 13, PHP 8.3, PostgreSQL 16, Blade views, plain CSS in `public/css/app.css` (no Vite/npm build).
- Tests use PostgreSQL database `observatory_test` (see `phpunit.xml`). Run `php artisan test`; format with `./vendor/bin/pint`.
- Domain rules live in `app/Services` (LedgerService, MarketStats, DiscoveryService, MovementDetector, ArtistMatcher, IngestPipeline, CollectorProfile, CoverageService, BriefingService). Keep controllers thin and put new rules there, with a test in `tests/Feature`.
- Never weaken the attribution rules: named purchases need a named buyer and matching evidence; anonymous buyers stay anonymous; contradictions are linked, never resolved by deletion; rights are read from the `sources` row.
- Demo seed data (`DemoDatasetSeeder`) must stay fictional. Real outlets appear only as `target` sources with no permitted uses.
- Morph map is enforced (`AppServiceProvider`): use aliases like `artist`, `actor`, `document` in polymorphic columns.
- Blade gotcha: a directive directly after a letter (`word@endif`) is not compiled; leave a space.
