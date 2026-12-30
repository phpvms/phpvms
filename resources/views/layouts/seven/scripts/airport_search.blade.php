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

      var message = document.createElement('div');
      message.className = 'form-text text-danger';
      message.setAttribute('role', 'alert');
      select.wrapper.insertAdjacentElement('afterend', message);
      select.on('change', () => { message.textContent = ''; });

      // On the profile, the saved home comes back with the saved airline, even one that no longer fits.
      var saved = null;
      if ('restoreSaved' in element.dataset) {
        var home = select.options[select.getValue()];
        saved = { airline: airlineSelect.value, home: home ? { id: home.id, description: home.description } : null };
      }

      function choose(airport) {
        select.clear();
        select.clearOptions();

        if (airport) {
          select.addOption(airport);
          select.setValue(airport.id);
        }
      }

      // Keep the choice while the new airline can use it, else select its only hub, else clear.
      function follow(change) {
        var current = select.getValue();

        (current ? fetchAirports({ id: current }) : Promise.resolve([]))
          .then(kept => kept.length ? kept : fetchAirports({ limit: 2 }))
          .then(airports => {
            if (change !== changes) {
              return;
            }

            // Ask again about a choice made in the meantime.
            if (select.getValue() !== current) {
              follow(change);
              return;
            }

            choose(airports.length === 1 ? airports[0] : null);
          })
          .catch(() => {
            if (change === changes) {
              // Keep the choice: the server checks it on save.
              select.clearOptions();
              message.textContent = @json(__('airports.hubs_not_loaded'));
            }
          });
      }

      airlineSelect.addEventListener('change', function() {
        changes++;
        message.textContent = '';

        if (saved && airlineSelect.value === saved.airline) {
          choose(saved.home);
          return;
        }

        follow(changes);
      });
    });
  });
</script>
