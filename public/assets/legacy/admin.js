/* What 7.x add-on admin scripts expect from the old layout. Loads after jQuery, before the page's scripts. */
(function ($) {
  // Only decoration or gone: without these calls throwing, the rest of the page's script still runs.
  const noop = function () { return this; };
  ['select2', 'editable', 'datetimepicker', 'datepicker', 'bdatepicker', 'tooltip', 'popover', 'pjax',
    'collapse', 'button', 'alert', 'affix', 'carousel', 'scrollspy'].forEach((name) => { $.fn[name] = noop; });
  $.fn.select2.defaults = { set: noop };
  $.fn.editable.defaults = {};
  window.Pikaday = function () {};
  window.initPlugins = function () {};

  // iCheck's events and its check/uncheck, on the native checkbox or radio.
  $(document).on('change', '.phpvms-legacy :checkbox, .phpvms-legacy :radio', function () {
    $(this).trigger('ifChanged').trigger(this.checked ? 'ifChecked' : 'ifUnchecked');
  });
  $.fn.iCheck = function (action) {
    if (action === 'check' || action === 'uncheck') {
      this.filter(action === 'check' ? ':not(:checked)' : ':checked').prop('checked', action === 'check').trigger('change');
    }
    return this;
  };

  // pjax swapped part of the page. A normal page load saves the same data.
  $.pjax = {
    submit(event) {
      event.preventDefault();
      const form = $(event.target).closest('form')[0];
      const button = (event.originalEvent ?? event).submitter;
      if (button?.name) {
        $(form).append($('<input type="hidden">').attr({ name: button.name, value: button.value }));
      }
      ['action', 'method', 'target'].forEach((name) => button?.hasAttribute(`form${name}`) && form.setAttribute(name, button.getAttribute(`form${name}`)));
      // Not requestSubmit(), which would run the page's handler again. An input named "submit" hides form.submit.
      HTMLFormElement.prototype.submit.call(form);
    },
    click(event) {
      // A click the page already cancelled (a declined confirm) stays cancelled.
      if (event.isDefaultPrevented?.() || event.which > 1 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
      }
      event.preventDefault();
      location.assign($(event.target).closest('a')[0].href);
    },
  };

  // A modal is a native popover: top layer, backdrop and Escape come with it.
  function toggleModal(el, show, relatedTarget) {
    if (show === el.matches(':popover-open')) {
      return;
    }
    if (!show) {
      el.hidePopover();
      return;
    }
    if (!el.hasAttribute('popover')) {
      el.setAttribute('popover', 'auto');
      el.addEventListener('toggle', (event) => $(el).trigger(event.newState === 'open' ? 'shown.bs.modal' : 'hidden.bs.modal'));
    }
    $(el).trigger($.Event('show.bs.modal', { relatedTarget }));
    el.showPopover();
  }

  $.fn.modal = function (action) {
    return this.each(function () {
      toggleModal(this, action === 'toggle' ? !this.matches(':popover-open') : action !== 'hide' && action?.show !== false);
    });
  };
  $.fn.dropdown = function (action) { return action === 'toggle' ? this.trigger('click') : this; };
  $.fn.tab = function (action) { return action === 'show' ? this.trigger('click') : this; };

  // find() reads the attribute as a selector only; $() would also build HTML from it.
  const target = (trigger) => $(document).find($(trigger).attr('data-target') || $(trigger).attr('href'));

  $(document)
    .on('click', '.phpvms-legacy [data-toggle="modal"]', function (event) {
      event.preventDefault();
      target(this).each((i, el) => toggleModal(el, true, this));
    })
    .on('click', '.phpvms-legacy [data-dismiss="modal"]', function () { $(this).closest('.modal').modal('hide'); })
    .on('click', '.phpvms-legacy [data-dismiss="alert"]', function () { $(this).closest('.alert').remove(); })
    .on('click', '.phpvms-legacy [data-toggle="tab"], .phpvms-legacy [data-toggle="pill"]', function (event) {
      event.preventDefault();
      $(this).closest('.nav, [role="tablist"]').find('.active').removeClass('active');
      $(this).addClass('active').parent('li').addClass('active');
      target(this).addClass('active').siblings('.tab-pane').removeClass('active');
    })
    // One handler for dropdowns, so that a click anywhere else closes them.
    .on('click', (event) => {
      const toggle = $(event.target).closest('.phpvms-legacy [data-toggle="dropdown"]');
      $('.phpvms-legacy .dropdown-menu').parent('.open').not(toggle.parent()).removeClass('open');
      if (toggle.length) {
        event.preventDefault();
        toggle.parent().toggleClass('open');
      }
    })
    .on('keydown', (event) => {
      if (event.key === 'Escape') {
        $('.phpvms-legacy .dropdown-menu').parent('.open').removeClass('open');
      }
    });
})(jQuery);
