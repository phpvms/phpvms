import type { FeatureCollection, Point } from "geojson";
import type { GeoJSONSource, Map as MapLibreMapType } from "maplibre-gl";
import aircraftSvg from "./icons/aircraft.svg?raw";

/**
 * Live aircraft positions as a maplibre `symbol` layer over a
 * GeoJSON source (design.md D5) — NOT the Tier 1 anchored-chunk substrate.
 * At a globe framing cruise altitude is geometrically invisible (~0.17% of
 * Earth's radius), so a live-map marker needs no altitude placement, and a
 * VA with hundreds of live flights needs this to stay cheap: one source, one
 * layer, wholesale-replaced on every poll — never diffed per marker.
 *
 * A `symbol` layer drawing the aircraft ACARS draws on its flat map (`icons/aircraft.svg`),
 * nose-up so `icon-rotate` takes the compass heading as is.
 */

export type LiveFlightPoint = { pirepId: string; lat: number; lon: number; heading?: number | null };

export type LiveFlightMarkersOptions = {
  /** MapLibre source/layer id — unique per instance on one map, same reason as `route-line.ts`'s `id`. */
  id?: string;
  /** The silhouette's fill, the site's brand colour. */
  color?: string;
};

export type LiveFlightMarkers = {
  setData(flights: LiveFlightPoint[]): void;
  dispose(): void;
};

const ICON_SIZE_PX = 32;
/** Drawn this many times larger than shown, so the edges stay sharp on dense screens. */
const PIXEL_RATIO = 3;
let anonymousCount = 0;

function toFeatureCollection(
  flights: LiveFlightPoint[],
): FeatureCollection<Point, { pirepId: string; heading: number }> {
  return {
    type: "FeatureCollection",
    features: flights.map((f) => ({
      type: "Feature",
      properties: { pirepId: f.pirepId, heading: f.heading ?? 0 },
      geometry: { type: "Point", coordinates: [f.lon, f.lat] },
    })),
  };
}

/** The aircraft file with its CSS `color` set: an image cannot see the page's styles or variables. */
function aircraftImage(color: string | undefined): string {
  if (!color) return aircraftSvg;

  const svg = new DOMParser().parseFromString(aircraftSvg, "image/svg+xml").documentElement as unknown as SVGSVGElement;
  svg.style.color = color;

  return new XMLSerializer().serializeToString(svg);
}

export function createLiveFlightMarkers(
  map: MapLibreMapType,
  options: LiveFlightMarkersOptions = {},
): LiveFlightMarkers {
  const id = options.id ?? `live-flight-markers-${anonymousCount++}`;
  const sourceId = `${id}-source`;
  const imageId = `${id}-aircraft`;

  map.addSource(sourceId, { type: "geojson", data: { type: "FeatureCollection", features: [] } });
  // The layer goes in now so callers can stack layers under it and bind its events; the
  // markers show once the icon has decoded below.
  map.addLayer({
    id,
    type: "symbol",
    source: sourceId,
    layout: {
      "icon-image": imageId,
      "icon-rotate": ["get", "heading"],
      "icon-rotation-alignment": "map",
      "icon-pitch-alignment": "viewport",
      "icon-allow-overlap": true,
      "icon-ignore-placement": true,
    },
  });

  // A half-decoded image registers as a zero-sized icon, so add it only after decode().
  const icon = new Image(ICON_SIZE_PX * PIXEL_RATIO, ICON_SIZE_PX * PIXEL_RATIO);
  icon.src = `data:image/svg+xml,${encodeURIComponent(aircraftImage(options.color))}`;
  icon
    .decode()
    .then(() => {
      if (map.getLayer(id) && !map.hasImage(imageId)) map.addImage(imageId, icon, { pixelRatio: PIXEL_RATIO });
    })
    .catch((error: unknown) => console.error("live-markers: aircraft icon failed to decode", error));

  return {
    setData(flights: LiveFlightPoint[]) {
      (map.getSource(sourceId) as GeoJSONSource).setData(toFeatureCollection(flights));
    },
    dispose() {
      if (map.getLayer(id)) map.removeLayer(id);
      if (map.getSource(sourceId)) map.removeSource(sourceId);
      if (map.hasImage(imageId)) map.removeImage(imageId);
    },
  };
}
