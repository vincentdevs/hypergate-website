# Hypergate on WordPress

Two packages, built from this project with `npm run build:wp`, end up in `wordpress/dist/`:

- **hypergate-x.y.z.zip** is the theme. It contains the new design, the product and industry pages, and the blog templates.
- **hypergate-forms-x.y.z.zip** is the plugin that receives the demo request form.

## What the theme does

| Address | Comes from |
| --- | --- |
| `/`, `/authenticator-sso/`, `/files/`, `/compatibility/`, `/get-in-touch/`, `/imprint/`, `/industries/` and the four industry pages | Built pages inside the theme (`site/pages/`), exactly as on the local site. Authenticator and Contact keep the addresses hypergate.com ranks with today, and `/authenticator/` and `/contact/` redirect there |
| `/blog/` and `/blog/page/2/` … | The blog list in the site's design, filled with WordPress posts |
| `/blog/<post>/` | The WordPress post in the article layout, with its cover and "More articles" |
| Any other WordPress page (privacy policy, events, webinars, FAQ, partner portal …) | The page's WordPress content inside the site's header and footer |
| Categories, tags, search | The blog list with the matching posts |

- **"From the blog" on the home page** always shows the three newest posts.
- **Covers** are drawn from the post's topic.
  - The articles already on the blog keep their covers.
  - For a new post, the topic is guessed from its category: Files, SDK, News/Announcement, otherwise Authenticator.
  - Set the custom fields `hg_topic` (Files, Authenticator, SDK, Announcement) and `hg_shape` (key, lock, cloud, shield, phone, folder, code, server, check, cross, arrow, mark) on a post to choose them yourself.
- **Plugins keep working.** `wp_head()` and `wp_footer()` run on every page, so analytics, consent banners and the admin bar still load.

Editing the built pages means changing this project and running `npm run build:wp` again. Their text and menus are not editable in WordPress.

## What the plugin does

- **Demo form.** The form on every page posts to `/wp-json/hypergate/v1/demo`. The plugin passes each request to **Ninja Forms form 3**, the same way Ninja Forms' own form submits it. Ninja Forms then:
  - stores it under Ninja Forms › Submissions
  - runs the form's actions (notification email, CRM) exactly as for the old form
- **Field matching.** Fields are matched by the keys of the live form: `product_`, `company_`, `first_name_`, `last_name_`, `email_`, `phone_number_` and `how_can_we_help_you_`. The product is matched by its label.
- **Copy and fallback.**
  - A copy of each request is kept under **Demo requests**, with a note saying whether Ninja Forms accepted it.
  - If Ninja Forms is missing or refuses the request, the plugin emails it to hi@hypergate.com instead, so nothing is lost.
  - **Settings › Hypergate Forms** shows the form id, the fields it found, and the fallback address.
- **Spam protection.**
  - A hidden field catches bots.
  - Each visitor can send at most 5 requests in 10 minutes.

## Install

1. Back up the site (files and database).
2. **Plugins › Add New › Upload** `hypergate-forms-x.y.z.zip`, then activate it.
3. **Appearance › Themes › Add New › Upload** `hypergate-x.y.z.zip`, then activate it. Try it on staging first.
4. **Settings › Permalinks** must be `/blog/%postname%/` so post addresses stay as they are today.
5. Check **Settings › Hypergate Forms**: it should show form 3 and its fields. Send one test request, then check that it shows under Ninja Forms › Submissions, that the notification email arrives, and that the Demo requests copy says "Sent to Ninja Forms form 3".
6. To roll back, activate the previous theme. Nothing is deleted.

## Notes

- **Ninja Forms** must stay installed and active. Form 3 receives every demo request.
- **SEO plugin.** The built pages carry their own title, description and canonical link. If an SEO plugin (Yoast, Rank Math) also prints these on them, turn its output off for those pages, or ask for a theme option.
- **German pages.** The theme only provides English built pages. German WPML pages under `/de/` show their WordPress content in the new design.
