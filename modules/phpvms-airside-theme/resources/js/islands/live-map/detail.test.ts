import { describe, expect, it } from "vitest";

import { pirepHref } from "./detail";

describe("pirepHref", () => {
  it("fills the id into a subfolder PIREP URL", () => {
    expect(pirepHref("https://example.test/vms/pireps/__PIREP__", "a b")).toBe("https://example.test/vms/pireps/a%20b");
  });

  it("refuses a non-http pattern", () => {
    expect(pirepHref("javascript:alert(1)//__PIREP__", "x")).toBeNull();
  });
});
