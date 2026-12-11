---
extends: opening-a-pr
when: Committing ezsite.app work or opening a pull request for it.
---

# Opening a pull request in ezsite.app

- **Replace** "Work from a git worktree off trunk, and keep unrelated work out of it." Work on a branch off `develop` in the main checkout, and keep unrelated work out of it. Use a worktree only when another session is working in the main checkout: it needs its own `composer install`, `npm ci` and `.env`, and it shares the `ezsite_testing` databases with every other checkout, so two checkouts cannot run the suite at the same time.
- **After** "Run `/deslop` over the diff before commit." Then run `composer lint`, which runs Rector before Pint, and read its diff before staging it. Then run what CI runs: `composer test:lint`, `composer test:types`, and the coverage run as `vendor/bin/pest --parallel --coverage --exactly=100.0`, because through `composer test:unit` it hits composer's 300-second process timeout. Give the coverage run the machine to itself: a browser run or a `verify` drive at the same time fails it. After a change under `resources/`, also run `npm run build` and `composer test:browser`.
- **After** "Stack follow-ups by base branch." The base branch is `develop`. `main` receives `develop` through its own pull request.
