(function ($) {
  function addRow() {
    var $template = $('#inp-row-template .inp-template-row').clone();
    var index = Date.now();
    $template.removeClass('inp-template-row');
    $template.html($template.html().replaceAll('__INDEX__', index));
    $('#inp-field-builder tbody').append($template);
  }

  $(document).on('click', '#inp-add-field-row', function (e) {
    e.preventDefault();
    addRow();
  });

  $(document).on('click', '.inp-remove-row', function (e) {
    e.preventDefault();
    $(this).closest('tr').remove();
  });

  $(function () {
    $('#inp-field-builder tbody').sortable({
      handle: '.inp-drag',
      axis: 'y'
    });
  });
})(jQuery);
