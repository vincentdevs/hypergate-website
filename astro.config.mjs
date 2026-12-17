// @ts-check
import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';

// The demo form posts to the Hypergate Forms plugin at /wp-json/hypergate/v1/demo. In `astro dev` that path is
// passed on to the local test WordPress (wordpress/local, Docker, port 8091). Set HG_WP_URL for another one.
const WP = process.env.HG_WP_URL || 'http://localhost:8091';
const wpProxy = {
  name: 'hg-wp-proxy',
  enforce: 'post',
  configureServer(server) {
    return () => {
      // Put it first: Astro's trailing slash check would otherwise answer 404 before it runs.
      server.middlewares.stack.unshift({ route: '', handle: async (req, res, next) => {
        if (!req.url?.startsWith('/wp-json/')) return next();
        try {
          const chunks = []; for await (const c of req) chunks.push(c);
          const headers = { ...req.headers }; delete headers.host; delete headers['content-length'];
          const r = await fetch(WP + req.url, { method: req.method, headers, body: chunks.length ? Buffer.concat(chunks) : undefined });
          res.statusCode = r.status;
          res.setHeader('content-type', r.headers.get('content-type') || 'application/json');
          res.end(Buffer.from(await r.arrayBuffer()));
        } catch {
          res.statusCode = 502; res.setHeader('content-type', 'application/json');
          res.end(JSON.stringify({ ok: false, message: `The test WordPress at ${WP} is not running.` }));
        }
      } });
    };
  },
};

export default defineConfig({
  site: 'https://hypergate.com',
  trailingSlash: 'always',
  // 4321 (Astro's default) is often taken by other projects. npm start also moves to the next free port if needed.
  server: { port: 4848 },
  // The dev toolbar pill overlapped the page bottom in previews.
  devToolbar: { enabled: false },
  build: { format: 'directory', inlineStylesheets: 'always' },
  vite: { plugins: [wpProxy] },
  // Old addresses: the new site's first ones, and pages of the old WordPress site that were folded into others.
  // On WordPress the theme answers these with a real 301 (wordpress/hypergate/inc/redirects.php); here they are
  // static redirect pages for the preview.
  redirects: {
    '/authenticator': '/authenticator-sso/',
    '/contact': '/get-in-touch/',
    '/compatibility': '/supported-apps/',
    '/supported-emms': '/supported-apps/',
    '/plattforms': '/supported-apps/',
    '/contactus': '/get-in-touch/',
    '/introduction_authenticator': '/authenticator-sso/',
    '/mobile-sso-without-cloud-broker': '/authenticator-sso/',
    '/introduction_files': '/files/',
    '/faq': '/#faq',
    '/why-hypergate': '/',
  },
  integrations: [sitemap({ filter: (page) => !/\/(404|banners|covers|design-system|study\/[^/]+|authenticator|contact|compatibility|supported-emms|plattforms|contactus|introduction_authenticator|mobile-sso-without-cloud-broker|introduction_files|faq|why-hypergate)\/?$/.test(page) })],
});
