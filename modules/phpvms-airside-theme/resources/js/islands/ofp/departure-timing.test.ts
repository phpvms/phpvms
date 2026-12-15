import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

import { departureTiming } from "./departure-timing";

describe("departureTiming", () => {
  beforeEach(() => {
    // 05:30Z on 1 Nov 2026 is 01:30 EDT, inside the hour New York repeats at the DST rollback.
    vi.stubEnv("TZ", "America/New_York");
  });

  afterEach(() => {
    vi.unstubAllEnvs();
  });

  it("adds 45 elapsed minutes across a DST rollback", () => {
    const timing = departureTiming("1:30", new Date("2026-11-01T05:30:00Z"));

    expect(timing.etd).toBe("06:15");
    expect(timing.date).toBe("01NOV2026");
    expect([timing.steh, timing.stem]).toEqual(["1", "30"]);
  });
});
