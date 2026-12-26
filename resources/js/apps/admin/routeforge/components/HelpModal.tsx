/**
 * Generic help modal — shows a titled list of options with descriptions.
 *
 * Used by TopologyPicker and PresetPicker so the user can read every
 * option's effect side-by-side instead of cycling through them in the
 * select. Backdrop click or the Close button dismisses; the current
 * selection is visually highlighted so the user can anchor on it.
 *
 * Visuals + a11y mirror LintReportDialog so this stays consistent
 * without pulling in a real dialog library.
 */

import type { ComponentChildren } from "preact";

import { t } from "../lib/i18n";

export type HelpModalItem = {
  /** Stable key used for highlighting the current selection + React keys. */
  key: string;
  /** Short heading shown in bold (e.g., "Hub → Spokes"). */
  label: string;
  /** Plain-text description; one sentence is best. */
  description: string;
};

export type HelpModalProps = {
  open: boolean;
  title: string;
  /** Optional subtitle/intro shown under the title. */
  subtitle?: string;
  items: HelpModalItem[];
  /** Item key matching the user's current selection (highlighted). */
  currentKey?: string;
  onClose: () => void;
};

export function HelpModal({ open, title, subtitle, items, currentKey, onClose }: HelpModalProps) {
  if (!open) {
    return null;
  }

  return (
    <ModalBackdrop onClick={onClose}>
      <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="rf-help-title"
        class="flex max-h-[80vh] w-full max-w-lg flex-col rounded-lg bg-(--surface) shadow-xl"
        onClick={(e) => e.stopPropagation()}
      >
        <header class="border-b border-(--line) px-5 py-3">
          <h2 id="rf-help-title" class="text-base font-semibold text-(--ink)">
            {title}
          </h2>
          {subtitle !== undefined && subtitle !== "" && (
            <p class="mt-1 text-sm text-(--ink-3)">{subtitle}</p>
          )}
        </header>
        <div class="flex-1 overflow-auto px-5 py-3">
          <ul class="space-y-2">
            {items.map((item) => {
              const isCurrent = item.key === currentKey;
              const ring = isCurrent ? "border-primary-400 bg-(--surface-2)" : "border-(--line)";
              return (
                <li key={item.key} class={`rounded border px-3 py-2 ${ring}`}>
                  <div class="flex items-center gap-2 text-sm font-semibold text-(--ink)">
                    {item.label}
                    {isCurrent && (
                      <span class="rounded bg-primary-600 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-white">
                        {t("help.selected")}
                      </span>
                    )}
                  </div>
                  <p class="mt-1 text-sm text-(--ink-2)">{item.description}</p>
                </li>
              );
            })}
          </ul>
        </div>
        <footer class="flex justify-end gap-2 border-t border-(--line) px-5 py-3">
          <button type="button" class="fi-btn fi-color-gray" onClick={onClose}>
            {t("lint_dialog_extra.close")}
          </button>
        </footer>
      </div>
    </ModalBackdrop>
  );
}

type ModalBackdropProps = {
  children: ComponentChildren;
  onClick: () => void;
};

function ModalBackdrop({ children, onClick }: ModalBackdropProps) {
  return (
    <div
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
      onClick={onClick}
    >
      {children}
    </div>
  );
}
