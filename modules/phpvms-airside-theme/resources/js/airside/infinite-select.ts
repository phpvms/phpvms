import { createInfiniteSelect } from "@phpvms/infinite-select";
import type { InfiniteSelectHandle, InfiniteSelectOption, InfiniteSelectPage } from "@phpvms/infinite-select";

/**
 * A select that pages its options from the server as the user scrolls and
 * searches, for `<x-vms::ui.infinite-select>`. The real `<select>` stays in the
 * form, so a plain POST carries the chosen value.
 *
 * The pages come from `getPage` (a Livewire method, null when it failed) or
 * from `url`, a JSON endpoint that returns a Laravel paginated resource:
 * `data[]` plus `meta`. Only `url` takes `params`.
 */
export interface InfiniteSelectConfig {
  getPage?(search: string, page: number): Promise<InfiniteSelectPage | null>;
  url?: string;
  params?: Record<string, string | number | boolean | null | undefined>;
  valueField?: string;
  labelField?: string;
  perPage?: number;
  placeholder?: string;
  emptyText?: string;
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

type Params = Record<string, unknown>;

/**
 * What to select once the options changed: the current choice while it is still
 * among them, else the only option there is, else nothing.
 */
export async function chooseAfterChange(
  current: string,
  fetchRows: (params: Record<string, string | number>) => Promise<InfiniteSelectOption[]>,
): Promise<InfiniteSelectOption | null> {
  if (current !== "") {
    const [kept] = await fetchRows({ id: current });

    if (kept) {
      return kept;
    }
  }

  const rows = await fetchRows({ limit: 2 });

  return rows.length === 1 ? rows[0] : null;
}

interface Magics {
  $refs: { select: HTMLSelectElement };
}

interface State {
  select: InfiniteSelectHandle | null;
  error: string;
  changes: number;
  mount(initial: InfiniteSelectOption | null): void;
}

export function infiniteSelect(config: InfiniteSelectConfig) {
  let params: Params = { ...config.params };

  const fetchPage = async (query: Params): Promise<InfiniteSelectPage> => {
    const url = new URL(config.url ?? "", window.location.origin);

    for (const [key, value] of Object.entries({ ...params, ...query })) {
      // The API rejects an empty `search`.
      if (value !== null && value !== undefined && value !== "") {
        url.searchParams.set(key, String(value));
      }
    }

    const response = await fetch(url, { headers: { Accept: "application/json" } });

    if (!response.ok) {
      throw new Error(`Request failed with ${response.status}`);
    }

    return toPage(await response.json(), config.valueField ?? "id", config.labelField ?? "name");
  };

  const loadPage = async (search: string, page: number): Promise<InfiniteSelectPage> => {
    if (!config.getPage) {
      return fetchPage({ search, page, ...(config.perPage ? { limit: config.perPage } : {}) });
    }

    const result = await config.getPage(search, page);

    if (!result) {
      throw new Error("The options could not be loaded");
    }

    return result;
  };

  return {
    select: null,
    error: "",
    changes: 0,

    init(this: Magics & State) {
      this.mount(config.initial ?? null);
    },

    mount(this: Magics & State, initial: InfiniteSelectOption | null) {
      this.select = createInfiniteSelect(this.$refs.select, {
        placeholder: config.placeholder,
        emptyText: config.emptyText,
        initial,
        onChange: () => {},
        onError: () => {
          this.error = config.errorText;
        },
        getPage: async (search, page) => {
          const result = await loadPage(search, page);
          this.error = "";

          return result;
        },
      });
    },

    /**
     * Search with other params from now on, and keep the choice only while it
     * is still an option. Rebuilding the select drops its pages and any load
     * still on its way.
     */
    async changeParams(this: Magics & State, changed: Params) {
      const change = ++this.changes;
      let current: string;
      let choice: InfiniteSelectOption | null = null;
      let error = "";

      params = { ...params, ...changed };

      try {
        // Ask again about a choice made in the meantime.
        do {
          current = this.$refs.select.value;
          choice = await chooseAfterChange(
            current,
            async (query) => (await fetchPage(query)).options,
          );
        } while (change === this.changes && this.$refs.select.value !== current);
      } catch {
        error = config.errorText;
      }

      // A later change took over while this one waited.
      if (change !== this.changes) {
        return;
      }

      this.select?.destroy();
      this.mount(choice);
      this.error = error;
    },

    destroy(this: State) {
      this.changes++;
      this.select?.destroy();
      this.select = null;
    },
  };
}
