import { afterEach, describe, expect, it } from "vitest";

import { appUrl } from "./app-url";

afterEach(() => document.head.replaceChildren());

describe("appUrl", () => {
  it("keeps a subfolder install path", () => {
    document.head.innerHTML = '<meta name="base-url" content="https://example.test/vms">';

    expect(appUrl("/api/map/live")).toBe("https://example.test/vms/api/map/live");
  });

  it("falls back to the domain root without the meta tag", () => {
    expect(appUrl("api/map/live")).toBe("/api/map/live");
  });
});
