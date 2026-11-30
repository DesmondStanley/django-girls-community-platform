(function () {
    'use strict';
    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

    /* Mobile navigation */
    var navBtn = $('[data-nav-toggle]');
    var navLinks = $('#navLinks');
    if (navBtn && navLinks) {
        navBtn.addEventListener('click', function () {
            var open = navLinks.classList.toggle('open');
            navBtn.setAttribute('aria-expanded', open);
        });
    }

    /* User menu */
    var menu = $('[data-menu]');
    if (menu) {
        var btn = $('[data-menu-btn]', menu);
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = menu.classList.toggle('open');
            btn.setAttribute('aria-expanded', open);
        });
        document.addEventListener('click', function (e) {
            if (!menu.contains(e.target)) { menu.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { menu.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
        });
    }

    /* Toasts: dismiss on click, fade out after a few seconds */
    function closeToast(t) { t.classList.add('leaving'); setTimeout(function () { t.remove(); }, 260); }
    $$('.toast').forEach(function (t) {
        var b = $('[data-toast-close]', t);
        if (b) b.addEventListener('click', function () { closeToast(t); });
        setTimeout(function () { if (document.body.contains(t)) closeToast(t); }, 5500);
    });
    function showToast(type, text) {
        var box = $('.toasts');
        if (!box) { box = document.createElement('div'); box.className = 'toasts'; document.body.appendChild(box); }
        var t = document.createElement('div');
        t.className = 'toast toast-' + type;
        t.setAttribute('role', 'status');
        t.innerHTML = '<span></span>';
        t.firstChild.textContent = text;
        box.appendChild(t);
        setTimeout(function () { closeToast(t); }, 3500);
    }

    /* Animate progress bars once the page has loaded */
    requestAnimationFrame(function () {
        setTimeout(function () {
            $$('.progress > span[data-w]').forEach(function (s) { s.style.width = s.getAttribute('data-w') + '%'; });
        }, 80);
    });

    /* Show / hide password */
    $$('[data-pw-toggle]').forEach(function (b) {
        b.addEventListener('click', function () {
            var input = b.parentNode.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    /* Password strength meter */
    var pw = $('[data-strength]');
    if (pw) {
        var bar = $('.strength span');
        pw.addEventListener('input', function () {
            var v = pw.value, score = 0;
            if (v.length >= 8) score++;
            if (/[A-Za-z]/.test(v) && /[0-9]/.test(v)) score++;
            if (v.length >= 12) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;
            bar.style.width = (score * 25) + '%';
            bar.style.background = score < 2 ? '#b42323' : score < 3 ? '#f5a524' : '#1c9e6b';
        });
    }

    /* Live search: hides cards that do not match what is typed */
    var live = $('[data-live-search]');
    if (live) {
        var items = $$('[data-search]');
        var none = $('[data-no-results]');
        live.addEventListener('input', function () {
            var term = live.value.trim().toLowerCase(), shown = 0;
            items.forEach(function (el) {
                var hit = el.getAttribute('data-search').indexOf(term) !== -1;
                el.classList.toggle('hidden', !hit);
                if (hit) shown++;
            });
            if (none) none.classList.toggle('hidden', shown !== 0);
        });
    }

    /* Auto-submit filter selects */
    $$('[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () { s.form.submit(); });
    });

    /* Confirm before destructive actions */
    $$('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    /* Profile picture preview */
    var file = $('[data-avatar-input]');
    if (file) {
        file.addEventListener('change', function () {
            var f = file.files[0];
            if (!f) return;
            var holder = $('[data-avatar-preview]');
            var url = URL.createObjectURL(f);
            holder.innerHTML = '<img class="avatar lg" alt="Preview of your new picture" src="' + url + '">';
        });
    }

    /* Mark a learning resource as done without reloading the page */
    $$('form[data-progress-form]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var button = $('button', f);
            button.disabled = true;
            fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    var card = f.closest('.res-card');
                    card.classList.toggle('done', d.done);
                    button.classList.toggle('on', d.done);
                    button.innerHTML = d.done ? button.getAttribute('data-on') : button.getAttribute('data-off');
                    var bar = $('[data-total-bar]'), txt = $('[data-total-text]');
                    if (bar) bar.style.width = d.percent + '%';
                    if (txt) txt.textContent = d.completed + ' of ' + d.total + ' completed (' + d.percent + '%)';
                    showToast('success', d.done ? 'Nice work. Marked as completed.' : 'Removed from completed.');
                })
                .catch(function () { f.submit(); })
                .finally(function () { button.disabled = false; });
        });
    });

    /* Landing page: gentle reveal for sections as they scroll in */
    var rev = $$('.reveal');
    if (rev.length && 'IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
        }, { threshold: 0.12 });
        rev.forEach(function (r) { io.observe(r); });
    } else {
        rev.forEach(function (r) { r.classList.add('in'); });
    }
})();
