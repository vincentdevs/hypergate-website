/**
 * Hypergate isometric drawing kit.
 * The Hypergate mark is an isometric cube with slanted slats. Every illustration on the site is drawn on that
 * same 30 degree grid, so the art and the logo share one geometry. All shapes are computed here at build time
 * and ship as plain SVG: no client JavaScript, no image files.
 */
export type Pt = [number, number];

/** Default size of one grid unit in SVG pixels. Every illustration uses it, so objects keep one scale. */
export const U = 44;

const C = Math.cos(Math.PI / 6);

/** Project a point in grid units (x right-down, y left-down, z up) to screen space. */
export const iso = (x: number, y: number, z: number, u: number): Pt => [(x - y) * C * u, (x + y) * 0.5 * u - z * u];

/** Polygon points attribute from screen points. */
export const pts = (a: Pt[]) => a.map(([x, y]) => `${x.toFixed(1)},${y.toFixed(1)}`).join(' ');

/** SVG path data from screen points. */
export const line = (a: Pt[]) => a.map(([x, y], i) => `${i ? 'L' : 'M'}${x.toFixed(1)} ${y.toFixed(1)}`).join(' ');

/** The three visible faces of a box: top, left (faces +y) and right (faces +x). */
export function box(x: number, y: number, z: number, w: number, d: number, h: number, u: number) {
  const P = (a: number, b: number, c: number) => iso(a, b, c, u);
  return {
    top: pts([P(x, y, z + h), P(x + w, y, z + h), P(x + w, y + d, z + h), P(x, y + d, z + h)]),
    left: pts([P(x, y + d, z), P(x + w, y + d, z), P(x + w, y + d, z + h), P(x, y + d, z + h)]),
    right: pts([P(x + w, y, z), P(x + w, y + d, z), P(x + w, y + d, z + h), P(x + w, y, z + h)]),
  };
}

/** A slat on the right face of a box at x = X: the slanted bar from the Hypergate mark. */
export const slatR = (X: number, y0: number, y1: number, z0: number, t: number, u: number) =>
  pts([iso(X, y0, z0, u), iso(X, y1, z0, u), iso(X, y1, z0 + t, u), iso(X, y0, z0 + t, u)]);

/** A slat on the left face of a box at y = Y. */
export const slatL = (Y: number, x0: number, x1: number, z0: number, t: number, u: number) =>
  pts([iso(x0, Y, z0, u), iso(x1, Y, z0, u), iso(x1, Y, z0 + t, u), iso(x0, Y, z0 + t, u)]);

/** Dots of the floor grid, every `step` units. */
export function floor(x0: number, x1: number, y0: number, y1: number, step: number, u: number): Pt[] {
  const out: Pt[] = [];
  for (let x = x0; x <= x1; x += step) for (let y = y0; y <= y1; y += step) out.push(iso(x, y, 0, u));
  return out;
}

/**
 * The Hypergate mark as a solid: a cube whose right face carries the mark's 2 x 3 slats and the bridge slat.
 * Returns faces and slats so a component can colour and animate each part.
 */
export function gateCube(x: number, y: number, z: number, s: number, u: number) {
  const faces = box(x, y, z, s, s, s, u);
  const X = x + s;
  // Same proportions as the logo: two columns, three bars each, one bridge bar in the middle.
  const col = s * 0.24;
  const t = s * 0.12;
  const a0 = y + s * 0.15, a1 = a0 + col;
  const b0 = y + s * 0.61, b1 = b0 + col;
  const zs = [z + s * 0.7, z + s * 0.46, z + s * 0.22];
  const slats = [
    ...zs.map((zz) => slatR(X, a0, a1, zz, t, u)),
    slatR(X, a1, b0, zs[1], t, u),
    ...zs.map((zz) => slatR(X, b0, b1, zz, t, u)),
  ];
  return { ...faces, slats };
}

/** Points on the vertical plane x = X (the right-facing plane), given as [y, z] pairs. */
export const onR = (X: number, a: [number, number][], u: number) => pts(a.map(([y, z]) => iso(X, y, z, u)));
/** Points on the horizontal plane z = Z, given as [x, y] pairs. */
export const onT = (Z: number, a: [number, number][], u: number) => pts(a.map(([x, y]) => iso(x, y, Z, u)));
/** Points along a circular arc in 2D, from angle a0 to a1 (radians). */
export const arc = (cx: number, cy: number, r: number, a0: number, a1: number, n = 24): [number, number][] =>
  Array.from({ length: n + 1 }, (_, i) => { const a = a0 + ((a1 - a0) * i) / n; return [cx + r * Math.cos(a), cy + r * Math.sin(a)]; });
/** A rounded rectangle in 2D as a point list. */
export const rrect = (x0: number, y0: number, x1: number, y1: number, r: number): [number, number][] => [
  ...arc(x1 - r, y0 + r, r, -Math.PI / 2, 0, 6), ...arc(x1 - r, y1 - r, r, 0, Math.PI / 2, 6),
  ...arc(x0 + r, y1 - r, r, Math.PI / 2, Math.PI, 6), ...arc(x0 + r, y0 + r, r, Math.PI, 1.5 * Math.PI, 6),
];
/** An upright cylinder: the top ellipse and the visible side. */
export function cyl(cx: number, cy: number, z: number, r: number, h: number, u: number) {
  const ring = (zz: number, a0: number, a1: number) => arc(cx, cy, r, a0, a1, 32).map(([x, y]) => iso(x, y, zz, u));
  const a0 = -Math.PI / 4, a1 = (3 * Math.PI) / 4;
  return { top: pts(ring(z + h, 0, 2 * Math.PI)), side: pts([...ring(z, a0, a1), ...ring(z + h, a1, a0)]) };
}
