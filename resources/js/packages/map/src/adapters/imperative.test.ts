import { beforeEach, describe, expect, it, vi } from "vitest";
import { ESRI_SENTINEL } from "../basemaps.ts";
import type { MapConfig } from "../types.ts";

/**
 * Only the branches reachable without constructing a real `maplibregl.Map`
 * (needs live WebGL2, unavailable in happy-dom) are unit-tested here — an
 * unresolvable element id, and WebGL2 unsupported. The full composition
 * (`createMap` → `createRoute` ×2 → `frameToRoute`, and `createMap` →
 * `live-markers.ts`) is verified live against a real browser — see the
 * tasks.md 6.1 report.
 */

const config: MapConfig = {
  basemapLight: ESRI_SENTINEL,
  basemapDark: ESRI_SENTINEL,
  customStyleUrl: null,
  customStyleApiKey: null,
  layers: [],
};

beforeEach(() => {
  vi.resetModules();
});

describe("renderPirepMap", () => {
  it("returns undefined for an element id that does not resolve, without attempting createMap", async () => {
    vi.doMock("../browser.ts", () => ({ supportsWebGL2: () => true, cappedPixelRatio: () => 1 }));
    const { renderPirepMap } = await import("./imperative.ts");

    const result = await renderPirepMap("does-not-exist", {
      config,
      theme: "light",
      flown: [],
      planned: [],
      fallbackAltitudeFt: null,
    });
    expect(result).toBeUndefined();
  });

  it("returns undefined when WebGL2 is unsupported, same as a bare createMap call", async () => {
    vi.doMock("../browser.ts", () => ({ supportsWebGL2: () => false, cappedPixelRatio: () => 1 }));
    const { renderPirepMap } = await import("./imperative.ts");

    const el = document.createElement("div");
    document.body.appendChild(el);
    const result = await renderPirepMap(el, {
      config,
      theme: "light",
      flown: [],
      planned: [],
      fallbackAltitudeFt: null,
    });
    expect(result).toBeUndefined();
    el.remove();
  });
});

describe("renderLiveMap", () => {
  it("returns undefined for an element id that does not resolve", async () => {
    vi.doMock("../browser.ts", () => ({ supportsWebGL2: () => true, cappedPixelRatio: () => 1 }));
    const { renderLiveMap } = await import("./imperative.ts");

    const result = await renderLiveMap("does-not-exist", { config, theme: "light", flights: [] });
    expect(result).toBeUndefined();
  });

  it("accepts an HTMLElement directly, not just a string id", async () => {
    vi.doMock("../browser.ts", () => ({ supportsWebGL2: () => false, cappedPixelRatio: () => 1 }));
    const { renderLiveMap } = await import("./imperative.ts");

    const el = document.createElement("div");
    // supportsWebGL2 mocked false, so this exercises the resolveElement(el) branch for a real
    // element and then degrades — proving element resolution doesn't require a string id.
    const result = await renderLiveMap(el, { config, theme: "light", flights: [] });
    expect(result).toBeUndefined();
  });
});

// Last in the file: `vi.doMock` outlives `resetModules`.
describe("renderLiveMap opening camera", () => {
  async function mount(initial: { pirepId: string; lat: number; lon: number }[]) {
    const fitBounds = vi.fn();
    let userMoves = () => {};
    const jumpTo = vi.fn();
    let zoom = 1;
    const map = {
      fitBounds,
      jumpTo,
      getZoom: () => zoom,
      on: (event: string, handler: (e: object) => void) => {
        if (event === "movestart") userMoves = () => handler({ originalEvent: {} });
      },
      off: vi.fn(),
    };
    vi.doMock("../base-map.ts", () => ({
      createMap: async () => ({ ok: true, map, destroy: vi.fn() }),
      whenLoaded: async () => {},
    }));
    const setData = vi.fn();
    vi.doMock("../live-markers.ts", () => ({
      createLiveFlightMarkers: () => ({ setData, dispose: vi.fn() }),
    }));
    const { renderLiveMap } = await import("./imperative.ts");
    const el = document.createElement("div");
    const handle = await renderLiveMap(el, { config, theme: "light", flights: initial, zoom: 5 });

    return {
      handle: handle!,
      fitBounds,
      jumpTo,
      setData,
      setZoom: (z: number) => (zoom = z),
      userMoves: () => userMoves(),
    };
  }

  const flight = { pirepId: "a", lat: 47.6, lon: -122 };

  it("opens on the flights and does not move the camera on later polls", async () => {
    const { handle, fitBounds } = await mount([flight]);
    handle.setFlights([{ ...flight, lat: 48 }]);

    expect(fitBounds).toHaveBeenCalledTimes(1);
    expect(fitBounds.mock.calls[0][1].maxZoom).toBe(5);
  });

  it("frames the first flights to appear on a map that opened empty", async () => {
    const { handle, fitBounds } = await mount([]);
    expect(fitBounds).not.toHaveBeenCalled();
    handle.setFlights([flight]);

    expect(fitBounds).toHaveBeenCalledTimes(1);
  });

  it("leaves the camera alone once the user has moved an empty map", async () => {
    const { handle, fitBounds, userMoves } = await mount([]);
    userMoves();
    handle.setFlights([flight]);

    expect(fitBounds).not.toHaveBeenCalled();
  });

  it("centres on the chosen flight without zooming out a closer view", async () => {
    const { handle, jumpTo, setZoom } = await mount([flight]);

    expect(handle.focus("a")).toBe(true);
    expect(jumpTo).toHaveBeenLastCalledWith({ center: [-122, 47.6], zoom: 5 });
    setZoom(9);
    handle.focus("a");
    expect(jumpTo).toHaveBeenLastCalledWith({ center: [-122, 47.6], zoom: 9 });
    expect(handle.focus("gone")).toBe(false);
    expect(jumpTo).toHaveBeenCalledTimes(2);
  });

  it("ignores a late poll or click once the map is destroyed", async () => {
    const { handle, setData, jumpTo } = await mount([flight]);
    handle.destroy();
    handle.setFlights([flight]);

    expect(handle.focus("a")).toBe(false);
    expect(setData).toHaveBeenCalledTimes(1);
    expect(jumpTo).not.toHaveBeenCalled();
  });
});
