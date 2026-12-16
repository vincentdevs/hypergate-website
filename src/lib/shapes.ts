/**
 * Gatework shapes: icons drawn with the slats of the Gate field. Each shape classifies one slat by its centre
 * (u right, v down, both in units of the shape radius, 0 at the centre): 'lit' slats draw the icon, 'in' slats
 * add a quieter detail, every other slat stays as the faint field.
 */
export type Cell = 'off' | 'in' | 'lit';
export type ShapeName = 'mark' | 'key' | 'lock' | 'cloud' | 'shield' | 'phone' | 'folder' | 'code' | 'server' | 'check' | 'cross' | 'arrow';
const inRect = (u: number, v: number, a: number, b: number, c: number, d: number) => u >= a && u <= b && v >= c && v <= d;
const dist = (u: number, v: number, x: number, y: number) => Math.hypot(u - x, v - y);
const nearSeg = (u: number, v: number, ax: number, ay: number, bx: number, by: number, w: number) => {
  const dx = bx - ax, dy = by - ay; const t = Math.max(0, Math.min(1, ((u - ax) * dx + (v - ay) * dy) / (dx * dx + dy * dy)));
  return dist(u, v, ax + t * dx, ay + t * dy) <= w;
};
export const SHAPES: Record<Exclude<ShapeName, 'mark'>, (u: number, v: number) => Cell> = {
  key: (u, v) => {
    const d = dist(u, v, -0.42, 0);
    if (d <= 0.4 && d >= 0.17) return 'lit';
    if (d < 0.17) return 'in';
    if (inRect(u, v, -0.05, 0.85, -0.09, 0.09)) return 'lit';
    if (inRect(u, v, 0.5, 0.62, 0.09, 0.34) || inRect(u, v, 0.72, 0.85, 0.09, 0.26)) return 'lit';
    return 'off';
  },
  lock: (u, v) => {
    if (inRect(u, v, -0.6, 0.6, -0.08, 0.78)) return inRect(u, v, -0.09, 0.09, 0.18, 0.52) ? 'in' : 'lit';
    const d = dist(u, v, 0, -0.08);
    if (v < -0.08 && d <= 0.5 && d >= 0.3) return 'lit';
    return 'off';
  },
  cloud: (u, v) => {
    const on = dist(u, v, -0.42, 0.12) <= 0.34 || dist(u, v, 0.02, -0.16) <= 0.46 || dist(u, v, 0.46, 0.12) <= 0.34 || inRect(u, v, -0.42, 0.46, 0.12, 0.46);
    return on ? 'lit' : 'off';
  },
  shield: (u, v) => {
    const half = v <= 0.05 ? 0.66 : 0.66 * (1 - (v - 0.05) / 0.82);
    if (v < -0.78 || v > 0.87 || Math.abs(u) > half) return 'off';
    return nearSeg(u, v, -0.28, 0.02, -0.06, 0.26, 0.09) || nearSeg(u, v, -0.06, 0.26, 0.32, -0.2, 0.09) ? 'in' : 'lit';
  },
  phone: (u, v) => {
    if (!inRect(u, v, -0.45, 0.45, -0.88, 0.88)) return 'off';
    if (inRect(u, v, -0.33, 0.33, -0.7, 0.62)) return inRect(u, v, -0.22, 0.22, -0.5, -0.36) || inRect(u, v, -0.22, 0.1, -0.22, -0.1) || inRect(u, v, -0.22, 0.16, 0.06, 0.18) ? 'lit' : 'in';
    return 'lit';
  },
  folder: (u, v) => {
    if (inRect(u, v, -0.78, -0.18, -0.58, -0.4)) return 'lit';
    if (inRect(u, v, -0.78, 0.78, -0.4, 0.6)) return inRect(u, v, -0.78, 0.78, -0.4, -0.28) ? 'in' : 'lit';
    return 'off';
  },
  code: (u, v) => {
    if (Math.abs(v) > 0.55) return 'off';
    if (Math.abs(u - (-0.78 + Math.abs(v) * 0.6)) <= 0.11) return 'lit';
    if (Math.abs(u - (0.78 - Math.abs(v) * 0.6)) <= 0.11) return 'lit';
    if (Math.abs(u + v * 0.32) <= 0.08 && Math.abs(v) <= 0.5) return 'in';
    return 'off';
  },
  server: (u, v) => {
    for (const y of [-0.62, -0.12, 0.38]) if (inRect(u, v, -0.7, 0.7, y, y + 0.36)) return inRect(u, v, 0.36, 0.52, y + 0.1, y + 0.26) ? 'in' : 'lit';
    return 'off';
  },
  check: (u, v) => (nearSeg(u, v, -0.62, 0.02, -0.16, 0.48, 0.15) || nearSeg(u, v, -0.16, 0.48, 0.68, -0.48, 0.15) ? 'lit' : 'off'),
  cross: (u, v) => (nearSeg(u, v, -0.6, -0.6, 0.6, 0.6, 0.15) || nearSeg(u, v, -0.6, 0.6, 0.6, -0.6, 0.15) ? 'lit' : 'off'),
  arrow: (u, v) => {
    if (inRect(u, v, -0.75, 0.2, -0.13, 0.13)) return 'lit';
    if (u >= 0.1 && u <= 0.75 && Math.abs(v) <= 0.55 * (1 - (u - 0.1) / 0.65)) return 'lit';
    return 'off';
  },
};
