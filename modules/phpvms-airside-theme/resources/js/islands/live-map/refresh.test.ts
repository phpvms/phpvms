import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("./map", () => ({
  createLiveMap: () => ({ setFlights() {}, select() {}, setPadding() {}, showDetail() {}, destroy() {} }),
}));

afterEach(() => {
  vi.useRealTimers();
  vi.unstubAllGlobals();
});

describe("live map selected flight", () => {
  it("follows the poll without losing focus, and closes on a second click", async () => {
    vi.useFakeTimers();
    Element.prototype.scrollIntoView = () => {};
    let row = { pirepId: "a", phase: "BST", position: { lat: 0, lon: 0 } };
    const detail = () => ({ pirepId: "a", distance: row.phase === "BST" ? "87 nmi" : "120 nmi", plannedDistance: "0 nmi" });
    const fetch = vi.fn(async (url: string) => ({ ok: true, json: async () => (url.includes("pirep/") ? detail() : [row]) }));
    vi.stubGlobal("fetch", fetch);
    const detailRequests = () => fetch.mock.calls.filter(([url]) => url.includes("pirep/")).length;

    document.body.innerHTML = `
      <div data-airside-island="live-map">
        <script type="application/json">{"flights":[${JSON.stringify(row)}],"updateIntervalSeconds":5}</script>
        <section id="vms-live-list"><div data-live-list></div><div data-live-overlay></div></section><div data-live-map></div>
        <template data-tpl="row"><button type="button"></button></template>
        <template data-tpl="detail"><div><span data-field="flown"></span></div></template>
      </div>`;

    await import("../live-map");
    const flown = () => document.querySelector('[data-field="flown"]')?.textContent;
    const button = () => document.querySelector("button") as HTMLButtonElement;

    button().focus();
    button().click();
    await vi.advanceTimersByTimeAsync(5000);
    expect(detailRequests()).toBe(1);
    expect(flown()).toBe("87 nmi");
    expect(button().getAttribute("aria-current")).toBe("true");

    row = { ...row, phase: "TOF" };
    await vi.advanceTimersByTimeAsync(5000);

    expect(flown()).toBe("120 nmi");
    expect(detailRequests()).toBe(2);
    expect(document.activeElement).toBe(button());

    button().click();
    await vi.advanceTimersByTimeAsync(300);

    expect(button().getAttribute("aria-current")).toBe("false");
    expect(flown()).toBeUndefined();
  });
});
