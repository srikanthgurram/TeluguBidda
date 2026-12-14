/* Telugu Bidda theme: small progressive enhancements. Everything works without it. */
(function () {
  // "12 నిమిషాల క్రితం" from each <time data-rel>, worked out in the reader's browser so a cached
  // page never shows a stale "just now". Older than 30 days: the printed date stays.
  function rel() {
    document.querySelectorAll('.tbt-home time[data-rel]').forEach(function (t) {
      var s = (Date.now() - Date.parse(t.getAttribute('datetime'))) / 1000, n;
      if (isNaN(s) || s < 0) return;
      if (s < 60) t.textContent = 'ఇప్పుడే';
      else if (s < 3600) { n = Math.floor(s / 60); t.textContent = n + (n === 1 ? ' నిమిషం' : ' నిమిషాల') + ' క్రితం'; }
      else if (s < 86400) { n = Math.floor(s / 3600); t.textContent = n + (n === 1 ? ' గంట' : ' గంటల') + ' క్రితం'; }
      else if (s < 172800) t.textContent = 'నిన్న';
      else if (s < 2592000) t.textContent = Math.floor(s / 86400) + ' రోజుల క్రితం';
    });
  }
  rel();
  setInterval(rel, 60000);

  // header search: focus the box when it opens, close it with Escape
  var find = document.querySelector('.tbt-find');
  if (find) {
    find.addEventListener('toggle', function () {
      if (find.open) { var q = find.querySelector('input'); if (q) q.focus(); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && find.open) { find.open = false; find.querySelector('summary').focus(); }
    });
  }
})();
