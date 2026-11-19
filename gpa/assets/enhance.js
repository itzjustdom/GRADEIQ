/* =====================================================================
   GradeIQ 1.0 — enhance.js (optional extras)
   =====================================================================
   Every task works WITHOUT this file: all forms are plain HTML forms,
   and menus are <details> elements that open on their own. This script
   only adds niceties on top. It never submits a form.

   Contents
     1. Settings shared by the sections below
     2. Pop-up menus: Escape closes, click outside closes, one at a time
     3. "Hide Sidebar" button (remembered on this device), with the hover peek
     4. Public nav: full-width bar at the top, capsule once scrolled
     5. Public nav: the liquid pill that flows between the links
     6. Login ⇄ Create an Account flip
     7. Glass light that follows the mouse
     8. Focus the error summary after a failed save
     9. Appearance: System / Light / Dark (Settings)
    10. Open a pop-up from a link (…/semesters.html#add-semester)
    11. Celebrations: the setting, and the rare "well done" moment
    12. Charts: Escape hides a tooltip

   Each section starts by looking for its elements and simply does
   nothing on pages that don't have them.
   ===================================================================== */
(function () {
  'use strict';

  /* ── 1. SHARED SETTINGS ─────────────────────────────────────────── */

  // true when the device asks for less motion (an accessibility setting)
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // true when there's a real mouse or trackpad (not a touch screen)
  var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;


  /* ── 2. POP-UP MENUS ───────────────────────────────────────────────
     Works on every <details class="pop"> (the "…" menus, Add Semester,
     delete confirmations, the phone Menu).                            */
  var POPS = 'details.pop';

  // Close every open pop-up except `except` and the pop-ups that contain it
  // (so opening "Delete…" inside a menu keeps the menu open).
  function closeAllPops(except) {
    document.querySelectorAll(POPS).forEach(function (d) {
      if (d.open && d !== except && !d.contains(except)) d.open = false;
    });
  }

  // When a pop-up opens: close the others, and in a delete confirmation
  // put focus on the safe choice ("Cancel"), never on "Delete".
  document.addEventListener('toggle', function (e) {
    var d = e.target;
    if (!(d instanceof HTMLDetailsElement) || !d.matches(POPS) || !d.open) return;
    closeAllPops(d);
    if (d.classList.contains('confirm')) {
      var cancel = d.querySelector('[data-close]');
      if (cancel) cancel.focus();
    }
  }, true);   // "true" = catch the event on its way down, because toggle doesn't bubble

  // Escape closes the innermost open pop-up and puts focus back on its button.
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var open = Array.prototype.filter.call(document.querySelectorAll(POPS), function (d) { return d.open; });
    if (!open.length) return;
    var innermost = open[open.length - 1];
    innermost.open = false;
    var button = innermost.querySelector('summary');
    if (button) button.focus();
  });

  // A click outside closes every pop-up. A "Cancel" link (data-close)
  // closes its own pop-up instead of reloading the page.
  document.addEventListener('click', function (e) {
    if (!e.target.closest(POPS)) closeAllPops(null);

    // On phones, Add Semester is a bottom sheet over a dimmed page. The
    // dimmed part is drawn by the <details> itself (08-menus.css), so a
    // tap on it lands on the <details> element: close that sheet.
    if (e.target.matches && e.target.matches(POPS) && e.target.open) {
      e.target.open = false;
      var opener = e.target.querySelector('summary');
      if (opener) opener.focus();
    }

    var cancel = e.target.closest('[data-close]');
    if (!cancel) return;
    var d = cancel.closest('details');
    if (!d) return;
    e.preventDefault();          // without this script, the link reloads the page, which also closes it
    d.open = false;
    var button = d.querySelector('summary');
    if (button) button.focus();
  });


  /* ── 3. "HIDE SIDEBAR" BUTTON ──────────────────────────────────────
     The button is in the HTML with the "hidden" attribute; this shows
     it and makes it work. The choice is saved in this browser only
     (localStorage), so it survives a page reload.                     */
  var shell = document.querySelector('.shell');
  var toggles = document.querySelectorAll('[data-sidebar-toggle]');

  if (shell && toggles.length) {
    var setSidebar = function (collapsed, remember) {
      shell.classList.toggle('sidebar-collapsed', collapsed);       // CSS slides the sidebar away (09-app-layout.css)
      toggles.forEach(function (b) {
        var label = collapsed ? 'Show Sidebar' : 'Hide Sidebar';
        b.setAttribute('aria-expanded', String(!collapsed));         // tells screen readers whether it's open
        b.setAttribute('aria-label', label);
        b.title = label;                                             // tooltip
      });
      if (remember) {
        try { localStorage.setItem('gradeiq-sidebar', collapsed ? 'hidden' : 'shown'); }
        catch (err) { /* private browsing can block storage; that's fine */ }
      }
    };

    var saved = null;
    try { saved = localStorage.getItem('gradeiq-sidebar'); } catch (err) { /* ignore */ }

    /* PEEK (GradeIQ addition, owner 15 Nov 2026; mouse or trackpad only).
       While the sidebar is hidden, resting the mouse on the toolbar button
       shows the sidebar floating over the page; moving into it keeps it
       open; leaving both slides it away. Clicking the button pins it.
       Touch screens and the keyboard keep the plain show/hide.
       The look is in 09-app-layout.css §1.                             */
    var sidebar = shell.querySelector('.sidebar');
    var peekOn = finePointer && sidebar;
    var openTimer = null;     // hover intent: wait before opening
    var leaveTimer = null;    // wait before closing, so a small slip doesn't close it
    var endTimer = null;      // removes the slide-out / pinning class when its animation ends
    var peekBlocked = false;  // true right after a click hid the sidebar, until the mouse leaves the button

    var collapsed = function () { return shell.classList.contains('sidebar-collapsed'); };
    var peeking = function () { return shell.classList.contains('is-peeking'); };

    var openPeek = function () {
      clearTimeout(endTimer);
      shell.classList.remove('is-peek-closing');
      shell.classList.add('is-peeking');
    };
    var closePeek = function () {
      clearTimeout(openTimer);
      clearTimeout(leaveTimer);
      if (!peeking()) return;
      shell.classList.remove('is-peeking');
      shell.classList.add('is-peek-closing');                          // slide-out animation
      endTimer = setTimeout(function () {
        // Back in its hidden column. Skip the 0.25 s "wait before hiding"
        // (meant for the normal hide slide), or a 24 px strip flashes.
        sidebar.style.transition = 'none';
        shell.classList.remove('is-peek-closing');
        void sidebar.offsetWidth;                                      // apply the change now…
        sidebar.style.transition = '';                                 // …then give the CSS its transitions back
      }, 200);
    };
    var closeSoon = function () {
      clearTimeout(leaveTimer);
      leaveTimer = setTimeout(closePeek, 300);
    };

    toggles.forEach(function (b) {
      b.hidden = false;
      b.addEventListener('click', function () {
        clearTimeout(openTimer);
        clearTimeout(leaveTimer);
        var hide = !collapsed();
        if (!hide && peeking()) {
          // Pin from a peek: stay floating while the page column slides
          // back, then settle into the column, so nothing jumps.
          clearTimeout(endTimer);
          shell.classList.remove('is-peeking', 'is-peek-closing');
          shell.classList.add('is-pinning');
          endTimer = setTimeout(function () { shell.classList.remove('is-pinning'); }, 250);
        }
        if (hide) peekBlocked = true;          // the mouse is still on the button: don't peek straight back
        setSidebar(hide, true);
      });

      if (!peekOn) return;
      b.addEventListener('mouseenter', function () {
        clearTimeout(leaveTimer);
        if (!collapsed() || peekBlocked || peeking()) return;
        openTimer = setTimeout(openPeek, 150);
      });
      b.addEventListener('mouseleave', function () {
        peekBlocked = false;
        clearTimeout(openTimer);
        if (peeking()) closeSoon();
      });
    });

    if (peekOn) {
      sidebar.addEventListener('mouseenter', function () { clearTimeout(leaveTimer); });
      sidebar.addEventListener('mouseleave', function () { if (peeking()) closeSoon(); });
      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !peeking()) return;
        // If the mouse is still on the button, don't reopen until it leaves.
        toggles.forEach(function (b) { if (b.matches(':hover')) peekBlocked = true; });
        closePeek();
      });
      // A page restored from the Back/Forward cache starts without a peek.
      window.addEventListener('pageshow', function () {
        shell.classList.remove('is-peeking', 'is-peek-closing', 'is-pinning');
      });
    }

    setSidebar(saved === 'hidden', false);   // restore the last choice without saving again
  }


  /* ── 4. PUBLIC NAV ─────────────────────────────────────────────────
     <header class="site-nav is-top"> starts as a full-width glass bar.
     After scrolling 8 px we remove "is-top" and the CSS eases it into
     the floating capsule (12-public.css). Scrolling back adds it again.
     Without JavaScript it simply stays a bar.                         */
  var siteNav = document.querySelector('.site-nav');

  if (siteNav) {
    var navUpdateQueued = false;
    var updateNav = function () {
      siteNav.classList.toggle('is-top', window.scrollY <= 8);
      navUpdateQueued = false;
    };
    updateNav();
    window.addEventListener('scroll', function () {
      if (navUpdateQueued) return;           // at most one update per frame, however fast you scroll
      navUpdateQueued = true;
      requestAnimationFrame(updateNav);
    }, { passive: true });
  }


  /* ── 5. THE LIQUID NAV PILL ────────────────────────────────────────
     In <nav class="site-links"> (Overview · Guide · About · Creator) a
     drop of glass rests behind the current page's link and flows to
     the link under the mouse or keyboard focus. Styled in
     12-public.css ("The liquid pill"), which also lists the elements
     this builds.

     The motion is spring physics, not a fixed-length animation. Four
     springs each pull one value toward its target every frame:
       left edge · right edge   the pill's body
       droplet                  a small drop that trails behind
     The edge in front is stiff (arrives fast), the edge behind is
     loose (arrives late), so the body stretches toward where it's
     going. While stretched it gets thinner, like liquid keeping its
     volume. The droplet is looser still: it lags behind, joined to the
     body by a neck (the gooey filter), and is pulled back in.

     Tuning knobs (all in LIQUID just below):
       stiff / loose / drop   how strongly each spring pulls (higher = faster)
       wobble                 0 = settles with no wobble at all,
                              0.2 = a slight jelly settle (default)
       thinning               how much the body thins when it stretches */
  var LIQUID = {
    stiff:    420,    // leading edge
    loose:    150,    // trailing edge
    drop:      45,    // the droplet (looser than the trailing edge, so it pokes out behind)
    wobble:    0.2,
    thinning:  0.5,
    goo:       5      // blur radius of the gooey filter (px): higher = gloopier
  };

  // One spring: `x` chases `target`, with speed `v`.
  // stiffness = how hard it pulls; damping is derived from `wobble`.
  function Spring(stiffness) { this.x = 0; this.v = 0; this.target = 0; this.k = stiffness; }
  Spring.prototype.step = function (dt) {
    var damping = 2 * Math.sqrt(this.k) * (1 - LIQUID.wobble);   // "critical" damping × (1 − wobble)
    var accel = this.k * (this.target - this.x) - damping * this.v;
    this.v += accel * dt;
    this.x += this.v * dt;
  };
  Spring.prototype.jump = function (to) { this.x = this.target = to; this.v = 0; };
  Spring.prototype.isResting = function () { return Math.abs(this.target - this.x) < 0.05 && Math.abs(this.v) < 0.05; };

  // The gooey filter, added once per page as a hidden <svg>.
  // Blur, then sharpen the edge again by multiplying the opacity (×20)
  // and cutting off the faint part (−9): shapes that touch melt together.
  function addGooFilter() {
    if (document.getElementById('gq-goo')) return;
    var svgNS = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('aria-hidden', 'true');
    svg.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden';
    svg.innerHTML =
      '<filter id="gq-goo">' +
        '<feGaussianBlur in="SourceGraphic" stdDeviation="' + LIQUID.goo + '"/>' +
        '<feColorMatrix values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 20 -9"/>' +
      '</filter>';
    document.body.appendChild(svg);
  }

  document.querySelectorAll('.site-links').forEach(function (group) {
    var links = group.querySelectorAll('a');
    if (!links.length) return;

    // Build the pieces (see the list in 12-public.css)
    addGooFilter();
    var liquid = document.createElement('span');
    liquid.className = 'nav-liquid';
    liquid.setAttribute('aria-hidden', 'true');   // decoration only
    liquid.innerHTML = '<span class="nav-goo"><span class="nav-blob"></span><span class="nav-drop"></span></span><span class="nav-sheen"></span>';
    group.prepend(liquid);
    group.classList.add('has-pill');              // CSS: drop the plain per-link hover
    var blob  = liquid.querySelector('.nav-blob');
    var drop  = liquid.querySelector('.nav-drop');
    var sheen = liquid.querySelector('.nav-sheen');

    var left  = new Spring(LIQUID.stiff);
    var right = new Spring(LIQUID.stiff);
    var dropX = new Spring(LIQUID.drop);           // the droplet's centre

    var home = group.querySelector('a[aria-current="page"]');   // where the pill rests
    var current = null;                                          // the link it's on now
    var frame = 0;                                               // the running animation, if any

    // Draw the current spring positions.
    function render() {
      var width = Math.max(right.x - left.x, 8);
      var restWidth = Math.max(right.target - left.target, 8);
      var stretch = Math.max(width / restWidth, 1);                       // 1 = normal, 1.5 = half as long again
      var thin = Math.max(1 / Math.pow(stretch, LIQUID.thinning), 0.7);  // thinner when stretched, never below 70 %
      var body = 'translateX(' + left.x + 'px) scaleY(' + thin + ')';

      blob.style.width  = sheen.style.width = width + 'px';
      blob.style.transform = sheen.style.transform = body;

      var size = group.clientHeight * 0.62;                               // droplet: 62 % of the link height
      drop.style.width = drop.style.height = size + 'px';
      drop.style.transform = 'translate(' + (dropX.x - size / 2) + 'px, -50%)';
    }

    // Advance the springs one frame and keep going until all rest.
    var lastTime = 0;
    function tick(now) {
      var dt = Math.min((now - lastTime) / 1000 || 0.016, 0.032);   // seconds since last frame (capped, e.g. after a tab switch)
      lastTime = now;
      for (var i = 0; i < 2; i++) { left.step(dt / 2); right.step(dt / 2); dropX.step(dt / 2); }   // two half-steps: smoother
      render();
      if (left.isResting() && right.isResting() && dropX.isResting()) { frame = 0; return; }
      frame = requestAnimationFrame(tick);
    }

    // Send the liquid to `link`. flow = false jumps there instantly.
    function moveTo(link, flow) {
      if (!link) {                                  // no link to rest on: fade out where it is
        liquid.classList.remove('is-on');
        current = null;
        return;
      }
      var l = link.offsetLeft;
      var r = l + link.offsetWidth;

      // Jump instead of flowing: first placement, resizes, Reduce
      // motion, or appearing from nothing (sliding in from the edge
      // would look like a glitch).
      if (!flow || !current || reduceMotion) {
        left.jump(l); right.jump(r); dropX.jump((l + r) / 2);
        render();
      } else {
        // The edge facing the direction of travel leads.
        var goingRight = l > current.offsetLeft;
        left.k  = goingRight ? LIQUID.loose : LIQUID.stiff;
        right.k = goingRight ? LIQUID.stiff : LIQUID.loose;
        left.target = l; right.target = r;
        // The droplet aims at the BACK end of the new link, so it chases
        // the trailing edge and hangs off behind it like a tail, then
        // tucks into that end (invisible) when everything settles.
        var tuck = group.clientHeight * 0.4;
        dropX.target = goingRight ? l + tuck : r - tuck;
        if (!frame) { lastTime = performance.now(); frame = requestAnimationFrame(tick); }
      }
      liquid.classList.add('is-on');
      current = link;
    }

    links.forEach(function (link) {
      link.addEventListener('pointerenter', function () { moveTo(link, true); });
      link.addEventListener('focus',        function () { moveTo(link, true); });
    });

    // Leaving the whole group (not one link) sends it home, so moving
    // across the small gaps between links never makes it flicker.
    // Exception: if a keyboard user has a link focused (visible focus
    // ring), the pill goes back to that link instead.
    group.addEventListener('pointerleave', function () {
      moveTo(group.querySelector('a:focus-visible') || home, true);
    });
    group.addEventListener('focusout', function (e) {
      if (group.contains(e.relatedTarget)) return;   // focus moved to another link: "focus" above handles it
      if (!group.matches(':hover')) moveTo(home, true);   // mouse isn't on the links either
    });

    // Re-measure without gliding when sizes change (window resize, and
    // once the Inter font has loaded and the words get their real width).
    var remeasure = function () { moveTo(current || home, false); };
    if (window.ResizeObserver) new ResizeObserver(remeasure).observe(group);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(remeasure);

    moveTo(home, false);
  });


  /* ── 6. LOGIN ⇄ CREATE AN ACCOUNT FLIP ─────────────────────────────
     HTML:  <div class="flip" data-flip>
              <div class="auth-grid">
                <section class="auth-card flip-face is-front">…</section>
                <section class="auth-card flip-face is-back">…</section>
     Links with data-flip-to="back" / "front" turn the card.

     Classes this adds (styled in 13-auth.css):
       .flip-on        turn the two cards into one card
       .is-flipped     the back is showing
       .anim-to-back / .anim-to-front   play the 3D turn once
       .flip-instant   first paint only: no animation into the start side

     It starts on the back for ?side=register (what register.php sends
     after an error), for a link to #<back id>, or when the server puts
     data-start="back" on the .flip element.                           */
  function setupFlip(scene) {
    var front = scene.querySelector('.flip-face.is-front');
    var back  = scene.querySelector('.flip-face.is-back');
    var grid  = scene.querySelector('.auth-grid');
    if (!front || !back || !grid) return;

    scene.classList.add('flip-on');

    // Show one side. animate = false only for the very first paint.
    function show(side, animate) {
      var toBack = side === 'back';
      var shown  = toBack ? back : front;
      var hidden = toBack ? front : back;

      scene.classList.toggle('is-flipped', toBack);

      // The hidden side can't be reached with Tab or by screen readers.
      hidden.inert = true;  hidden.setAttribute('aria-hidden', 'true');
      shown.inert = false;  shown.removeAttribute('aria-hidden');

      if (!animate) return;
      scene.classList.remove('flip-instant');   // make sure motion is on (see the bug note below)

      if (!reduceMotion) {
        // Restart the turn: remove the class, force the browser to notice, add it again.
        grid.classList.remove('anim-to-back', 'anim-to-front');
        void grid.offsetWidth;
        grid.classList.add(toBack ? 'anim-to-back' : 'anim-to-front');
      }

      // Keyboard and screen-reader users land on the heading of the side that appeared.
      var heading = shown.querySelector('h2');
      if (heading) { heading.tabIndex = -1; heading.focus({ preventScroll: true }); }
    }

    // When the turn ends, remove the animation class (the resting transform takes over).
    grid.addEventListener('animationend', function (e) {
      if (e.target === grid) grid.classList.remove('anim-to-back', 'anim-to-front');
    });

    // Which side to start on
    var params = new URLSearchParams(window.location.search);
    var startOnBack = scene.getAttribute('data-start') === 'back' ||
                      params.get('side') === 'register' ||
                      (back.id && window.location.hash === '#' + back.id);

    // First paint without animation, then switch motion on.
    // Bug note: requestAnimationFrame doesn't run in background tabs, so a
    // timer backs it up; otherwise the card could stay stuck without motion.
    scene.classList.add('flip-instant');
    show(startOnBack ? 'back' : 'front', false);
    var motionOn = function () { scene.classList.remove('flip-instant'); };
    requestAnimationFrame(function () { requestAnimationFrame(motionOn); });
    setTimeout(motionOn, 120);

    // Clicking "Create an Account" / "Log In"
    scene.addEventListener('click', function (e) {
      var link = e.target.closest('[data-flip-to]');
      if (!link || !scene.contains(link)) return;
      e.preventDefault();                       // without this script the link just scrolls to the other card
      show(link.getAttribute('data-flip-to'), true);
    });
  }
  document.querySelectorAll('[data-flip]').forEach(setupFlip);


  /* ── 7. GLASS LIGHT THAT FOLLOWS THE MOUSE ─────────────────────────
     On every .liquid.is-interactive element (the login card, the nav),
     write the mouse position into --mx / --my. 03-glass.css draws a
     soft light at that spot. Mouse only, and off with Reduce motion.  */
  if (finePointer && !reduceMotion) {
    document.querySelectorAll('.liquid.is-interactive').forEach(function (el) {
      var frame = 0, x = 0, y = 0;
      el.addEventListener('pointermove', function (e) {
        var box = el.getBoundingClientRect();
        x = e.clientX - box.left;               // position inside the element
        y = e.clientY - box.top;
        if (frame) return;                      // at most one update per frame
        frame = requestAnimationFrame(function () {
          el.style.setProperty('--mx', x + 'px');
          el.style.setProperty('--my', y + 'px');
          frame = 0;
        });
      });
      el.addEventListener('pointerleave', function () {
        el.style.removeProperty('--mx');        // the light returns to its resting place
        el.style.removeProperty('--my');
      });
    });
  }


  /* ── 8. FOCUS THE ERROR SUMMARY ────────────────────────────────────
     After a failed save the page reloads with an error message at the
     top (<div class="msg msg-error" tabindex="-1">). Moving focus to it
     makes screen readers announce it first (GOV.UK pattern). It runs
     after the page has loaded, so a #anchor jump can't steal focus.   */
  function focusErrorSummary() {
    var summary = Array.prototype.find.call(
      document.querySelectorAll('.msg-error[tabindex="-1"]'),
      function (el) { return el.offsetParent !== null; }   // only one that is actually visible
    );
    if (summary) summary.focus();
  }
  if (document.readyState === 'complete') setTimeout(focusErrorSummary, 0);
  else window.addEventListener('load', function () { setTimeout(focusErrorSummary, 0); });


  /* ── 9. APPEARANCE: SYSTEM / LIGHT / DARK ──────────────────────────
     The theme lives in one attribute: <html data-theme="light|dark">.
     A small script in every page's <head> sets it before the page is
     drawn (no flash); this section keeps it up to date:
       • "System" (the default) follows the device, live: switch your
         computer to dark and the page follows without a reload.
       • In Settings → Appearance, choosing an option applies it at once
         and remembers it on this device (localStorage "gradeiq-theme").
     CSS side: 01-tokens.css, section 3.                              */
  var THEME_KEY = 'gradeiq-theme';
  var systemDark = window.matchMedia('(prefers-color-scheme: dark)');

  function savedTheme() {                       // "system", "light" or "dark"
    var t = null;
    try { t = localStorage.getItem(THEME_KEY); } catch (err) { /* storage blocked */ }
    return t === 'light' || t === 'dark' ? t : 'system';
  }

  function applyTheme(choice, animate) {
    var dark = choice === 'dark' || (choice === 'system' && systemDark.matches);
    var set = function () { document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light'); };

    // A soft cross-fade between the old and new look, where the browser
    // supports it (View Transitions). Otherwise, or with Reduce motion,
    // it switches instantly.
    if (animate && !reduceMotion && document.startViewTransition) document.startViewTransition(set);
    else set();
  }

  // The device changed between light and dark: follow it if on "System"
  systemDark.addEventListener('change', function () {
    if (savedTheme() === 'system') applyTheme('system', true);
  });

  // The choice was changed in ANOTHER open GradeIQ tab: follow it here too
  window.addEventListener('storage', function (e) {
    if (e.key !== THEME_KEY) return;
    applyTheme(savedTheme(), true);
    document.querySelectorAll('input[name="theme"]').forEach(function (r) { r.checked = r.value === savedTheme(); });
  });

  // The Appearance control in Settings
  document.querySelectorAll('[data-theme-setting]').forEach(function (section) {
    section.hidden = false;                     // it works now that the script runs
    var radios = section.querySelectorAll('input[name="theme"]');
    radios.forEach(function (radio) {
      radio.checked = radio.value === savedTheme();   // show the current choice
      radio.addEventListener('change', function () {
        if (!radio.checked) return;
        try {
          if (radio.value === 'system') localStorage.removeItem(THEME_KEY);
          else localStorage.setItem(THEME_KEY, radio.value);
        } catch (err) { /* storage blocked: it still applies for this page */ }
        applyTheme(radio.value, true);
      });
    });
  });


  /* ── 10. OPEN A POP-UP FROM A LINK ─────────────────────────────────
     The sidebar's "+ Add Semester" links to semesters.html#add-semester.
     If the #name in the address is a pop-up (<details class="pop">) or
     something inside one, open it and put the cursor in its first
     field. Works on page load and when the #name changes.
     Without JavaScript the link still lands next to the Add Semester
     button, one tap away.                                            */
  function openFromHash() {
    var id = decodeURIComponent(window.location.hash.slice(1));
    if (!id) return;
    var target = document.getElementById(id);
    if (!target) return;
    var pop = target.matches(POPS) ? target : target.closest(POPS);
    if (!pop) return;
    pop.open = true;
    var field = pop.querySelector('select, input:not([type="hidden"]):not([type="radio"])');
    if (field) setTimeout(function () { field.focus({ preventScroll: true }); }, 60);   // after the pop-up has drawn
  }
  openFromHash();
  window.addEventListener('hashchange', openFromHash);


  /* ── 11. CELEBRATIONS ──────────────────────────────────────────────
     A .celebrate card is printed by the server only after a rare
     moment (semester finished, goal met, best semester so far). This
     adds the small animation: the badge pops and a few lime sparks
     drift out, once (10a-overview.css §5).
     It's skipped when:
       • Settings → Celebrations is Off (saved on this device,
         localStorage "gradeiq-celebrate" = "off"), or
       • the device asks for less motion.
     The card itself always shows; only the motion is optional.      */
  var CELEBRATE_KEY = 'gradeiq-celebrate';
  var SPARKS = 12;                              // how many sparks

  function celebrationsOn() {
    try { return localStorage.getItem(CELEBRATE_KEY) !== 'off'; }
    catch (err) { return true; }                // storage blocked: the default (On)
  }

  // The On / Off control in Settings
  document.querySelectorAll('[data-celebrate-setting]').forEach(function (section) {
    section.hidden = false;                     // it works now that the script runs
    section.querySelectorAll('input[name="celebrate"]').forEach(function (radio) {
      radio.checked = radio.value === (celebrationsOn() ? 'on' : 'off');
      radio.addEventListener('change', function () {
        if (!radio.checked) return;
        try {
          if (radio.value === 'on') localStorage.removeItem(CELEBRATE_KEY);
          else localStorage.setItem(CELEBRATE_KEY, 'off');
        } catch (err) { /* storage blocked: nothing to remember */ }
      });
    });
  });

  // Play it on every celebration card on the page
  if (celebrationsOn() && !reduceMotion) {
    document.querySelectorAll('.celebrate').forEach(function (card) {
      var badge = card.querySelector('.celebrate-badge');
      if (!badge) return;
      for (var i = 0; i < SPARKS; i++) {
        var spark = document.createElement('span');
        spark.className = 'spark';
        spark.setAttribute('aria-hidden', 'true');
        spark.style.setProperty('--i', i);                                  // start one after another
        spark.style.setProperty('--a', (i * 360 / SPARKS) + 'deg');          // evenly round the badge
        spark.style.setProperty('--d', (36 + (i % 3) * 12) + 'px');          // three distances, so it isn't a perfect ring
        badge.appendChild(spark);
      }
      card.classList.add('is-playing');         // CSS runs it (on a hidden design state, it runs when the state shows)
    });
  }


  /* ── 12. CHARTS: ESCAPE HIDES A TOOLTIP ────────────────────────────
     Chart tooltips show on hover and focus (pure CSS, 10c-charts.css
     §5). WCAG 1.4.13 asks that they can be dismissed without moving
     the pointer: Escape hides them until the pointer leaves the chart
     or focus moves to another mark.                                  */
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var focused = document.activeElement && document.activeElement.closest ? document.activeElement.closest('.chart') : null;
    if (focused) focused.classList.add('tips-off');
    document.querySelectorAll('.chart:hover').forEach(function (c) { c.classList.add('tips-off'); });
  });
  document.querySelectorAll('.chart').forEach(function (chart) {
    var showAgain = function () { chart.classList.remove('tips-off'); };
    chart.addEventListener('pointerleave', showAgain);
    chart.addEventListener('focusin', showAgain);
  });
})();
