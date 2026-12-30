import { describe, expect, it } from "vitest";
import { createTier0RouteLine } from "./tier0-line.ts";

describe("createTier0RouteLine", () => {
  it("keeps a line that crosses the date line short", () => {
    let data: GeoJSON.FeatureCollection<GeoJSON.LineString> | undefined;
    const map = {
      addSource: () => {},
      addLayer: () => {},
      getSource: () => ({ setData: (value: typeof data) => (data = value) }),
    };

    createTier0RouteLine(map as never, { defaultColor: "#000", lineWidthPx: 1, opacity: 1 }).setData([
      { lat: 0, lon: 179.9, altitude: 0 },
      { lat: 0, lon: -179.9, altitude: 0 },
    ]);

    expect(data?.features[0].geometry.coordinates.map(([lon]) => lon.toFixed(1))).toEqual(["179.9", "180.1"]);
  });
});
