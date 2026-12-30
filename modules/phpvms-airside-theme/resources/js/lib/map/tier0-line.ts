import type { FeatureCollection, LineString } from "geojson";
import type { GeoJSONSource, Map as MapLibreMapType } from "maplibre-gl";
import { tokenColor, tokenNumber } from "./css-color.ts";
import type { RoutePoint } from "./types.ts";

/**
 * Tier 0 (design.md D13): an ordinary maplibre `line` layer, imported by NO
 * three.js — small surfaces (dashboard `RouteWidget`, `FlightDetailPanel`,
 * briefing overview) pay nothing for the 3D engine `route-line.ts` needs.
 * Ground-projected only; altitude is geometrically invisible at these sizes
 * anyway (cruise is ~0.17% of Earth's radius, per D13), so there is nothing
 * lost by not drawing it here.
 *
 * maplibre's `line-color` is a per-FEATURE style property, not per-vertex —
 * `LineGeometry.setColors()`'s per-vertex blend (`route-line.ts`) has no
 * Tier-0 equivalent. Phase colouring here is one LineString feature per
 * contiguous run of the same phase (design.md D3's documented fallback for
 * exactly this situation: "phase colouring falls back... to one feature per
 * run of constant PirepPhase"), styled with a `match` expression on `phase`.
 */

export type PhaseColorMap = Record<string, string>;

export type Tier0RouteLineOptions = {
  defaultColor?: string;
  phaseColors?: PhaseColorMap;
  lineWidthPx?: number;
  opacity?: number;
  /** MapLibre source/layer id — must be unique per instance on one map (same reason as `route-line.ts`'s `id`). */
  id?: string;
};

export type Tier0RouteLine = {
  /** Wholesale rebuild (design.md D4/D7 — same `setData` semantics as Tier 1's `route-line.ts`). */
  setData(points: RoutePoint[]): void;
  dispose(): void;
};

let anonymousTier0Count = 0;

export type PhaseRun<T extends { phase?: string }> = { phase: string | undefined; points: T[] };

/**
 * Split a point list into runs of consecutive points sharing the same
 * `phase` — consecutive runs share their joining point, matching
 * `chunking.ts`'s `chunkLine` convention, so adjacent LineString features
 * meet without a gap.
 */
export function groupByPhaseRuns<T extends { phase?: string }>(points: T[]): PhaseRun<T>[] {
  if (points.length < 2) return [];

  const runs: PhaseRun<T>[] = [];
  let current: T[] = [points[0]];
  let currentPhase = points[0].phase;

  for (const point of points.slice(1)) {
    if (point.phase !== currentPhase) {
      current.push(point); // shared joining point, so the runs meet without a gap
      runs.push({ phase: currentPhase, points: current });
      current = [point];
      currentPhase = point.phase;
    } else {
      current.push(point);
    }
  }
  if (current.length > 1) runs.push({ phase: currentPhase, points: current });
  return runs;
}

// maplibre draws a 179.9 to -179.9 step the long way round; longitudes past ±180 keep it short.
function unwrapLongitudes(points: RoutePoint[]): RoutePoint[] {
  let previous = points[0]?.lon ?? 0;

  return points.map((point) => {
    previous = point.lon - 360 * Math.round((point.lon - previous) / 360);

    return { ...point, lon: previous };
  });
}

function toFeatureCollection(
  points: RoutePoint[],
): FeatureCollection<LineString, { phase: string | null }> {
  return {
    type: "FeatureCollection",
    features: groupByPhaseRuns(unwrapLongitudes(points)).map((run) => ({
      type: "Feature",
      properties: { phase: run.phase ?? null },
      geometry: { type: "LineString", coordinates: run.points.map((p) => [p.lon, p.lat]) },
    })),
  };
}

/** A maplibre `match` expression: known phases get their configured colour, everything else `defaultColor`. */
function lineColorExpression(phaseColors: PhaseColorMap, defaultColor: string): unknown[] {
  const entries = Object.entries(phaseColors);
  if (entries.length === 0) return ["literal", defaultColor];
  return [
    "match",
    ["get", "phase"],
    ...entries.flatMap(([phase, color]) => [phase, color]),
    defaultColor,
  ];
}

export function createTier0RouteLine(
  map: MapLibreMapType,
  options: Tier0RouteLineOptions = {},
): Tier0RouteLine {
  const id = options.id ?? `tier0-route-line-${anonymousTier0Count++}`;
  const sourceId = `${id}-source`;
  const defaultColor = options.defaultColor ?? tokenColor("--vms-map-enroute");
  const phaseColors = options.phaseColors ?? {};

  map.addSource(sourceId, { type: "geojson", data: { type: "FeatureCollection", features: [] } });
  map.addLayer({
    id,
    type: "line",
    source: sourceId,
    layout: { "line-join": "round", "line-cap": "round" },
    paint: {
      "line-width": options.lineWidthPx ?? tokenNumber("--vms-map-line-width", 3),
      "line-opacity": options.opacity ?? tokenNumber("--vms-map-line-opacity", 0.9),
      // `as never`: maplibre's expression type is a large recursive union that a plain array
      // literal never satisfies structurally, even though it is the documented runtime form.
      "line-color": lineColorExpression(phaseColors, defaultColor) as never,
    },
  });

  return {
    setData(points: RoutePoint[]) {
      const source = map.getSource(sourceId) as GeoJSONSource;
      source.setData(toFeatureCollection(points));
    },
    dispose() {
      if (map.getLayer(id)) map.removeLayer(id);
      if (map.getSource(sourceId)) map.removeSource(sourceId);
    },
  };
}

/** A planned route as ACARS draws it: a thin line over a dark casing. Faint when it is only the direct path. */
export function createPlannedRouteLine(
  map: MapLibreMapType,
  options: Pick<Tier0RouteLineOptions, "id" | "phaseColors" | "opacity">,
): Tier0RouteLine {
  const casing = createTier0RouteLine(map, {
    id: `${options.id}-casing`,
    defaultColor: tokenColor("--vms-map-casing"),
    lineWidthPx: tokenNumber("--vms-map-casing-width", 5),
    opacity: tokenNumber("--vms-map-casing-opacity", 0.55),
  });
  const line = createTier0RouteLine(map, { ...options, lineWidthPx: tokenNumber("--vms-map-planned-width", 2) });

  return {
    setData(points) {
      casing.setData(points);
      line.setData(points);
    },
    dispose() {
      casing.dispose();
      line.dispose();
    },
  };
}
