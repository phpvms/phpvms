import type { Map as MapLibreMapType } from "maplibre-gl";
import type { NavFixType } from "./types.ts";
import airportSvg from "./icons/airport.svg?raw";
import ndbSvg from "./icons/ndb.svg?raw";
import vorSvg from "./icons/vor.svg?raw";
import waypointSvg from "./icons/waypoint.svg?raw";

/** ACARS's point icons with their shown width, chosen so the four look the same size. */
const ICONS = {
  apt: [airportSvg, 22],
  vor: [vorSvg, 17],
  ndb: [ndbSvg, 18],
  wpt: [waypointSvg, 18],
} as const satisfies Record<Exclude<NavFixType, "ltlg">, readonly [string, number]>;

/** The white edge of the aircraft icon, which keeps the dark icons clear on the dark map. */
const OUTLINE_PX = 1.5;

export const POINT_IMAGE_PREFIX = "vms-point-";

/** The icon for a SimBrief navlog type. `ltlg` (TOC, TOD) is not a navigation point: no icon. */
export function pointIcon(type: NavFixType | null | undefined): keyof typeof ICONS | "" {
  if (type === "ltlg") return "";

  return type && type in ICONS ? type : "wpt";
}

async function rasterise(svg: string, widthPx: number, ratio: number): Promise<ImageData> {
  const icon = new Image();
  icon.src = `data:image/svg+xml,${encodeURIComponent(svg)}`;
  await icon.decode();

  const width = Math.round(widthPx * ratio);
  const height = Math.round((width * icon.naturalHeight) / icon.naturalWidth);
  const edge = OUTLINE_PX * ratio;
  const pad = Math.ceil(edge);
  const canvas = () => {
    const element = document.createElement("canvas");
    element.width = width + pad * 2;
    element.height = height + pad * 2;

    return element.getContext("2d", { willReadFrequently: true })!;
  };

  // The outline is the icon's own shape in white, stamped around it.
  const white = canvas();
  white.drawImage(icon, pad, pad, width, height);
  white.globalCompositeOperation = "source-in";
  white.fillStyle = "#fff";
  white.fillRect(0, 0, white.canvas.width, white.canvas.height);

  const result = canvas();
  for (let step = 0; step < 16; step++) {
    const angle = (step * Math.PI) / 8;
    result.drawImage(white.canvas, Math.cos(angle) * edge, Math.sin(angle) * edge);
  }
  result.drawImage(icon, pad, pad, width, height);

  return result.getImageData(0, 0, result.canvas.width, result.canvas.height);
}

/** Register the point images on `map`, rasterised for this screen. */
export function addPointIcons(map: MapLibreMapType): void {
  const ratio = window.devicePixelRatio || 1;

  for (const [type, [svg, width]] of Object.entries(ICONS)) {
    const id = `${POINT_IMAGE_PREFIX}${type}`;
    rasterise(svg, width, ratio)
      .then((image) => {
        // The map may be gone by the time the icon has decoded.
        if (map.style && !map.hasImage(id)) map.addImage(id, image, { pixelRatio: ratio });
      })
      .catch((error: unknown) => console.error(`point-icons: ${type} failed to draw`, error));
  }
}
