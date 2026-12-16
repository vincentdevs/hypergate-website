# Hypergate website

Static Astro site for Hypergate (Papers AG): Home, Authenticator, Files, Compatibility, Contact, Imprint.

## Run it

Node.js 20 or newer.

```bash
npm install
npm start          # dev server with live reload on http://localhost:4848 (next free port if taken)
npm run preview    # production build, served as it will be deployed
npm run build      # writes plain HTML and CSS to dist/
npm run check:copy # after a build: flags buzzwords, dashes and other generic copy patterns
```

## How it is built

- **No client JavaScript.** The mobile menu and the FAQ use native `<details>`. The only script tag is JSON-LD.
- **One set of design tokens** in `src/styles/tokens.css`: colors, type scale, spacing, radii, shadow. Components use only these variables, so nothing drifts.
- **Scoped styles** in each `.astro` component. `src/styles/global.css` holds only the reset and layout primitives.
- **Content in one place:** company facts, navigation, customers, EMMs and apps live in `src/data/site.ts`. Page copy sits in the page files.
- **Self-hosted fonts** (Host Grotesk, JetBrains Mono) with the two main weights preloaded.
- **SEO:** canonical URLs, sitemap, Organization, WebSite, WebPage, SoftwareApplication and FAQPage JSON-LD.

## Brand rules (carried over from the Obsidio and Acurast sites)

- Flat fields only: no gradients, glows or shadows. Cards are told apart by fill, never by an outline.
- Vessel radii: 32 for fields and cards, 24 for media and UI cards, 10 for buttons, 8 for tags.
- Labels in Host Grotesk Regular capitals, tracked 8%. Mono only for protocol strings inside product UI.
- Two-tone headlines: the topic in ink or white, the angle in teal (`<em>` in a title).
- One closing band on every page: an inset deep-teal field with the gate mark cropped in the corner.
- Numbers only when they are true for the product. No invented metrics.
- Motion is CSS only (scroll-driven reveals, the gate animation, the marquees) and stops with reduced motion.

## Brand

- Teal 500 `#00b29f` is the Hypergate mark color and the color of brand grounds. Teal 700 `#006b60` is the teal for text on white.
- Deep teal `#031c1a` is the dark ground. Neutrals are tinted slightly toward teal.
- Hero grounds: night (home, Authenticator, Contact), canvas (Files, Compatibility).
- The gate: the hexagon and stepped bars of the logo, used as the signature visual (`GateFlow.astro`).
- The logo is the official Hypergate mark with the gradient flattened to one color (`src/components/Logo.astro`).

## Before going live

- Contact uses email and phone links. Add a form endpoint if you want a form.
- Privacy links to the current policy on hypergate.com.
- German, French and Italian versions are not built yet.
