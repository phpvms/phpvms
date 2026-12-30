/**
 * A CSS colour token (e.g. `--vms-brand`) as rgb(), which maplibre can parse whatever
 * colour syntax the saved scheme uses. Painting one pixel normalises it.
 */
export function tokenColor(token: string, fallback = "#000000"): string {
  const value = getComputedStyle(document.documentElement).getPropertyValue(token).trim();
  const context = document.createElement("canvas").getContext("2d", { willReadFrequently: true });

  if (!value || !context) {
    return fallback;
  }

  context.fillStyle = value;
  context.fillRect(0, 0, 1, 1);
  const [red, green, blue] = context.getImageData(0, 0, 1, 1).data;

  return `rgb(${red}, ${green}, ${blue})`;
}

/** A unitless CSS number token, for maplibre paint values that CSS cannot reach. */
export function tokenNumber(token: string, fallback: number): number {
  const value = Number.parseFloat(getComputedStyle(document.documentElement).getPropertyValue(token));

  return Number.isNaN(value) ? fallback : value;
}
