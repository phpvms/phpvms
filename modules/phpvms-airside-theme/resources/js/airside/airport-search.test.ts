import { afterEach, describe, expect, it, vi } from "vitest";

import { airportSearch } from "./airport-search";

function deferred() {
  let resolve!: (value: Response) => void;
  const promise = new Promise<Response>((done) => (resolve = done));

  return { promise, resolve };
}

const reply = (data: unknown[]) => new Response(JSON.stringify({ data }), { status: 200 });

afterEach(() => vi.unstubAllGlobals());

describe("airportSearch", () => {
  it("searches the endpoint it is given, keeping a subfolder install path", async () => {
    const fetch = vi.fn().mockResolvedValue(reply([]));
    vi.stubGlobal("fetch", fetch);

    const search = airportSearch("https://example.test/vms/api/airports/search");
    search.query = "KJFK";
    await search.search();

    const url = new URL(fetch.mock.calls[0][0]);
    expect(url.pathname).toBe("/vms/api/airports/search");
    expect(url.searchParams.get("search")).toBe("KJFK");
  });

  it("drops a slow response once a newer query has been sent", async () => {
    const slow = deferred();
    const fast = deferred();
    vi.stubGlobal("fetch", vi.fn().mockReturnValueOnce(slow.promise).mockReturnValueOnce(fast.promise));

    const search = airportSearch("/api/airports/search");
    search.query = "KJ";
    const first = search.search();
    search.query = "KJFK";
    const second = search.search();

    fast.resolve(reply([{ id: "KJFK", description: "KJFK - Kennedy" }]));
    await second;
    slow.resolve(reply([{ id: "KJAX", description: "KJAX - Jacksonville" }]));
    await first;

    expect(search.results.map((airport) => airport.id)).toEqual(["KJFK"]);
  });

  it("keeps the list closed when a response lands after a choice", async () => {
    const pending = deferred();
    vi.stubGlobal("fetch", vi.fn().mockReturnValueOnce(pending.promise));

    const search = airportSearch("/api/airports/search");
    search.query = "KJ";
    const request = search.search();
    search.choose({ id: "KJFK", description: "KJFK - Kennedy" });

    pending.resolve(reply([{ id: "KJAX", description: "KJAX - Jacksonville" }]));
    await request;

    expect(search.results).toEqual([]);
    expect(search.selected).toBe("KJFK");
  });

  it("starts from the airport the form came back with", () => {
    const search = airportSearch("/api/airports/search", false, "KJFK", "KJFK - Kennedy");

    expect(search.selected).toBe("KJFK");
    expect(search.selectedLabel).toBe("KJFK - Kennedy");
  });
});
