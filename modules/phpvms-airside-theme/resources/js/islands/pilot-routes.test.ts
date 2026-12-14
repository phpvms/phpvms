import { beforeAll, describe, expect, it, vi } from "vitest";

const handler = () => ({ enable: vi.fn(), disable: vi.fn() });
const fakeMap = () => ({
  loaded: () => true,
  setProjection: vi.fn(),
  jumpTo: vi.fn(),
  resize: vi.fn(),
  addSource: vi.fn(),
  addLayer: vi.fn(),
  dragPan: handler(),
  scrollZoom: handler(),
  boxZoom: handler(),
  dragRotate: handler(),
  doubleClickZoom: handler(),
  touchZoomRotate: handler(),
  keyboard: handler(),
});

const createMap = vi.fn(async () => ({ ok: true, map: fakeMap(), destroy: vi.fn() }));

vi.mock("@airside/lib/map", () => ({ CARTO_DARK_MATTER_URL: "dark", CARTO_VOYAGER_URL: "light", createMap }));

const settle = () => new Promise((done) => setTimeout(done, 0));

describe("pilot-routes island", () => {
  beforeAll(async () => {
    vi.stubGlobal("fetch", vi.fn(async () => new Response(JSON.stringify({ type: "FeatureCollection", features: [] }))));
    document.body.innerHTML = `
      <div data-airside-island="pilot-routes" data-url="/api/pilots/1/routes">
        <div data-role="map"></div>
        <button type="button" data-role="zoom"></button>
      </div>`;
    await import("./pilot-routes");
    await settle();
  });

  it("still expands the map after a light / dark mode change", async () => {
    document.documentElement.classList.toggle("dark");
    await settle();
    await settle();

    const root = document.querySelector<HTMLElement>('[data-airside-island="pilot-routes"]')!;
    root.querySelector<HTMLButtonElement>('[data-role="zoom"]')!.click();

    expect(createMap).toHaveBeenCalledTimes(2);
    expect(root.classList.contains("is-expanded")).toBe(true);
  });

  it("does not rescan the document for mutations outside an island", async () => {
    const scan = vi.spyOn(document, "querySelectorAll");

    document.body.append(document.createElement("div"));
    await settle();

    expect(scan).not.toHaveBeenCalled();
    scan.mockRestore();
  });
});
