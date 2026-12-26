/**
 * Preset picker — reused twice (route preset + frequency preset) via the
 * `kind` prop.
 *
 * On change, merges the preset's patch into form.value. Selecting `custom`
 * applies an empty patch (no-op). Selecting a non-custom preset OVERWRITES
 * the corresponding form fields — there is no merge-with-edit step in v1
 * (Decision 3: explicit lifecycle, simple beats clever).
 *
 * Visual selection state always reflects the form value, not internal state,
 * so a draft resume + preset list re-render stays in sync.
 */

import { useState } from "preact/hooks";

import { t } from "../lib/i18n";
import { form } from "../state/store";
import {
  FREQUENCY_PRESET_ORDER,
  frequencyPresetPatch,
  ROUTE_PRESET_ORDER,
  routePresetPatch,
} from "../lib/presets";
import type { FrequencyPreset, RoutePreset } from "../state/types";
import { Field, SELECT_CLASS } from "./Field";
import { HelpModal, type HelpModalItem } from "./HelpModal";

export type PresetPickerProps = {
  kind: "route" | "frequency";
};

export function PresetPicker({ kind }: PresetPickerProps) {
  if (kind === "route") {
    return <RoutePresetPicker />;
  }
  return <FrequencyPresetPicker />;
}

function RoutePresetPicker() {
  const f = form.value;
  const [helpOpen, setHelpOpen] = useState<boolean>(false);

  function handleChange(e: Event): void {
    const next = (e.currentTarget as HTMLSelectElement).value as RoutePreset;
    const patch = routePresetPatch(next);
    // Read the freshest form value at apply time so concurrent edits
    // (an airport picker mutating origins between render and event) survive
    // this update instead of being clobbered by the captured `f` snapshot.
    const current = form.value;
    form.value = {
      ...current,
      route_preset: next,
      ...patch,
    };
  }

  const helpItems: HelpModalItem[] = ROUTE_PRESET_ORDER.map((p) => ({
    key: p,
    label: t(`route_presets.${p}`),
    description: t(`route_preset_help.${p}`),
  }));

  return (
    <>
      <Field
        label={t("form.route_preset")}
        htmlFor="rf-route-preset"
        hint={t("form_hint.route_preset")}
        onHelpClick={() => setHelpOpen(true)}
        helpAriaLabel={t("help.route_presets")}
      >
        <select
          id="rf-route-preset"
          class={SELECT_CLASS}
          value={f.route_preset}
          onChange={handleChange}
        >
          {ROUTE_PRESET_ORDER.map((p) => (
            <option key={p} value={p}>
              {t(`route_presets.${p}`)}
            </option>
          ))}
        </select>
      </Field>
      <HelpModal
        open={helpOpen}
        title={t("form.route_preset")}
        subtitle={t("help.route_presets_subtitle")}
        items={helpItems}
        currentKey={f.route_preset}
        onClose={() => setHelpOpen(false)}
      />
    </>
  );
}

function FrequencyPresetPicker() {
  const f = form.value;

  function handleChange(e: Event): void {
    const next = (e.currentTarget as HTMLSelectElement).value as FrequencyPreset;
    const patch = frequencyPresetPatch(next);
    const current = form.value;
    form.value = {
      ...current,
      frequency_preset: next,
      ...patch,
    };
  }

  return (
    <Field
      label={t("form.frequency_preset")}
      htmlFor="rf-frequency-preset"
      hint={t("form_hint.frequency_preset")}
      tooltip={t("help.frequency_presets")}
    >
      <select
        id="rf-frequency-preset"
        class={SELECT_CLASS}
        value={f.frequency_preset}
        onChange={handleChange}
      >
        {FREQUENCY_PRESET_ORDER.map((p) => (
          <option key={p} value={p}>
            {t(`frequency_presets.${p}`)}
          </option>
        ))}
      </select>
    </Field>
  );
}
