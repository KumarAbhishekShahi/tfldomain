/* Progressive enhancement only — every page works with JavaScript disabled. */
(function () {
  'use strict';

  /* Limit multi-select chips to the stated maximum, without blocking the keyboard. */
  var chips = document.querySelectorAll('.pick-chip input[type=checkbox][data-max]');
  if (chips.length) {
    var max = parseInt(chips[0].getAttribute('data-max'), 10) || 3;
    var sync = function () {
      var checked = document.querySelectorAll('.pick-chip input:checked').length;
      chips.forEach(function (c) {
        if (!c.checked) c.disabled = checked >= max;
      });
    };
    chips.forEach(function (c) { c.addEventListener('change', sync); });
    sync();
  }

  /* Gentle nudge if a page is left mostly blank — never blocks submission. */
  var form = document.getElementById('qform');
  if (form) {
    form.addEventListener('submit', function (ev) {
      var nav = ev.submitter && ev.submitter.value;
      if (nav === 'back') return;
      var groups = {};
      form.querySelectorAll('input[type=radio]').forEach(function (r) { groups[r.name] = groups[r.name] || false; });
      form.querySelectorAll('input[type=radio]:checked').forEach(function (r) { groups[r.name] = true; });
      var names = Object.keys(groups);
      if (!names.length) return;
      var answered = names.filter(function (n) { return groups[n]; }).length;
      if (answered === 0 && names.length > 2 && !form.dataset.warned) {
        form.dataset.warned = '1';
        ev.preventDefault();
        var note = document.createElement('p');
        note.className = 'flash';
        note.textContent = 'Nothing is answered on this page yet. You can skip it — press Continue again if that is what you want.';
        form.insertBefore(note, form.firstChild);
        note.scrollIntoView({ block: 'center' });
      }
    });
  }

  /* Copy a share link on click. */
  document.querySelectorAll('.share-in').forEach(function (i) {
    i.addEventListener('click', function () {
      i.select();
      if (navigator.clipboard) navigator.clipboard.writeText(i.value).catch(function () {});
    });
  });
})();
