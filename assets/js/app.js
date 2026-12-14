/* Attendify - small shared behaviours */
(function ($) {
  'use strict';

  // Fill the class-arm <select> that depends on a class <select>.
  // Markup: <select data-arms="#box" data-arms-url="ajaxClassArms.php" data-selected="3">
  function loadArms($sel) {
    var $box = $($sel.data('arms'));
    var cid = $sel.val();
    if (!cid) { $box.empty(); return; }
    var url = $sel.data('armsUrl') + ($sel.data('armsUrl').indexOf('?') > -1 ? '&' : '?') + 'cid=' + encodeURIComponent(cid) +
              '&sel=' + encodeURIComponent($sel.data('selected') || 0);
    $.get(url)
      .done(function (html) { $box.html(html); })
      .fail(function () { $box.html('<div class="text-danger small">Could not load class arms. Please refresh the page.</div>'); });
  }

  $(function () {
    if ($.fn.DataTable) {
      $('table.js-datatable').each(function () {
        $(this).DataTable({ pageLength: 10, paging: !$(this).data('noPaging') });
      });
    }

    $('select[data-arms]').each(function () {
      var $s = $(this);
      if ($s.val()) { loadArms($s); }
      $s.on('change', function () { $s.data('selected', 0); loadArms($s); });
    });

    // <a data-confirm="Are you sure?"> asks before following the link
    $(document).on('click', '[data-confirm]', function (e) {
      if (!window.confirm($(this).data('confirm'))) { e.preventDefault(); }
    });

    // Show/hide form parts depending on a <select data-toggle-parts>: <div data-show-for="2,3"> ... </div>
    $('select[data-toggle-parts]').on('change', function () {
      var v = String($(this).val());
      $('[data-show-for]').each(function () {
        var show = (',' + $(this).data('showFor') + ',').indexOf(',' + v + ',') > -1;
        $(this).toggle(show).find('input').prop('disabled', !show);
      });
    }).trigger('change');

    // <select data-autosubmit> sends its form as soon as the choice changes
    $('select[data-autosubmit]').on('change', function () { this.form.submit(); });

    // <button data-print> prints the page (used for the one-time password list)
    $(document).on('click', '[data-print]', function () { window.print(); });

    // "Select all" checkbox for the attendance sheet
    $('#checkAll').on('change', function () { $('input.att-check').prop('checked', this.checked); });
  });
})(jQuery);
