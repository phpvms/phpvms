import { describe, expect, it } from "vitest";
import { toPage } from "./infinite-select.ts";

const rows = [{ id: "KJFK", description: "KJFK - Kennedy" }];

describe("toPage", () => {
  it("maps rows to options and asks for more until the last page", () => {
    const first = toPage({ data: rows, meta: { current_page: 1, last_page: 3 } }, "id", "description");

    expect(first).toEqual({ options: [{ value: "KJFK", label: "KJFK - Kennedy" }], hasMore: true });
    expect(toPage({ data: rows, meta: { current_page: 3, last_page: 3 } }, "id", "description").hasMore).toBe(false);
  });
});
