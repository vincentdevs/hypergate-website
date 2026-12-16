# Hypergate 2026 Design (WordPress plugin)

The 2026 design of hypergate.com (Astro project `~/projects/hypergate-site`, v0.8.7) for the existing WordPress site.
A plugin, not a theme, the same way as Obsidio: Impreza, WPBakery, WPML, the menus and every page stay as they are.
While the design is off the plugin changes nothing.

## Install and go live

1. Plugins > Add New > Upload Plugin > `hypergate-2026.zip` > Activate. Nothing changes for visitors.
2. Appearance > Hypergate 2026 shows the pages, the Ninja Forms form the demo form goes to (form 3) and how each
   field is matched. Every field must show a Ninja Forms field.
3. Preview: open a page with `?v2=1` while signed in as an editor.
4. **Go live** shows the design to everyone. **Roll back** undoes it at once. Both clear the WP Rocket cache.

## Pages and addresses

| Address | Page |
| --- | --- |
| `/` | Home |
| `/authenticator-sso/` | Authenticator (existing address kept) |
| `/files/` | Files |
| `/compatibility/` | Compatibility (new) |
| `/industries/`, `/industries/{finance,government,insurance,police}/` | Industries (new) |
| `/get-in-touch/` | Contact (existing address kept) |
| `/imprint/` | Imprint (new) |

Everything else (blog, events, about us, FAQ, partners, German, French, Italian) keeps the current design.

## The demo form

Same fields as Ninja Forms form 3 on hypergate.com. The plugin writes into each page the form id, a Ninja Forms nonce
and the field ids, matched by the keys of the live fields (`product_`, `company_`, `first_name_`, `last_name_`,
`email_`, `phone_number_`, `how_can_we_help_you_`). The browser submits the way Ninja Forms' own form does
(`admin-ajax.php`, `nf_ajax_submit`), so Ninja Forms validates, stores the submission and runs the form's actions
(notification email, CRM). The optional "How did you find us?" field is sent empty. If Ninja Forms or the form is
missing, the form falls back to opening the visitor's email app.

## Rebuild after a change in the Astro project

```
npm run wp:build        # builds dist-wp/ and refreshes hypergate-2026/site/
cd wordpress && zip -qr hypergate-2026.zip hypergate-2026 -x '*/.DS_Store'
```

## Local test WordPress

`wordpress/local/`: Docker WordPress 7.2 with Ninja Forms and a copy of form 3, mail caught by Mailpit.
`docker compose up -d` in that folder, then http://localhost:8091 (login in `local/.env`) and mail at http://localhost:8026.
