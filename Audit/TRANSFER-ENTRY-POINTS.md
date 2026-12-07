# Transfer entry points — final-local 1.0.2

Runtime source search: exactly one `->transfer(` caller, in Pub/Controller/Credits.php::actionTransferSave. No internal cron, CLI, admin, listener or JS routine independently initiates a transfer. `actionTransfer` is redirect-only. Existing public route `credits` reaches the same save action from both forms.

| Surface | Identity and checks |
|---|---|
| `_data/templates.xml` credits_index | POST credits/transfer-save, hidden signed sender token, XF CSRF, selected currency; unchanged from 1.0.1 |
| `_data/templates.xml` credits_member | Same endpoint/token mechanism with profile-tab return context; unchanged |
| `XF/Entity/User.php::getOcTransferToken` / `Listener.php` getter | Noncached token generation on render; unchanged; no token rotation on submission |
| `Pub/Controller/Credits.php::actionTransferSave` | POST-only; visitor view/transfer permission; token validity; username/currency resolution; existing flood check; calls service with token and requireVisible=true |
| `Service/Transact.php::transfer` | Optional token supports trusted legacy integrations; member-facing caller always supplies one. Validate, lock users, normalize, match receipt, then enforce restrictions and reserve/write only for a new request |
| `js/vendor/OpenCredits/Credits/oc_credits_tab.js` | Profile-tab navigation; no transfer token generation, rewriting or retry key mutation; unchanged |

An error response does not replace the hidden token. The same serialized request must use the same token on retry. Reloading/rendering a fresh form obtains a fresh token and is a distinct request. Current direct controller tests reuse an identical input token for wallet/profile retries after state changes. Render tests assert valid token and CSRF fields in both forms. No full browser/network retry automation was executed.

Permissions and flood limits still apply to public requests. A rapid duplicate may be flood-rejected and must be retried with its original token after the normal interval; there is no duplicate financial write. Global banned-user/CSRF middleware is unchanged; service-level recognition does not bypass middleware. Trusted external integrations omitting tokens intentionally retain legacy non-idempotent behavior and must manage their own retry semantics. External add-ons/integrations were not available for inspection.
