import { createInfiniteSelect } from "@phpvms/infinite-select";
import type { InfiniteSelectHandle, InfiniteSelectOption, InfiniteSelectPage } from "@phpvms/infinite-select";

/**
 * A select that pages its options from a paginated JSON endpoint as the user
 * scrolls and searches, for `<x-vms::ui.infinite-select>`. The real `<select>`
 * stays in the form, so a plain POST carries the chosen value.
 *
 * The endpoint returns a Laravel paginated resource: `data[]` plus `meta`.
 */
export interface InfiniteSelectConfig {
  url: string;
  params?: Record<string, string | number | boolean | null | undefined>;
  valueField: string;
  labelField: string;
  perPage?: number;
  placeholder?: string;
  initial?: InfiniteSelectOption | null;
  errorText: string;
}

interface PagedBody {
  data: Record<string, unknown>[];
  meta: { current_page: number; last_page: number };
}

export function toPage({ data, meta }: PagedBody, valueField: string, labelField: string): InfiniteSelectPage {
  return {
    options: data.map((row) => ({
      value: String(row[valueField]),
      label: String(row[labelField]),
    })),
    hasMore: meta.current_page < meta.last_page,
  };
}

interface Magics {
  $refs: { select: HTMLSelectElement };
}

interface State {
  select: InfiniteSelectHandle | null;
  error: string;
}

export function infiniteSelect(config: InfiniteSelectConfig) {
  return {
    select: null,
    error: "",

    init(this: Magics & State) {
      this.select = createInfiniteSelect(this.$refs.select, {
        placeholder: config.placeholder,
        initial: config.initial ?? null,
        onChange: () => {},
        onError: () => {
          this.error = config.errorText;
        },
        getPage: async (search, page) => {
          const url = new URL(config.url, window.location.origin);
          const params: Record<string, unknown> = { ...config.params, search, page };

          if (config.perPage) {
            params.limit = config.perPage;
          }

          for (const [key, value] of Object.entries(params)) {
            // The API rejects an empty `search`.
            if (value !== null && value !== undefined && value !== "") {
              url.searchParams.set(key, String(value));
            }
          }

          const response = await fetch(url, { headers: { Accept: "application/json" } });

          if (!response.ok) {
            throw new Error(`Request failed with ${response.status}`);
          }

          const result = toPage(await response.json(), config.valueField, config.labelField);
          this.error = "";

          return result;
        },
      });
    },

    destroy(this: State) {
      this.select?.destroy();
      this.select = null;
    },
  };
}
