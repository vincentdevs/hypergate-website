// Starts the Hypergate website on a free port and opens it in the browser.
//   npm start            development server with live reload
//   npm run preview      production build, then serves it exactly as it will be deployed
// It starts at port 4848 (4321, Astro's default, is often taken by other projects) and moves to the next
// free port if that one is busy, so it never collides with something else running on your computer.
import net from 'node:net';
import { spawn, spawnSync } from 'node:child_process';
import { readFileSync, existsSync } from 'node:fs';

const mode = process.argv[2] === 'preview' ? 'preview' : 'dev';
const FIRST_PORT = Number(process.env.PORT) || 4848;
const isWin = process.platform === 'win32';
const astro = (args, opts = {}) => (opts.sync ? spawnSync : spawn)('npx', ['astro', ...args], { stdio: 'inherit', shell: isWin, ...opts });

/** True when nothing listens on the port, on IPv4 and IPv6 (macOS resolves localhost to ::1 first). */
function isFree(port) {
  const probe = (host) =>
    new Promise((resolve) => {
      const srv = net.createServer();
      srv.once('error', (err) => resolve(err.code === 'EADDRNOTAVAIL' || err.code === 'EAFNOSUPPORT'));
      srv.once('listening', () => srv.close(() => resolve(true)));
      srv.listen(port, host);
    });
  return probe('127.0.0.1').then((v4) => (v4 ? probe('::1') : false));
}

async function freePort(from) {
  for (let port = from; port < from + 100; port++) if (await isFree(port)) return port;
  throw new Error(`No free port between ${from} and ${from + 99}.`);
}

// Packages added since the last npm install (for example the article importer's) are installed first.
const pkg = JSON.parse(readFileSync('package.json', 'utf8'));
const missing = Object.keys({ ...pkg.dependencies, ...pkg.devDependencies }).filter((name) => !existsSync(`node_modules/${name}/package.json`));
if (missing.length) {
  console.log(`\nInstalling ${missing.join(', ')} …\n`);
  spawnSync('npm', ['install', '--no-audit', '--no-fund'], { stdio: 'inherit', shell: isWin });
}



if (mode === 'preview') {
  const build = astro(['build'], { sync: true });
  if (build.status !== 0) process.exit(build.status ?? 1);
}

const port = await freePort(FIRST_PORT);
if (port !== FIRST_PORT) console.log(`\nPort ${FIRST_PORT} is in use by another program, using ${port} instead.`);
console.log(`\nHypergate website: http://localhost:${port}/   (press Ctrl+C to stop)\n`);

const child = astro([mode, '--port', String(port), '--open']);
const stop = () => child.kill('SIGINT');
process.on('SIGINT', stop);
process.on('SIGTERM', stop);
child.on('exit', (code) => process.exit(code ?? 0));
