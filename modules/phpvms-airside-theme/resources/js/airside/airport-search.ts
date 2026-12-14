export interface AirportResult {
  id: string;
  description: string;
}

/**
 * Home airport search for the registration form. Posts the chosen airport's
 * id (the API's `id`). `endpoint` is the Laravel-generated search URL, so an
 * install under a subfolder searches its own API. Every input and choice bumps
 * `request`, and a response only lands if it is still the latest request.
 */
export function airportSearch(endpoint: string, hubsOnly = false, selected = "", selectedLabel = "") {
  return {
    query: "",
    results: [] as AirportResult[],
    selected,
    selectedLabel,
    request: 0,

    invalidate() {
      this.request++;
    },

    async search() {
      const request = ++this.request;

      if (this.query.trim().length < 2) {
        this.results = [];

        return;
      }

      const url = new URL(endpoint, window.location.origin);

      url.search = new URLSearchParams({
        search: this.query,
        hubs: hubsOnly ? "1" : "0",
        page: "1",
        orderBy: "id",
        sortedBy: "asc",
      }).toString();

      let results: AirportResult[] = [];

      try {
        const response = await fetch(url, { headers: { Accept: "application/json" } });

        results = response.ok ? ((await response.json()).data ?? []) : [];
      } catch {
        results = [];
      }

      if (request === this.request) {
        this.results = results;
      }
    },

    choose(airport: AirportResult) {
      this.request++;
      this.selected = airport.id;
      this.selectedLabel = airport.description;
      this.query = "";
      this.results = [];
    },
  };
}
