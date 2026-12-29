(function () {
    'use strict';

    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var toggle = document.getElementById('menuToggle');
    var mobileMenuTrigger = document.getElementById('pcmsMobileMenuTrigger');
    var closeButton = document.getElementById('sidebarClose');
    var dateEl = document.getElementById('headerDate');
    var storageKey = 'pcmsSidebarOpenV4';

    if (dateEl && !dateEl.textContent.trim()) {
        dateEl.textContent = new Date().toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    function readSidebarOpenState() {
        try {
            return window.localStorage.getItem(storageKey) === 'true';
        } catch (error) {
            return false;
        }
    }

    function saveSidebarOpenState(isOpen) {
        try {
            window.localStorage.setItem(storageKey, isOpen ? 'true' : 'false');
        } catch (error) {
            // Navigation remains usable when browser storage is unavailable.
        }
    }

    function updateNavigationAccessibility(isOpen) {
        if (toggle) {
            var label = isOpen ? 'Close Menu' : 'Open Menu';
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
            var toggleIcon = toggle.querySelector('i');
            if (toggleIcon) {
                toggleIcon.className = isOpen ? 'fas fa-xmark' : 'fas fa-bars';
            }
        }

        if (mobileMenuTrigger) {
            mobileMenuTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            mobileMenuTrigger.classList.toggle('is-open', isOpen);
        }

        if (sidebar) {
            sidebar.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            sidebar.inert = !isOpen;
        }

        if (overlay) {
            overlay.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        }
    }

    function isSidebarOpen() {
        if (!sidebar) return false;
        return !document.body.classList.contains('sidebar-collapsed') || sidebar.classList.contains('open');
    }

    function closeSidebar(persist) {
        if (!sidebar) return;
        document.body.classList.add('sidebar-collapsed');
        document.body.classList.remove('sidebar-mobile-open');
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('visible');
        if (persist !== false) {
            saveSidebarOpenState(false);
        }
        updateNavigationAccessibility(false);
    }

    function openSidebar(persist) {
        if (!sidebar) return;
        document.body.classList.remove('sidebar-collapsed');
        sidebar.classList.add('open');
        if (overlay) overlay.classList.add('visible');
        if (window.matchMedia('(max-width: 900px)').matches) {
            document.body.classList.add('sidebar-mobile-open');
        }
        if (persist !== false) {
            saveSidebarOpenState(true);
        }
        updateNavigationAccessibility(true);
    }

    function toggleSidebar() {
        if (isSidebarOpen()) {
            closeSidebar(true);
        } else {
            openSidebar(true);
        }
    }

    function applyInitialSidebarState() {
        if (!sidebar) return;
        if (readSidebarOpenState()) {
            openSidebar(false);
        } else {
            closeSidebar(false);
        }
    }

    if (toggle) {
        toggle.addEventListener('click', toggleSidebar);
    }

    if (mobileMenuTrigger) {
        mobileMenuTrigger.addEventListener('click', toggleSidebar);
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            closeSidebar(true);
        });
    }

    if (closeButton) {
        closeButton.addEventListener('click', function () {
            closeSidebar(true);
            if (toggle) toggle.focus();
        });
    }

    // Auto-close sidebar on module navigation (desktop AND mobile)
    if (sidebar) {
        sidebar.addEventListener('click', function (event) {
            var navLink = event.target.closest('a');
            if (navLink) {
                saveSidebarOpenState(false);
                closeSidebar(true);
            }
        });
    }

    applyInitialSidebarState();

    /* ======================================================================
       Global Theme Helpers (Preserved)
       ====================================================================== */
    window.togglePcmsTheme = function () {
        var now = Date.now();
        if (window._lastThemeToggle && (now - window._lastThemeToggle) < 250) {
            return;
        }
        window._lastThemeToggle = now;

        var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        var next = cur === 'dark' ? 'light' : 'dark';
        window.applyPcmsTheme(next);
    };

    window.applyPcmsTheme = function (theme) {
        var isDark = theme === 'dark';
        document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        try {
            localStorage.setItem('pcms_theme', isDark ? 'dark' : 'light');
        } catch (e) {}

        var toggleBtn = document.getElementById('pcmsThemeToggle');
        var themeIcon = document.getElementById('pcmsThemeIcon');
        var themeLabel = document.getElementById('pcmsThemeLabel');

        if (toggleBtn) {
            toggleBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            toggleBtn.setAttribute('title', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        }
        if (themeIcon) {
            themeIcon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        }
        var themeMeta = document.getElementById('pcmsThemeColorMeta');
        if (themeMeta) {
            themeMeta.setAttribute('content', isDark ? '#0f1520' : '#3a0a2e');
        }
        if (themeLabel) {
            themeLabel.textContent = isDark ? 'Light Mode' : 'Dark Mode';
        }
    };

    (function initTheme() {
        var saved = null;
        try {
            saved = localStorage.getItem('pcms_theme');
        } catch (e) {}
        var initial = saved === 'dark' ? 'dark' : (document.documentElement.getAttribute('data-theme') || 'light');
        window.applyPcmsTheme(initial);

        var toggleBtn = document.getElementById('pcmsThemeToggle');
        if (toggleBtn && !toggleBtn.dataset.themeBound) {
            toggleBtn.dataset.themeBound = 'true';
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                window.togglePcmsTheme();
            });
        }
    })();

    /* ======================================================================
       Floating Toast Notification System (window.PCMSToast)
       ====================================================================== */
    function getToastContainer() {
        var container = document.getElementById('pcmsToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'pcmsToastContainer';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-atomic', 'false');
            document.body.appendChild(container);
        }
        return container;
    }

    function showToast(message, type) {
        var text = String(message || '').trim();
        if (!text) return;
        var kind = (type === 'error' || type === 'info') ? type : 'success';
        var iconClass = kind === 'error'
            ? 'fas fa-circle-exclamation'
            : (kind === 'info' ? 'fas fa-circle-info' : 'fas fa-circle-check');

        var toast = document.createElement('div');
        toast.className = 'pcms-toast pcms-toast--' + kind;
        toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        toast.innerHTML = '<i class="' + iconClass + '" aria-hidden="true"></i><span class="pcms-toast-text"></span>';
        toast.querySelector('.pcms-toast-text').textContent = text;

        var dismissed = false;
        function dismiss() {
            if (dismissed) return;
            dismissed = true;
            toast.classList.add('is-leaving');
            window.setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 220);
        }

        toast.addEventListener('click', dismiss);
        getToastContainer().appendChild(toast);

        window.requestAnimationFrame(function () {
            toast.classList.add('is-visible');
        });
        window.setTimeout(dismiss, 3500);
    }

    window.PCMSToast = {
        show: showToast
    };

    // Show toast automatically on visible page-level success banners
    (function announceSuccessBanner() {
        var banner = document.querySelector('.main-content .success-message');
        if (!banner || banner.hidden) return;
        var msg = (banner.textContent || '').replace(/\s+/g, ' ').trim();
        if (msg) {
            showToast(msg, 'success');
        }
    })();

    /* ======================================================================
       Quick-Jump Command Palette (Ctrl + K / Cmd + K)
       ====================================================================== */
    var cmdPalette = null;
    var cmdInput = null;
    var cmdList = null;
    var cmdItems = [];
    var cmdFiltered = [];
    var cmdActiveIndex = 0;

    function collectCommandItems() {
        var items = [];
        var navLinks = document.querySelectorAll('#primaryNavigation a');
        var currentSection = 'Navigation';

        var listItems = document.querySelectorAll('#primaryNavigation li');
        listItems.forEach(function (li) {
            if (li.classList.contains('sidebar-nav-section')) {
                currentSection = (li.textContent || '').trim() || 'Navigation';
                return;
            }
            var link = li.querySelector('a');
            if (!link) return;
            var labelEl = link.querySelector('span');
            var iconEl = link.querySelector('i');
            var label = labelEl ? labelEl.textContent.trim() : link.textContent.trim();
            if (!label) return;
            items.push({
                type: 'nav',
                section: currentSection,
                label: label,
                href: link.getAttribute('href') || '#',
                icon: iconEl ? iconEl.className : 'fas fa-arrow-right',
                searchText: (label + ' ' + currentSection).toLowerCase()
            });
        });

        if (items.length === 0 && navLinks.length > 0) {
            navLinks.forEach(function (link) {
                var label = link.textContent.trim();
                var iconEl = link.querySelector('i');
                items.push({
                    type: 'nav',
                    section: 'Navigation',
                    label: label,
                    href: link.getAttribute('href') || '#',
                    icon: iconEl ? iconEl.className : 'fas fa-arrow-right',
                    searchText: label.toLowerCase()
                });
            });
        }

        items.push({
            type: 'action',
            section: 'Quick Actions',
            label: 'Toggle Dark / Light Mode',
            icon: 'fas fa-circle-half-stroke',
            searchText: 'toggle dark light mode theme appearance',
            run: function () {
                window.togglePcmsTheme();
                var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                showToast(isDark ? 'Switched to Dark Mode' : 'Switched to Light Mode', 'info');
            }
        });

        items.push({
            type: 'action',
            section: 'Quick Actions',
            label: 'Toggle Sidebar Menu',
            icon: 'fas fa-bars',
            searchText: 'toggle sidebar menu navigation drawer',
            run: function () {
                toggleSidebar();
            }
        });

        return items;
    }

    function ensureCommandPalette() {
        if (cmdPalette) return;
        cmdPalette = document.createElement('div');
        cmdPalette.id = 'pcmsCommandPalette';
        cmdPalette.className = 'pcms-cmd-overlay';
        cmdPalette.setAttribute('role', 'dialog');
        cmdPalette.setAttribute('aria-modal', 'true');
        cmdPalette.setAttribute('aria-label', 'Quick Jump Command Palette');
        cmdPalette.hidden = true;

        cmdPalette.innerHTML =
            '<div class="pcms-cmd-dialog">' +
                '<div class="pcms-cmd-input-wrap">' +
                    '<i class="fas fa-magnifying-glass" aria-hidden="true"></i>' +
                    '<input type="search" id="pcmsCmdInput" class="pcms-cmd-input" placeholder="Jump to a module or action..." autocomplete="off" aria-label="Search modules and actions">' +
                    '<kbd class="pcms-cmd-esc">Esc</kbd>' +
                '</div>' +
                '<div class="pcms-cmd-list" id="pcmsCmdList" role="listbox"></div>' +
                '<div class="pcms-cmd-footer">' +
                    '<span><kbd>&uarr;</kbd><kbd>&darr;</kbd> Navigate</span>' +
                    '<span><kbd>Enter</kbd> Select</span>' +
                    '<span><kbd>Esc</kbd> Close</span>' +
                '</div>' +
            '</div>';

        document.body.appendChild(cmdPalette);
        cmdInput = cmdPalette.querySelector('#pcmsCmdInput');
        cmdList = cmdPalette.querySelector('#pcmsCmdList');

        cmdPalette.addEventListener('click', function (event) {
            if (event.target === cmdPalette) {
                closeCommandPalette();
            }
        });

        cmdInput.addEventListener('input', function () {
            renderCommandList(cmdInput.value);
        });

        cmdInput.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (cmdFiltered.length > 0) {
                    cmdActiveIndex = (cmdActiveIndex + 1) % cmdFiltered.length;
                    highlightCommandItem();
                }
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (cmdFiltered.length > 0) {
                    cmdActiveIndex = (cmdActiveIndex - 1 + cmdFiltered.length) % cmdFiltered.length;
                    highlightCommandItem();
                }
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (cmdFiltered[cmdActiveIndex]) {
                    executeCommandItem(cmdFiltered[cmdActiveIndex]);
                }
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closeCommandPalette();
            }
        });
    }

    function highlightCommandItem() {
        if (!cmdList) return;
        var buttons = cmdList.querySelectorAll('.pcms-cmd-item');
        buttons.forEach(function (btn, idx) {
            var active = idx === cmdActiveIndex;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            if (active && typeof btn.scrollIntoView === 'function') {
                btn.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    function executeCommandItem(item) {
        closeCommandPalette();
        if (item.type === 'nav' && item.href) {
            saveSidebarOpenState(false);
            closeSidebar(true);
            window.location.href = item.href;
        } else if (typeof item.run === 'function') {
            item.run();
        }
    }

    function renderCommandList(query) {
        if (!cmdList) return;
        var term = String(query || '').trim().toLowerCase();
        cmdFiltered = cmdItems.filter(function (item) {
            return term === '' || item.searchText.indexOf(term) !== -1;
        });
        cmdActiveIndex = 0;
        cmdList.replaceChildren();

        if (cmdFiltered.length === 0) {
            var empty = document.createElement('div');
            empty.className = 'pcms-cmd-empty';
            empty.textContent = 'No matching modules or actions.';
            cmdList.appendChild(empty);
            return;
        }

        cmdFiltered.forEach(function (item, index) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pcms-cmd-item' + (index === 0 ? ' is-active' : '');
            btn.setAttribute('role', 'option');
            btn.setAttribute('aria-selected', index === 0 ? 'true' : 'false');

            var left = document.createElement('span');
            left.className = 'pcms-cmd-item-main';
            var icon = document.createElement('i');
            icon.className = item.icon;
            icon.setAttribute('aria-hidden', 'true');
            var label = document.createElement('span');
            label.textContent = item.label;
            left.appendChild(icon);
            left.appendChild(label);

            var badge = document.createElement('span');
            badge.className = 'pcms-cmd-item-section';
            badge.textContent = item.section;

            btn.appendChild(left);
            btn.appendChild(badge);

            btn.addEventListener('mouseenter', function () {
                cmdActiveIndex = index;
                highlightCommandItem();
            });
            btn.addEventListener('click', function () {
                executeCommandItem(item);
            });

            cmdList.appendChild(btn);
        });
    }

    function openCommandPalette() {
        ensureCommandPalette();
        cmdItems = collectCommandItems();
        cmdPalette.hidden = false;
        cmdInput.value = '';
        renderCommandList('');
        window.setTimeout(function () {
            cmdInput.focus();
        }, 10);
    }

    function closeCommandPalette() {
        if (!cmdPalette || cmdPalette.hidden) return;
        cmdPalette.hidden = true;
    }

    var cmdTrigger = document.getElementById('pcmsCmdTrigger');
    if (cmdTrigger) {
        cmdTrigger.addEventListener('click', function () {
            openCommandPalette();
        });
    }

    /* ======================================================================
       Global Keyboard Shortcuts (Ctrl+K, Escape, / to Focus Search)
       ====================================================================== */
    function isEditableTarget(el) {
        if (!el) return false;
        var tag = el.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
    }

    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (cmdPalette && !cmdPalette.hidden) {
                closeCommandPalette();
            } else {
                openCommandPalette();
            }
            return;
        }

        if (event.key === 'Escape') {
            if (cmdPalette && !cmdPalette.hidden) {
                closeCommandPalette();
                return;
            }
            if (isSidebarOpen()) {
                closeSidebar(true);
                if (toggle) toggle.focus();
            }
            return;
        }

        if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey) {
            if (isEditableTarget(document.activeElement)) return;
            if (cmdPalette && !cmdPalette.hidden) return;
            var searchField =
                document.getElementById('searchInput') ||
                document.getElementById('aiInsightSearch') ||
                document.getElementById('userSearchInput') ||
                document.getElementById('dispositionSearch');
            if (searchField) {
                event.preventDefault();
                searchField.focus();
                if (typeof searchField.select === 'function') {
                    searchField.select();
                }
            }
        }
    });

    /* ======================================================================
       Click-to-Copy Business ID Pills (.pcms-id-pill)
       ====================================================================== */
    document.querySelectorAll('.pcms-id-pill').forEach(function (pill) {
        if (!pill.getAttribute('title')) {
            pill.setAttribute('title', 'Click to copy ID');
        }
    });

    function copyTextFallback(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
        } catch (e) {}
        document.body.removeChild(ta);
    }

    document.addEventListener('click', function (event) {
        var pill = event.target.closest('.pcms-id-pill');
        if (!pill) return;

        event.stopPropagation();
        var rawText = pill.dataset.pcmsIdValue || (pill.textContent || '').trim();
        if (!rawText) return;

        if (!pill.dataset.pcmsIdValue) {
            pill.dataset.pcmsIdValue = rawText;
        }

        var done = function () {
            pill.classList.add('is-copied');
            pill.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i> Copied';
            showToast('Copied ' + rawText, 'success');

            if (pill._copyTimer) {
                window.clearTimeout(pill._copyTimer);
            }
            pill._copyTimer = window.setTimeout(function () {
                pill.classList.remove('is-copied');
                pill.textContent = rawText;
            }, 1400);
        };

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(rawText).then(done).catch(function () {
                copyTextFallback(rawText);
                done();
            });
        } else {
            copyTextFallback(rawText);
            done();
        }
    });

    /* ======================================================================
       Click-Anywhere Row Preview (.asset-table tbody tr)
       ====================================================================== */
    var primaryViewSelector = [
        '[data-inventory-action="view"]',
        '[data-asset-action="view"]',
        '[data-procurement-action="view"]',
        '[data-maintenance-action="view"]',
        '[data-audit-action="view"]',
        '[data-report-action="view"]',
        '[data-ai-analysis]',
        '[data-user-action="edit"]',
        'a[href*="review.php"]'
    ].join(', ');

    document.querySelectorAll('.asset-table tbody tr').forEach(function (row) {
        if (row.querySelector(primaryViewSelector)) {
            row.classList.add('pcms-row-clickable');
        }
    });

    document.addEventListener('click', function (event) {
        var row = event.target.closest('.asset-table tbody tr');
        if (!row) return;

        if (event.target.closest('a, button, input, select, textarea, form, label, .pcms-id-pill, .pcms-action-bar, .actions-cell')) {
            return;
        }

        var selection = window.getSelection ? window.getSelection().toString().trim() : '';
        if (selection !== '') return;

        var trigger = row.querySelector(primaryViewSelector);
        if (trigger) {
            trigger.click();
        }
    });

    /* ======================================================================
       Removable Active Filter Chips
       ====================================================================== */
    function initFilterChips() {
        var cards = document.querySelectorAll('.pcms-filter-card');
        cards.forEach(function (card) {
            var isForm = card.tagName === 'FORM';
            var strip = document.createElement('div');
            strip.className = 'pcms-active-filters';
            strip.setAttribute('aria-label', 'Active filters');
            strip.hidden = true;
            card.insertAdjacentElement('afterend', strip);

            function renderChips() {
                strip.replaceChildren();
                var fields = card.querySelectorAll('input[type="text"], input[type="search"], input[type="date"], select');
                var activeFields = [];

                fields.forEach(function (field) {
                    var val = (field.value || '').trim();
                    if (!val) return;
                    if (field.tagName === 'SELECT' && field.id === 'aiInsightSort' && val === 'score') {
                        return;
                    }
                    var wrapper = field.closest('.pcms-filter-field');
                    var labelEl = wrapper ? wrapper.querySelector('label') : null;
                    var labelText = labelEl ? labelEl.textContent.trim() : (field.name || 'Filter');
                    var displayVal = val;
                    if (field.tagName === 'SELECT' && field.selectedIndex >= 0) {
                        displayVal = field.options[field.selectedIndex].textContent.trim();
                    }
                    activeFields.push({
                        field: field,
                        label: labelText,
                        display: displayVal
                    });
                });

                if (activeFields.length === 0) {
                    strip.hidden = true;
                    return;
                }

                strip.hidden = false;
                activeFields.forEach(function (item) {
                    var chip = document.createElement('span');
                    chip.className = 'pcms-filter-chip';

                    var text = document.createElement('span');
                    text.textContent = item.label + ': ' + item.display;

                    var removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'pcms-filter-chip-remove';
                    removeBtn.setAttribute('aria-label', 'Remove ' + item.label + ' filter');
                    removeBtn.innerHTML = '&times;';

                    removeBtn.addEventListener('click', function () {
                        item.field.value = '';
                        if (isForm) {
                            card.submit();
                        } else {
                            item.field.dispatchEvent(new Event('input', { bubbles: true }));
                            item.field.dispatchEvent(new Event('change', { bubbles: true }));
                            renderChips();
                        }
                    });

                    chip.appendChild(text);
                    chip.appendChild(removeBtn);
                    strip.appendChild(chip);
                });

                var clearAll = document.createElement('button');
                clearAll.type = 'button';
                clearAll.className = 'pcms-filter-clear-all';
                clearAll.textContent = 'Clear all';
                clearAll.addEventListener('click', function () {
                    var resetEl = card.querySelector('.pcms-filter-reset');
                    if (resetEl && resetEl.tagName === 'A' && resetEl.getAttribute('href')) {
                        window.location.href = resetEl.getAttribute('href');
                        return;
                    }
                    if (resetEl && resetEl.tagName === 'BUTTON') {
                        resetEl.click();
                        renderChips();
                        return;
                    }
                    fields.forEach(function (field) {
                        field.value = field.id === 'aiInsightSort' ? 'score' : '';
                        field.dispatchEvent(new Event('input', { bubbles: true }));
                        field.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    if (isForm) {
                        card.submit();
                    } else {
                        renderChips();
                    }
                });
                strip.appendChild(clearAll);
            }

            if (!isForm) {
                card.addEventListener('input', renderChips);
                card.addEventListener('change', renderChips);
                var resetBtn = card.querySelector('.pcms-filter-reset');
                if (resetBtn) {
                    resetBtn.addEventListener('click', function () {
                        window.setTimeout(renderChips, 0);
                    });
                }
            }

            renderChips();
        });
    }

    initFilterChips();

    /* ======================================================================
       Mobile Card Table Column Labels (attr(data-col-label))
       ====================================================================== */
    function initMobileTableLabels() {
        document.querySelectorAll('.pcms-mobile-card-table').forEach(function (table) {
            var headers = Array.prototype.map.call(
                table.querySelectorAll('thead th'),
                function (th) {
                    return (th.textContent || '').replace(/\s+/g, ' ').trim();
                }
            );
            if (!headers.length) return;

            table.querySelectorAll('tbody > tr').forEach(function (row) {
                var cells = row.children;
                for (var i = 0; i < cells.length; i++) {
                    var cell = cells[i];
                    if (cell.tagName !== 'TD' || cell.hasAttribute('colspan')) continue;
                    if (!cell.getAttribute('data-col-label') && headers[i]) {
                        cell.setAttribute('data-col-label', headers[i]);
                    }
                }
            });
        });
    }

    /* ======================================================================
       Horizontal Scroll Cue for Touch Table Containers
       ====================================================================== */
    function initTableScrollHints() {
        var containers = document.querySelectorAll('.pcms-table-scroll');
        if (!containers.length) return;

        function updateContainer(el) {
            var scrollable = el.scrollWidth > el.clientWidth + 4;
            var atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4;
            el.classList.toggle('is-scrollable-x', scrollable);
            el.classList.toggle('is-scrolled-end', !scrollable || atEnd);
        }

        function updateAll() {
            containers.forEach(updateContainer);
        }

        containers.forEach(function (el) {
            el.addEventListener('scroll', function () {
                updateContainer(el);
            }, { passive: true });
        });

        var resizeTimer = null;
        window.addEventListener('resize', function () {
            if (resizeTimer) window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(updateAll, 120);
        });

        updateAll();
    }

    /* ======================================================================
       Collapsible Mobile Filter Bar (<= 768px; Always Expanded on Desktop)
       ====================================================================== */
    function initMobileCollapsibleFilters() {
        document.querySelectorAll('.pcms-filter-card').forEach(function (card, index) {
            var allFields = Array.prototype.slice.call(card.querySelectorAll('.pcms-filter-field'));
            if (allFields.length < 2) return;

            var primaryField = card.querySelector('.pcms-filter-field--search') || allFields[0];
            var secondaryFields = allFields.filter(function (field) {
                return field !== primaryField;
            });
            if (!secondaryFields.length) return;

            card.classList.add('pcms-filter-card--collapsible');
            secondaryFields.forEach(function (field) {
                field.classList.add('pcms-filter-secondary');
            });

            var toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'pcms-mobile-filter-toggle';
            toggleBtn.setAttribute('aria-expanded', 'false');
            toggleBtn.setAttribute('aria-label', 'Toggle additional filters');
            toggleBtn.innerHTML =
                '<i class="fas fa-sliders" aria-hidden="true"></i>' +
                '<span>Filters</span>' +
                '<span class="pcms-mobile-filter-badge" hidden>0</span>' +
                '<i class="fas fa-chevron-down pcms-mobile-filter-chevron" aria-hidden="true"></i>';

            var badge = toggleBtn.querySelector('.pcms-mobile-filter-badge');
            primaryField.insertAdjacentElement('afterend', toggleBtn);

            function countActiveSecondary() {
                var count = 0;
                secondaryFields.forEach(function (wrapper) {
                    var controls = wrapper.querySelectorAll('input[type="text"], input[type="search"], input[type="date"], select');
                    controls.forEach(function (ctrl) {
                        var val = (ctrl.value || '').trim();
                        if (!val) return;
                        if (ctrl.tagName === 'SELECT' && ctrl.id === 'aiInsightSort' && val === 'score') {
                            return;
                        }
                        count++;
                    });
                });
                return count;
            }

            function updateBadge() {
                var count = countActiveSecondary();
                if (badge) {
                    badge.textContent = String(count);
                    badge.hidden = count === 0;
                }
                toggleBtn.classList.toggle('has-active-filters', count > 0);
            }

            toggleBtn.addEventListener('click', function () {
                var expanded = card.classList.toggle('is-filters-expanded');
                toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            });

            card.addEventListener('input', updateBadge);
            card.addEventListener('change', updateBadge);

            var resetEl = card.querySelector('.pcms-filter-reset');
            if (resetEl && resetEl.tagName === 'BUTTON') {
                resetEl.addEventListener('click', function () {
                    window.setTimeout(updateBadge, 0);
                });
            }

            updateBadge();
        });
    }

    initMobileTableLabels();
    initTableScrollHints();
    initMobileCollapsibleFilters();
})();
