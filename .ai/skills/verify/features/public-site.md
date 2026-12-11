# Public site: a visitor opens a tenant's home page

A visitor who opens a tenant's address sees that business's site: its name in the header and title, the blocks of
its home page in the theme's design, and a footer with its address and phone.

## Sub-features

- `site-render` draws the page's blocks inside the theme's header and footer.
- `site-identity` puts the business name in the header, the footer and the document title.
- `site-hours` shows today's opening state in the top bar and marks today in the hours table.

## How to get to it (user POV)

- Open the tenant's subdomain or custom domain in a browser.

## Driving it with drive.sh

Preconditions:

- Doctor prints no FAIL.

- **Open the home page.** Run `.ai/skills/verify/tools/drive.sh .ai/skills/verify/features/public-site.snippet.php`.
  The run passes with 3 assertions and dumps the title `Home - Verify Nails` and a host on `verify.localhost`.
- **Proof.** Read `verify-public-site-home.png` in the folder the run printed. It shows the plum top bar with an
  opening state (which one depends on the factory's random time zone), `Verify Nails` in the header, the heading `Open seven days`, the `Visit us` block with its three
  contact cards, the form and the hours table, and the dark footer.

To drive a change of your own, copy the snippet, put your blocks in `createTenantPage()`, and assert what a
visitor should see.

## Gotchas

- A host other than `verify.localhost` in the dump means the page came from the central domain: the URL was not
  built with `tenantUrl()`.
- A tenant with nothing published answers every path with the coming-soon page at 200. Create the page first.
- A block whose business or location is missing is skipped with a log warning, not an error: an absent block is
  a failed drive even though the page loaded.
