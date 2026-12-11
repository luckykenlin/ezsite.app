# Lead form: a visitor sends an enquiry

A visitor fills in the form of a contact block and sends it. The form is replaced by a thank-you message without
a page reload, the enquiry is stored as a lead of that tenant, the owner is emailed, and the visitor gets a
receipt.

## Sub-features

- `lead-send` stores the name, email and message as a lead under the tenant.
- `lead-thanks` swaps the form for the thank-you message in place.
- `lead-mail` sends `NewEnquiry` to the tenant's operators and `EnquiryReceipt` to the visitor.

## How to get to it (user POV)

- Open a page of the tenant's site that has a contact block, fill in the form, press `Send message`.

## Driving it with drive.sh

Preconditions:

- Doctor prints no FAIL. The `build` line matters here: the in-place thank-you is `resources/js/site/lead-form.ts`.

- **Fill and send.** Run `.ai/skills/verify/tools/drive.sh .ai/skills/verify/features/lead-form.snippet.php`.
  It types into the fields named `name`, `email` and `message`, presses `Send message`, and waits for
  `Thanks — we got your message and will be in touch.`
- **Read back.** The same snippet reads the one lead of the tenant under RLS and compares its name, email,
  message and `tenant_id`, then dumps the row. The run passes with 9 assertions.
- **Mail.** The snippet fakes mail and asserts that both mailables were sent.
- **Proof.** In the folder the run printed, `verify-lead-form-1-filled.png` shows the typed values and
  `verify-lead-form-2-sent.png` shows the thank-you message where the form was.

## Gotchas

- The thank-you message alone proves nothing about storage. Keep the read-back.
- The owner's email goes to the tenant's members. A tenant with no member user sends no `NewEnquiry`, and the
  enquiry is still stored: the snippet creates one member for that reason.
- The hidden field `_hp` is a honeypot. A drive that fills every input is treated as a bot and stores nothing.
- Not driven through this skill: the path with JavaScript off, where the answer comes back through the session
  after a redirect, and a submission that fails validation.
