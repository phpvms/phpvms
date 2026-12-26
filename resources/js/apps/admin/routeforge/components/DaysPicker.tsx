/**
 * Days-of-week picker.
 *
 * Renders 7 checkboxes mapped to bits in `form.days_mask` (Mon = 1<<0 …
 * Sun = 1<<6). Toggling a checkbox flips the matching bit. Day-mask
 * conventions match phpvms's existing day storage (see lib/presets.ts for
 * the shared bit constants).
 *
 * The frequency preset above this section also writes to `days_mask`, so the
 * checkboxes naturally reflect whatever preset the user picked. The user can
 * then check/uncheck individual days, which silently leaves the frequency
 * preset value alone (no auto-flip to "custom"). That's intentional: the
 * preset name describes intent, not derived state. v2 polish item if it
 * matters.
 */

import { t } from "../lib/i18n";
import { form } from "../state/store";

const DAYS = [
  { bit: 1 << 0, key: "mon" },
  { bit: 1 << 1, key: "tue" },
  { bit: 1 << 2, key: "wed" },
  { bit: 1 << 3, key: "thu" },
  { bit: 1 << 4, key: "fri" },
  { bit: 1 << 5, key: "sat" },
  { bit: 1 << 6, key: "sun" },
] as const;

export function DaysPicker() {
  const f = form.value;
  const mask = f.days_mask;

  // All three handlers read form.value at apply time so concurrent updates
  // from other controls (e.g. a debounced auto-regen) aren't clobbered by
  // the captured `f` snapshot.
  function toggle(bit: number): void {
    const current = form.value;
    const currentMask = current.days_mask;
    const next = (currentMask & bit) !== 0 ? currentMask & ~bit : currentMask | bit;
    form.value = { ...current, days_mask: next };
  }

  function selectAll(): void {
    form.value = { ...form.value, days_mask: 127 };
  }
  function clearAll(): void {
    form.value = { ...form.value, days_mask: 0 };
  }

  return (
    <div class="mb-3">
      <div class="mb-1 flex items-center justify-between">
        <span class="block text-sm font-medium text-(--ink-2)">{t("form.days")}</span>
        <div class="flex gap-2 text-xs">
          <button type="button" class="text-primary-600 hover:underline" onClick={selectAll}>
            {t("days.all")}
          </button>
          <span class="text-(--line-strong)">·</span>
          <button type="button" class="text-primary-600 hover:underline" onClick={clearAll}>
            {t("days.none")}
          </button>
        </div>
      </div>
      <div class="flex flex-wrap gap-2">
        {DAYS.map(({ bit, key }) => {
          const checked = (mask & bit) !== 0;
          return (
            <label
              key={bit}
              class={
                "inline-flex cursor-pointer items-center gap-1.5 rounded border px-3 py-1.5 text-sm " +
                (checked
                  ? "border-primary-500 bg-(--surface-2) text-primary-600"
                  : "border-(--line-strong) bg-(--surface) text-(--ink-2)")
              }
            >
              <input
                type="checkbox"
                class="h-3.5 w-3.5"
                checked={checked}
                onChange={() => toggle(bit)}
              />
              <span>{t(`days.${key}`)}</span>
            </label>
          );
        })}
      </div>
      <p class="mt-1 text-xs text-(--ink-3)">
        {t("days.summary", { mask, days: describeDays(mask) })}
      </p>
    </div>
  );
}

function describeDays(mask: number): string {
  if (mask === 127) {
    return t("days.every_day");
  }
  if (mask === 0) {
    return t("days.no_days");
  }
  return t("days.some_days", { count: countBits(mask) });
}

function countBits(mask: number): number {
  let n = 0;
  for (let i = 0; i < 7; i++) {
    if ((mask & (1 << i)) !== 0) {
      n++;
    }
  }
  return n;
}
