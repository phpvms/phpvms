/**
 * Time strategy controls — picks one of the four strategies + their config.
 *
 * Strategy kinds (tagged union, see state/types.ts):
 *   fixed   base_time + jitter
 *   spread  base_time + interval_minutes + jitter
 *   banked  base_time + bank_count + bank_spacing_minutes + jitter
 *   redeye  base_time + window_minutes + jitter
 *
 * UI shape: a "segmented control" (radio-style buttons) for the strategy
 * kind + the kind-specific sub-fields + the jitter section (common to all 4).
 *
 * When the user switches kinds, we synthesize a fresh strategy object with
 * sensible defaults for the new kind, carrying over `base_time` and the
 * `jitter` config so kind-switching feels continuous rather than a reset.
 */

import { t } from "../lib/i18n";
import { form } from "../state/store";
import type { JitterConfig, TimeStrategy } from "../state/types";
import { Field, INPUT_CLASS } from "./Field";

type StrategyKind = TimeStrategy["kind"];

const KIND_ORDER: StrategyKind[] = ["fixed", "spread", "banked", "redeye"];

function withKind(current: TimeStrategy, next: StrategyKind): TimeStrategy {
  const base_time = current.base_time;
  const jitter = current.jitter;
  switch (next) {
    case "fixed":
      return { kind: "fixed", base_time, jitter };
    case "spread":
      return { kind: "spread", base_time, interval_minutes: 60, jitter };
    case "banked":
      return { kind: "banked", base_time, bank_count: 3, bank_spacing_minutes: 120, jitter };
    case "redeye":
      return { kind: "redeye", base_time, window_minutes: 240, jitter };
  }
}

export function TimeStrategyControls() {
  const f = form.value;
  const ts = f.time_strategy;

  function setStrategy(next: TimeStrategy): void {
    form.value = { ...f, time_strategy: next };
  }

  function changeKind(next: StrategyKind): void {
    setStrategy(withKind(ts, next));
  }

  function changeBaseTime(e: Event): void {
    const value = (e.currentTarget as HTMLInputElement).value;
    setStrategy({ ...ts, base_time: value });
  }

  function changeJitter(patch: Partial<JitterConfig>): void {
    setStrategy({ ...ts, jitter: { ...ts.jitter, ...patch } });
  }

  return (
    <div class="mb-3">
      <span class="mb-1 block text-sm font-medium text-(--ink-2)">{t("form.time_strategy")}</span>

      {/* Segmented control */}
      <div class="mb-3 inline-flex rounded border border-(--line-strong)" role="group">
        {KIND_ORDER.map((k, i) => {
          const active = ts.kind === k;
          return (
            <button
              key={k}
              type="button"
              aria-pressed={active}
              class={
                "px-3 py-1.5 text-sm " +
                (i === 0 ? "rounded-l " : "") +
                (i === KIND_ORDER.length - 1 ? "rounded-r " : "") +
                (i > 0 ? "border-l border-(--line-strong) " : "") +
                (active
                  ? "bg-primary-600 text-white"
                  : "bg-(--surface) text-(--ink-2) hover:bg-(--surface-2)")
              }
              onClick={() => changeKind(k)}
            >
              {t(`time_strategy.${k}`)}
            </button>
          );
        })}
      </div>

      {/* Base time — every strategy has one */}
      <Field
        label={t("time_strategy.base_time")}
        htmlFor="rf-time-base"
        hint={t("time_strategy.base_time_hint")}
      >
        <input
          id="rf-time-base"
          type="time"
          class={INPUT_CLASS}
          value={ts.base_time}
          onInput={changeBaseTime}
        />
      </Field>

      {/* Kind-specific sub-fields */}
      {ts.kind === "spread" && (
        <Field
          label={t("time_strategy.interval")}
          htmlFor="rf-time-interval"
          hint={t("time_strategy.interval_hint")}
        >
          <input
            id="rf-time-interval"
            type="number"
            min={1}
            step={1}
            class={INPUT_CLASS}
            value={ts.interval_minutes}
            onInput={(e) =>
              setStrategy({
                ...ts,
                interval_minutes: Math.max(
                  1,
                  Number.parseInt((e.currentTarget as HTMLInputElement).value, 10) || 1,
                ),
              })
            }
          />
        </Field>
      )}

      {ts.kind === "banked" && (
        <>
          <Field
            label={t("time_strategy.bank_count")}
            htmlFor="rf-time-bank-count"
            hint={t("time_strategy.bank_count_hint")}
          >
            <input
              id="rf-time-bank-count"
              type="number"
              min={1}
              step={1}
              class={INPUT_CLASS}
              value={ts.bank_count}
              onInput={(e) =>
                setStrategy({
                  ...ts,
                  bank_count: Math.max(
                    1,
                    Number.parseInt((e.currentTarget as HTMLInputElement).value, 10) || 1,
                  ),
                })
              }
            />
          </Field>
          <Field
            label={t("time_strategy.bank_spacing")}
            htmlFor="rf-time-bank-spacing"
            hint={t("time_strategy.bank_spacing_hint")}
          >
            <input
              id="rf-time-bank-spacing"
              type="number"
              min={1}
              step={1}
              class={INPUT_CLASS}
              value={ts.bank_spacing_minutes}
              onInput={(e) =>
                setStrategy({
                  ...ts,
                  bank_spacing_minutes: Math.max(
                    1,
                    Number.parseInt((e.currentTarget as HTMLInputElement).value, 10) || 1,
                  ),
                })
              }
            />
          </Field>
        </>
      )}

      {ts.kind === "redeye" && (
        <Field
          label={t("time_strategy.window")}
          htmlFor="rf-time-window"
          hint={t("time_strategy.window_hint")}
        >
          <input
            id="rf-time-window"
            type="number"
            min={1}
            step={1}
            class={INPUT_CLASS}
            value={ts.window_minutes}
            onInput={(e) =>
              setStrategy({
                ...ts,
                window_minutes: Math.max(
                  1,
                  Number.parseInt((e.currentTarget as HTMLInputElement).value, 10) || 1,
                ),
              })
            }
          />
        </Field>
      )}

      {/* Jitter — common across all strategies */}
      <div class="rounded border border-(--line) p-3">
        <label class="mb-2 inline-flex items-center gap-2 text-sm font-medium text-(--ink-2)">
          <input
            type="checkbox"
            class="h-4 w-4"
            checked={ts.jitter.enabled}
            onChange={(e) =>
              changeJitter({ enabled: (e.currentTarget as HTMLInputElement).checked })
            }
          />
          {t("time_strategy.jitter")}
        </label>
        {ts.jitter.enabled && (
          <div class="grid grid-cols-2 gap-2">
            <Field
              label={t("time_strategy.jitter_minutes")}
              htmlFor="rf-jitter-minutes"
              hint={t("time_strategy.jitter_minutes_hint")}
            >
              <input
                id="rf-jitter-minutes"
                type="number"
                min={0}
                step={1}
                class={INPUT_CLASS}
                value={ts.jitter.minutes}
                onInput={(e) =>
                  changeJitter({
                    minutes: Math.max(
                      0,
                      Number.parseInt((e.currentTarget as HTMLInputElement).value, 10) || 0,
                    ),
                  })
                }
              />
            </Field>
            <Field
              label={t("time_strategy.jitter_seed")}
              htmlFor="rf-jitter-seed"
              hint={t("time_strategy.jitter_seed_hint")}
            >
              <input
                id="rf-jitter-seed"
                type="number"
                step={1}
                class={INPUT_CLASS}
                value={ts.jitter.seed}
                onInput={(e) =>
                  changeJitter({
                    seed: Math.max(
                      1,
                      Number.parseInt((e.currentTarget as HTMLInputElement).value, 10) || 1,
                    ),
                  })
                }
              />
            </Field>
          </div>
        )}
      </div>
    </div>
  );
}
