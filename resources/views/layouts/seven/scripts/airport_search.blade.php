<script>

  // TODO: Change Search fields for better search experience.
  document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll("select.airport_search").forEach(function(element) {
      var hubsOnly = element.classList.contains('hubs_only');
      // A home airport among hubs follows the airline chosen in the same form.
      var airlineSelect = hubsOnly && element.dataset.airlineSelect ? document.querySelector(element.dataset.airlineSelect) : null;
      var changes = 0;

      function fetchAirports(query) {
        var url = new URL('{{ Config::get("app.url") }}/api/airports/search');
        var params = Object.assign({
          hubs: hubsOnly ? 1 : 0,
          page: 1,
          orderBy: 'id',
          sortedBy: 'asc'
        }, airlineSelect && airlineSelect.value ? { airline_id: airlineSelect.value } : {}, query);
        Object.keys(params).forEach(key => url.searchParams.append(key, params[key]));
        return fetch(url)
          .then(response => {
            if (!response.ok) {
              throw new Error('Request failed with ' + response.status);
            }
            return response.json();
          })
          .then(json => json.data);
      }

      var select = new TomSelect(element, {
        valueField: 'id',
        labelField: 'description',
        searchField: 'description',
        load: function(query, callback) {
          var change = changes;
          fetchAirports({ search: query })
            // Hubs of the airline chosen before are no longer options.
            .then(airports => callback(change === changes ? airports : []))
            .catch(() => callback());
        }
      });

      if (!airlineSelect) {
        return;
      }

      // Keep the choice while the new airline can use it, else select its only hub, else clear.
      airlineSelect.addEventListener('change', function() {
        var change = ++changes;
        var current = select.getValue();

        (current ? fetchAirports({ id: current }) : Promise.resolve([]))
          .then(kept => kept.length ? kept : fetchAirports({ limit: 2 }))
          .catch(() => [])
          .then(airports => {
            if (change !== changes) {
              return;
            }

            select.clear();
            select.clearOptions();

            if (airports.length === 1) {
              select.addOption(airports[0]);
              select.setValue(airports[0].id);
            }
          });
      });
    });
  });
</script>
