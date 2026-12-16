/* Flat illustration kit: the slanted slat from the Hypergate mark, as a plane of any size.
   The slope matches the mark's bars (rise 0.556 per unit across). */
export const SLOPE = 0.556;
export function slat(x: number, y: number, w: number, t: number): string {
  const d = w * SLOPE;
  return `${x},${y + d} ${x + w},${y} ${x + w},${y + t} ${x},${y + d + t}`;
}
/* The Hypergate mark: hexagon plus seven slats, in a 34x40 box. */
export const HEX = '0,10.3 0,29.7 16.9,39.5 33.7,29.7 33.7,10.3 16.9,0.5';
export const BARS = ['7.4,13 13.7,9.5 13.7,13 7.4,16.5', '7.4,20 13.7,16.5 13.7,20 7.4,23.5', '7.4,27 13.7,23.5 13.7,27 7.4,30.5', '20,13 26.3,9.5 26.3,13 20,16.5', '20,20 26.3,16.5 26.3,20 20,23.5', '20,27 26.3,23.5 26.3,27 20,30.5', '13.7,20 20,16.5 20,20 13.7,23.5'];
