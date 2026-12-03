/* zmeny.js — stránka Správa → Zmeny: motív, karty generácií, hľadanie a filter migrácií.
   Vkladá sa priamo do admin/zmeny.php (nie je v cache service workera). */
    (function () {
      var root = document.documentElement;
      var tabButtons = Array.prototype.slice.call(document.querySelectorAll('.tab-btn'));
      var themeBtn = document.getElementById('theme-toggle');
      var themeIcon = document.getElementById('theme-icon');
      var groups = document.querySelectorAll('.major-group');
      var searchInput = document.getElementById('release-search');
      var migBtn = document.getElementById('migration-filter');
      var emptyState = document.getElementById('empty-state');

      // predvolená je prvá karta (najnovšia generácia)
      var activeTab = tabButtons.length ? tabButtons[0].getAttribute('data-tab') : 'all';
      var onlyMigration = false;
      var query = '';

      // classList.toggle nevie reťazec s medzerami – rozdelíme ho na jednotlivé triedy
      function setClasses(el, classes, on) {
        classes.split(' ').forEach(function (c) { if (c) el.classList.toggle(c, on); });
      }

      // --- Motív (svetlý / tmavý) ---
      function syncThemeIcon() {
        var isDark = root.classList.contains('dark');
        if (themeIcon) themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
        if (themeBtn) themeBtn.setAttribute('aria-label', isDark ? 'Prepnúť na svetlý režim' : 'Prepnúť na tmavý režim');
      }
      syncThemeIcon();
      if (themeBtn) {
        themeBtn.addEventListener('click', function () {
          var isDark = !root.classList.contains('dark');
          root.classList.toggle('dark', isDark);
          // rovnaký kľúč a atribút ako theme.js v appke, nech je motív všade jednotný
          root.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
          try { localStorage.setItem('nas-theme', isDark ? 'dark' : 'light'); } catch (e) {}
          syncThemeIcon();
        });
      }

      // --- Filtrovanie ---
      var TAB_ON = 'bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary';
      var TAB_OFF = 'text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-lowest dark:hover:bg-dark-surface-container-lowest';
      var MIG_ON = 'bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary';
      var MIG_OFF = 'bg-light-surface-container-lowest dark:bg-dark-surface-container-low text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low';
      var MIG_ICON_ON = 'text-light-on-secondary dark:text-dark-on-secondary';
      var MIG_ICON_OFF = 'text-light-secondary dark:text-dark-secondary';

      function selectTab(key) {
        activeTab = key;
        tabButtons.forEach(function (b) {
          var isSel = b.getAttribute('data-tab') === key;
          b.setAttribute('aria-selected', isSel ? 'true' : 'false');
          b.tabIndex = isSel ? 0 : -1;
          setClasses(b, TAB_OFF, !isSel);
          setClasses(b, TAB_ON, isSel);
          if (isSel && b.scrollIntoView) b.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        });
      }

      function applyFilters() {
        var totalVisible = 0;
        groups.forEach(function (group) {
          var groupMatchesTab = activeTab === 'all' || activeTab === group.getAttribute('data-group');
          var visibleInGroup = 0;
          group.querySelectorAll('.release-card').forEach(function (card) {
            var isMig = card.getAttribute('data-migration') === 'true';
            var hay = card.getAttribute('data-search') || '';
            var show = groupMatchesTab && (!onlyMigration || isMig) && (!query || hay.indexOf(query) !== -1);
            card.classList.toggle('hidden', !show);
            if (show) { visibleInGroup++; totalVisible++; }
            // pri hľadaní otvor nájdené staršie vydania, nech je zhoda hneď vidieť
            if (card.tagName === 'DETAILS') {
              if (query && show) { card.open = true; card.dataset.autoOpen = '1'; }
              else if (!query && card.dataset.autoOpen) { card.open = false; delete card.dataset.autoOpen; }
            }
          });
          group.classList.toggle('hidden', !groupMatchesTab || visibleInGroup === 0);
        });
        if (emptyState) emptyState.classList.toggle('hidden', totalVisible > 0);
      }

      tabButtons.forEach(function (btn, i) {
        btn.addEventListener('click', function () {
          selectTab(btn.getAttribute('data-tab'));
          applyFilters();
        });
        // šípky doľava/doprava medzi kartami
        btn.addEventListener('keydown', function (e) {
          if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
          e.preventDefault();
          var next = tabButtons[(i + (e.key === 'ArrowRight' ? 1 : tabButtons.length - 1)) % tabButtons.length];
          next.focus();
          next.click();
        });
      });

      if (migBtn) {
        var migIcon = migBtn.querySelector('.material-symbols-outlined');
        migBtn.addEventListener('click', function () {
          onlyMigration = !onlyMigration;
          migBtn.setAttribute('aria-pressed', onlyMigration ? 'true' : 'false');
          setClasses(migBtn, MIG_OFF, !onlyMigration);
          setClasses(migBtn, MIG_ON, onlyMigration);
          if (migIcon) {
            setClasses(migIcon, MIG_ICON_OFF, !onlyMigration);
            setClasses(migIcon, MIG_ICON_ON, onlyMigration);
          }
          applyFilters();
        });
      }

      if (searchInput) {
        searchInput.addEventListener('input', function (e) {
          query = (e.target.value || '').trim().toLowerCase();
          if (query && activeTab !== 'all') selectTab('all');
          applyFilters();
        });
      }

      selectTab(activeTab);
      applyFilters();
    })();
