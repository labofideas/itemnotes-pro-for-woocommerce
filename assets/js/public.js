(function ($) {
  function setStatus(message, type) {
    var $status = $('.itemnotes-pro-wrap .inp-status');
    if (!$status.length) return;
    $status.removeClass('is-success is-neutral').addClass(type || 'is-neutral').text(message || '');
  }

  function parseCsvList(raw) {
    if (!raw) return [];
    return String(raw)
      .split(',')
      .map(function (v) { return v.trim().toLowerCase(); })
      .filter(Boolean);
  }

  function getFieldValue(fieldId) {
    var selector = '[name="inp_fields[' + fieldId + ']"], [name="inp_fields[' + fieldId + '][]"]';
    var $target = $(selector);
    if (!$target.length) return '';

    if ($target.first().is(':checkbox')) {
      return $target.first().is(':checked') ? '1' : '';
    }
    if ($target.first().is(':radio')) {
      return $('[name="inp_fields[' + fieldId + ']"]:checked').val() || '';
    }
    return String($target.first().val() || '');
  }

  function compareNumeric(left, op, right) {
    if (op === '>') return left > right;
    if (op === '<') return left < right;
    if (op === '>=') return left >= right;
    if (op === '<=') return left <= right;
    return left === right;
  }

  function evalCustomRule(rule, context) {
    if (!rule) return true;
    var tokens = String(rule).split(/\s*&&\s*/);

    for (var i = 0; i < tokens.length; i++) {
      var token = $.trim(tokens[i]);
      if (!token) continue;

      var m;
      m = token.match(/^qty\s*(>=|<=|>|<|=)\s*(\d+)$/i);
      if (m) {
        if (!compareNumeric(context.qty, m[1], parseFloat(m[2]))) return false;
        continue;
      }

      m = token.match(/^subtotal\s*(>=|<=|>|<|=)\s*(\d+(?:\.\d+)?)$/i);
      if (m) {
        if (!compareNumeric(context.subtotal, m[1], parseFloat(m[2]))) return false;
        continue;
      }

      m = token.match(/^role:(.+)$/i);
      if (m) {
        if (context.userRole !== $.trim(m[1]).toLowerCase()) return false;
        continue;
      }

      m = token.match(/^variation:(\d+)$/i);
      if (m) {
        if (String(context.variationId) !== m[1]) return false;
        continue;
      }

      m = token.match(/^category:(.+)$/i);
      if (m) {
        if (context.categories.indexOf($.trim(m[1]).toLowerCase()) === -1) return false;
        continue;
      }

      m = token.match(/^field:([a-zA-Z0-9_\-]+)\s*(=|!=|~)\s*(.+)$/);
      if (m) {
        var val = getFieldValue(m[1]);
        var expected = $.trim(m[3]);
        if (m[2] === '=' && val !== expected) return false;
        if (m[2] === '!=' && val === expected) return false;
        if (m[2] === '~' && val.indexOf(expected) === -1) return false;
      }
    }

    return true;
  }

  function updateCounter($input, maxChars) {
    var current = ($input.val() || '').length;
    var id = $input.attr('id');
    $('[data-for="' + id + '"]').text(current + '/' + maxChars);
  }

  function evaluateLogic() {
    var qty = parseInt($('form.cart input.qty').val() || '1', 10);
    var variationId = parseInt($('form.cart input.variation_id').val() || '0', 10);

    $('.inp-logic').each(function () {
      var $wrapper = $(this);
      var condField = $wrapper.data('cond-field');
      var condOp = $wrapper.data('cond-operator') || 'equals';
      var condValue = String($wrapper.data('cond-value') || '');
      var minQty = parseInt($wrapper.data('min-qty') || '0', 10);
      var minSubtotal = parseFloat($wrapper.data('min-subtotal') || '0');
      var subtotal = parseFloat($wrapper.data('cart-subtotal') || '0');
      var userRoles = parseCsvList($wrapper.data('user-roles'));
      var variationIds = parseCsvList($wrapper.data('variation-ids'));
      var categories = parseCsvList($wrapper.data('categories'));
      var customRule = String($wrapper.data('custom-rule') || '');

      var wrapUserRole = String($('.itemnotes-pro-wrap').data('user-role') || 'guest').toLowerCase();
      var wrapCategories = parseCsvList($('.itemnotes-pro-wrap').data('product-categories'));

      var visible = true;

      if (minQty > 0 && qty < minQty) visible = false;
      if (minSubtotal > 0 && subtotal < minSubtotal) visible = false;
      if (userRoles.length && userRoles.indexOf(wrapUserRole) === -1) visible = false;
      if (variationIds.length && variationIds.indexOf(String(variationId)) === -1) visible = false;
      if (categories.length) {
        var matchCategory = categories.some(function (slug) {
          return wrapCategories.indexOf(slug) !== -1;
        });
        if (!matchCategory) visible = false;
      }

      if (condField) {
        var targetVal = getFieldValue(condField);
        if (condOp === 'not_equals') {
          visible = visible && targetVal !== condValue;
        } else if (condOp === 'contains') {
          visible = visible && targetVal.indexOf(condValue) !== -1;
        } else {
          visible = visible && targetVal === condValue;
        }
      }

      if (visible && customRule) {
        visible = evalCustomRule(customRule, {
          qty: qty,
          subtotal: subtotal,
          userRole: wrapUserRole,
          variationId: variationId,
          categories: wrapCategories
        });
      }

      $wrapper.toggle(visible);
      $wrapper.find('input,select,textarea').prop('disabled', !visible);
    });
  }

  var autosaveTimeout;
  function autosaveDraft() {
    clearTimeout(autosaveTimeout);
    setStatus('Saving draft...', 'is-neutral');
    autosaveTimeout = setTimeout(function () {
      var fields = {};
      var productId = $('input[name="itemnotes_product_id"]').val();

      $('[name^="inp_fields["]').each(function () {
        var match = this.name.match(/inp_fields\[([^\]]+)\]/);
        if (!match) return;

        var key = match[1];
        if ($(this).is(':checkbox')) {
          fields[key] = $(this).is(':checked') ? '1' : '';
        } else {
          fields[key] = $(this).val();
        }
      });

      $.post(itemnotesPro.ajaxUrl, {
        action: 'itemnotes_pro_autosave',
        nonce: itemnotesPro.nonce,
        product_id: productId,
        fields: fields
      }).done(function () {
        setStatus('Draft saved', 'is-success');
      }).fail(function () {
        setStatus('Autosave unavailable', 'is-neutral');
      });
    }, 500);
  }

  $(document).on('input change', '[name^="inp_fields["]', function () {
    var $input = $(this);
    var $counter = $input.closest('.inp-field').find('.inp-counter');

    if ($counter.length) {
      var maxChars = parseInt($counter.text().split('/')[1] || '0', 10);
      if (maxChars > 0) updateCounter($input, maxChars);
    }

    evaluateLogic();
    autosaveDraft();
  });

  $(document).on('change keyup', 'form.cart input.qty, form.cart input.variation_id, form.variations_form select', evaluateLogic);

  $(document).on('click', '.itemnotes-pro-wrap .inp-toggle', function () {
    var $btn = $(this);
    var $wrap = $btn.closest('.itemnotes-pro-wrap');
    var $fields = $wrap.find('.inp-fields');
    var expanded = $btn.attr('aria-expanded') !== 'false';
    $fields.toggle(expanded ? false : true);
    $btn.attr('aria-expanded', expanded ? 'false' : 'true');
    $btn.text(expanded ? 'Expand' : 'Collapse');
  });

  $(function () {
    evaluateLogic();
    setStatus('Ready', 'is-neutral');
    $('.inp-counter').each(function () {
      var id = $(this).data('for');
      var maxChars = parseInt($(this).text().split('/')[1] || '0', 10);
      var $input = $('#' + id);
      if ($input.length && maxChars > 0) updateCounter($input, maxChars);
    });
  });
})(jQuery);
