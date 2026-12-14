(() => {
  "use strict";

  const cfg = window.qoraAcConfig || {};
  const A11Y_KEY = "qora_ac_a11y_v2";
  const COOKIE_KEY = "qora_ac_consent_v1";
  const byId = (id) => document.getElementById(id);

  const defaultA11yState = () => ({
    oversized: false,
    fontScale: 100,
    highContrast: false,
    grayscale: false,
    highlightLinks: false,
    textSpacing: false,
    lineHeight: 1.0,
    textAlign: "auto",
    dyslexia: false,
    hideImages: false,
    stopAnimations: false,
    bigCursor: false,
    tooltips: false,
    readingGuide: false,
    profile: "",
  });

  let a11yState = defaultA11yState();

  const loadA11y = () => {
    try {
      const raw = localStorage.getItem(A11Y_KEY);
      if (raw) Object.assign(a11yState, JSON.parse(raw));
    } catch {}
  };

  const saveA11y = () => {
    try {
      localStorage.setItem(A11Y_KEY, JSON.stringify(a11yState));
    } catch {}
  };

  const applyFontScale = (scalePct) => {
    const scale = scalePct / 100;
    const root = byId("qora-ac-root");
    const adminBar = byId("wpadminbar");
    const selector = "p,a,li,span,td,th,dt,dd,label,input,button,textarea,blockquote,h1,h2,h3,h4,h5,h6";
    document.querySelectorAll(selector).forEach((el) => {
      if ((root && root.contains(el)) || (adminBar && adminBar.contains(el))) return;
      if (scalePct === 100) {
        if (el.dataset.qoraOrigFs) el.style.removeProperty("font-size");
        return;
      }
      if (!el.dataset.qoraOrigFs) {
        const computed = parseFloat(window.getComputedStyle(el).fontSize);
        if (!computed || Number.isNaN(computed)) return;
        el.dataset.qoraOrigFs = String(computed);
      }
      el.style.setProperty("font-size", `${(parseFloat(el.dataset.qoraOrigFs) * scale).toFixed(2)}px`, "important");
    });
  };

  const applyA11y = () => {
    const html = document.documentElement;
    applyFontScale(a11yState.fontScale);

    const toggles = {
      "qora-a11y-contrast": a11yState.highContrast,
      "qora-a11y-grayscale": a11yState.grayscale,
      "qora-a11y-links": a11yState.highlightLinks,
      "qora-a11y-spacing": a11yState.textSpacing,
      "qora-a11y-dyslexia": a11yState.dyslexia,
      "qora-a11y-hide-img": a11yState.hideImages,
      "qora-a11y-motion": a11yState.stopAnimations,
      "qora-a11y-cursor": a11yState.bigCursor,
    };
    Object.entries(toggles).forEach(([cls, on]) => html.classList.toggle(cls, !!on));

    html.classList.remove("qora-a11y-lh-16", "qora-a11y-lh-19", "qora-a11y-lh-22");
    if (a11yState.lineHeight === 1.6) html.classList.add("qora-a11y-lh-16");
    if (a11yState.lineHeight === 1.9) html.classList.add("qora-a11y-lh-19");
    if (a11yState.lineHeight === 2.2) html.classList.add("qora-a11y-lh-22");

    html.classList.remove("qora-a11y-align-left", "qora-a11y-align-center", "qora-a11y-align-right");
    if (a11yState.textAlign !== "auto") html.classList.add(`qora-a11y-align-${a11yState.textAlign}`);

    const panel = byId("qora-a11y-panel");
    if (panel) panel.classList.toggle("qora-oversized", !!a11yState.oversized);
    const oversizedCb = byId("qora-a11y-oversized");
    if (oversizedCb) oversizedCb.checked = !!a11yState.oversized;

    const fontEl = byId("qora-font-val");
    if (fontEl) fontEl.textContent = `${a11yState.fontScale}%`;
    const lhEl = byId("qora-lh-val");
    if (lhEl) lhEl.textContent = `${a11yState.lineHeight === 1.0 ? "1.0" : a11yState.lineHeight}x`;
    const alignEl = byId("qora-align-val");
    if (alignEl) alignEl.textContent = a11yState.textAlign;

    const guide = byId("qora-reading-guide");
    if (guide) guide.hidden = !a11yState.readingGuide;
    const tipBox = byId("qora-tooltip-box");
    if (tipBox && !a11yState.tooltips) tipBox.hidden = true;

    document.querySelectorAll("[data-qora-a11y]").forEach((btn) => {
      const key = btn.getAttribute("data-qora-a11y");
      const active =
        key === "fontScale"
          ? a11yState.fontScale > 100
          : key === "lineHeight"
          ? a11yState.lineHeight > 1.0
          : key === "textAlign"
          ? a11yState.textAlign !== "auto"
          : !!a11yState[key];
      btn.classList.toggle("is-active", active);
      btn.setAttribute("aria-pressed", active ? "true" : "false");
    });

    document.querySelectorAll("[data-qora-profile]").forEach((btn) => {
      btn.classList.toggle("is-active", btn.getAttribute("data-qora-profile") === a11yState.profile);
    });
  };

  const initWcagFixes = () => {
    if (cfg.a11yFocusOutline) document.documentElement.classList.add("qora-focus-ring");
    if (cfg.a11yUnlockZoom) {
      const vp = document.querySelector('meta[name="viewport"]');
      if (vp) {
        const content = (vp.getAttribute("content") || "")
          .replace(/user-scalable\s*=\s*(no|0)/gi, "user-scalable=yes")
          .replace(/maximum-scale\s*=\s*1(\.0+)?/gi, "");
        vp.setAttribute("content", content);
      }
    }
    if (cfg.a11ySkipLink && !document.querySelector(".qora-skip-link")) {
      const target = document.querySelector("main, [role='main'], #main, #content, .site-main");
      if (target) {
        if (!target.id) target.id = "qora-main-content";
        const skip = document.createElement("a");
        skip.href = `#${target.id}`;
        skip.className = "qora-skip-link";
        skip.textContent = "Skip to content";
        document.body.insertBefore(skip, document.body.firstChild);
      }
    }
  };

  const initA11y = () => {
    if (!cfg.a11yEnabled) return;
    initWcagFixes();
    loadA11y();
    applyA11y();

    const trigger = byId("qora-a11y-trigger");
    const panel = byId("qora-a11y-panel");
    const closeBtn = byId("qora-a11y-close");
    const resetBtn = byId("qora-a11y-reset");
    const hideBtn = byId("qora-a11y-hide");
    const oversizedCb = byId("qora-a11y-oversized");
    const ttsBtn = byId("qora-a11y-tts");

    try {
      const hiddenUntil = parseInt(localStorage.getItem("qora_ac_hidden_until") || "0", 10);
      if (hiddenUntil > Date.now() && trigger) trigger.hidden = true;
    } catch {}

    const togglePanel = (open) => {
      if (!panel || !trigger) return;
      const next = typeof open === "boolean" ? open : panel.hidden;
      panel.hidden = !next;
      trigger.setAttribute("aria-expanded", next ? "true" : "false");
    };

    if (trigger) trigger.addEventListener("click", () => togglePanel());
    if (closeBtn) closeBtn.addEventListener("click", () => togglePanel(false));
    if (hideBtn) {
      hideBtn.addEventListener("click", () => {
        try { localStorage.setItem("qora_ac_hidden_until", String(Date.now() + 86400000)); } catch {}
        togglePanel(false);
        if (trigger) trigger.hidden = true;
      });
    }
    if (oversizedCb) {
      oversizedCb.addEventListener("change", () => {
        a11yState.oversized = !!oversizedCb.checked;
        saveA11y();
        applyA11y();
      });
    }
    if (resetBtn) {
      resetBtn.addEventListener("click", () => {
        const keepOversized = a11yState.oversized;
        a11yState = defaultA11yState();
        a11yState.oversized = keepOversized;
        if (window.speechSynthesis) window.speechSynthesis.cancel();
        saveA11y();
        applyA11y();
      });
    }

    document.querySelectorAll("[data-qora-a11y]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const key = btn.getAttribute("data-qora-a11y");
        a11yState.profile = "";
        if (key === "fontScale") {
          a11yState.fontScale = a11yState.fontScale >= 140 ? 100 : a11yState.fontScale + 10;
        } else if (key === "lineHeight") {
          const steps = [1.0, 1.6, 1.9, 2.2];
          a11yState.lineHeight = steps[(steps.indexOf(a11yState.lineHeight) + 1) % steps.length];
        } else if (key === "textAlign") {
          const aligns = ["auto", "left", "center", "right"];
          a11yState.textAlign = aligns[(aligns.indexOf(a11yState.textAlign) + 1) % aligns.length];
        } else {
          a11yState[key] = !a11yState[key];
        }
        saveA11y();
        applyA11y();
      });
    });

    const profiles = {
      vision: { fontScale: 120, highContrast: true, bigCursor: true },
      dyslexia: { dyslexia: true, textSpacing: true, lineHeight: 1.6, stopAnimations: true },
      adhd: { readingGuide: true, stopAnimations: true, highlightLinks: true },
      seizure: { stopAnimations: true, grayscale: true },
    };

    document.querySelectorAll("[data-qora-profile]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const prof = btn.getAttribute("data-qora-profile");
        const keepOversized = a11yState.oversized;
        const off = a11yState.profile === prof;
        a11yState = defaultA11yState();
        a11yState.oversized = keepOversized;
        if (!off && profiles[prof]) {
          a11yState.profile = prof;
          Object.assign(a11yState, profiles[prof]);
        }
        saveA11y();
        applyA11y();
      });
    });

    if (ttsBtn && window.speechSynthesis) {
      ttsBtn.addEventListener("click", () => {
        if (window.speechSynthesis.speaking) {
          window.speechSynthesis.cancel();
          ttsBtn.classList.remove("is-active");
          return;
        }
        const selected = window.getSelection ? window.getSelection().toString().trim() : "";
        const mainEl = document.querySelector("main, [role='main'], article, #content") || document.body;
        const text = selected || (mainEl ? mainEl.innerText.slice(0, 1500) : "");
        if (!text) return;
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = document.documentElement.lang || "en-US";
        utter.onend = () => ttsBtn.classList.remove("is-active");
        ttsBtn.classList.add("is-active");
        window.speechSynthesis.speak(utter);
      });
    }

    document.querySelectorAll("[data-qora-open-a11y]").forEach((btn) => {
      btn.addEventListener("click", () => togglePanel(true));
    });

    document.addEventListener("mousemove", (e) => {
      if (a11yState.readingGuide) {
        const guide = byId("qora-reading-guide");
        if (guide && !guide.hidden) guide.style.top = `${Math.max(0, e.clientY - 14)}px`;
      }
      if (a11yState.tooltips) {
        const tipBox = byId("qora-tooltip-box");
        if (!tipBox) return;
        const root = byId("qora-ac-root");
        const el = e.target?.closest ? e.target.closest("[title], [aria-label], img[alt]") : null;
        const msg = el && !(root && root.contains(el))
          ? el.getAttribute("aria-label") || el.getAttribute("title") || el.getAttribute("alt")
          : "";
        if (!msg) {
          tipBox.hidden = true;
          return;
        }
        tipBox.textContent = msg;
        tipBox.hidden = false;
        tipBox.style.left = `${Math.min(window.innerWidth - 290, e.clientX + 12)}px`;
        tipBox.style.top = `${Math.min(window.innerHeight - 60, e.clientY + 14)}px`;
      }
    });
  };

  // ==================== Cookie Consent Module ====================
  const getStoredConsent = () => {
    try {
      const raw = localStorage.getItem(COOKIE_KEY);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      return parsed.version === cfg.cookieVersion ? parsed : null;
    } catch {
      return null;
    }
  };

  const applyGcmV2 = (categories) => {
    if (!cfg.cookieGcmV2) return;
    const hasAnalytics = categories.includes("analytics");
    const hasMarketing = categories.includes("marketing");
    if (typeof window.gtag === "function") {
      window.gtag("consent", "update", {
        analytics_storage: hasAnalytics ? "granted" : "denied",
        ad_storage: hasMarketing ? "granted" : "denied",
        ad_user_data: hasMarketing ? "granted" : "denied",
        ad_personalization: hasMarketing ? "granted" : "denied",
      });
    }
    if (typeof window.wp_set_consent === "function") {
      window.wp_set_consent("statistics", hasAnalytics ? "allow" : "deny");
      window.wp_set_consent("marketing", hasMarketing ? "allow" : "deny");
    }
  };

  const unblockScripts = (categories) => {
    document.querySelectorAll('script[type="text/plain"][data-qora-category]').forEach((el) => {
      if (!categories.includes(el.getAttribute("data-qora-category"))) return;
      const s = document.createElement("script");
      if (el.src) s.src = el.src;
      else s.textContent = el.textContent;
      s.async = el.async;
      el.parentNode.replaceChild(s, el);
    });
  };

  const blockEmbeds = () => {
    if (!cfg.cookieBlockEmbeds) return;
    document.querySelectorAll("iframe[src]").forEach((iframe) => {
      const src = iframe.getAttribute("src") || "";
      if (!/(youtube\.com|youtube-nocookie\.com|youtu\.be|vimeo\.com)/i.test(src) || iframe.dataset.qoraBlocked) return;
      iframe.dataset.qoraBlocked = "1";
      iframe.dataset.qoraSrc = src;
      iframe.removeAttribute("src");
      iframe.hidden = true;

      const box = document.createElement("div");
      box.className = "qora-embed-placeholder";
      box.innerHTML =
        "<strong style='color:#d4af37;'>External Video Blocked</strong>" +
        "<p>This video is hosted externally and requires Marketing cookies to load.</p>" +
        "<button type='button' class='qora-btn-primary'>Accept &amp; Load Video</button>";
      box.querySelector("button").addEventListener("click", () => {
        const cur = getStoredConsent();
        const cats = cur?.categories ? [...cur.categories] : ["necessary"];
        if (!cats.includes("marketing")) cats.push("marketing");
        saveConsent(cats);
      });
      iframe.parentNode.insertBefore(box, iframe.nextSibling);
    });
  };

  const unblockEmbeds = (categories) => {
    if (!categories.includes("marketing")) return;
    document.querySelectorAll("iframe[data-qora-src]").forEach((iframe) => {
      iframe.setAttribute("src", iframe.dataset.qoraSrc);
      iframe.hidden = false;
      delete iframe.dataset.qoraSrc;
      const next = iframe.nextSibling;
      if (next?.classList?.contains("qora-embed-placeholder")) next.remove();
    });
  };

  const saveConsent = (categories) => {
    const existing = getStoredConsent();
    const consentId = existing?.consent_id || `qora_${Math.random().toString(36).slice(2, 11)}${Date.now().toString(36)}`;
    try {
      localStorage.setItem(COOKIE_KEY, JSON.stringify({
        consent_id: consentId,
        categories,
        version: cfg.cookieVersion || "1.0",
        timestamp: new Date().toISOString(),
      }));
    } catch {}

    applyGcmV2(categories);
    unblockScripts(categories);
    unblockEmbeds(categories);

    if (cfg.cookieLogEnabled && cfg.restUrl) {
      fetch(cfg.restUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ consent_id: consentId, categories, page_url: window.location.href }),
      }).catch(() => {});
    }

    const banner = byId("qora-cookie-banner");
    const modal = byId("qora-cookie-modal");
    const revisit = byId("qora-cookie-revisit");
    if (banner) banner.hidden = true;
    if (modal) modal.hidden = true;
    if (revisit) revisit.hidden = false;
  };

  const initCookies = () => {
    if (!cfg.cookieEnabled) return;
    const banner = byId("qora-cookie-banner");
    const modal = byId("qora-cookie-modal");
    const revisit = byId("qora-cookie-revisit");

    const stored = getStoredConsent();
    if (stored) {
      const cats = stored.categories || ["necessary"];
      applyGcmV2(cats);
      unblockScripts(cats);
      unblockEmbeds(cats);
      if (revisit) revisit.hidden = false;
    } else {
      blockEmbeds();
      if (banner) banner.hidden = false;
    }

    const openModal = () => {
      const cats = getStoredConsent()?.categories || ["necessary"];
      const aBox = byId("qora-cat-analytics");
      const mBox = byId("qora-cat-marketing");
      if (aBox) aBox.checked = cats.includes("analytics");
      if (mBox) mBox.checked = cats.includes("marketing");
      if (modal) modal.hidden = false;
    };

    byId("qora-cookie-accept")?.addEventListener("click", () => saveConsent(["necessary", "analytics", "marketing"]));
    byId("qora-cookie-reject")?.addEventListener("click", () => saveConsent(["necessary"]));
    byId("qora-cookie-modal-reject")?.addEventListener("click", () => saveConsent(["necessary"]));
    byId("qora-cookie-customize")?.addEventListener("click", openModal);
    revisit?.addEventListener("click", openModal);
    byId("qora-cookie-modal-close")?.addEventListener("click", () => { if (modal) modal.hidden = true; });
    byId("qora-cookie-save")?.addEventListener("click", () => {
      const cats = ["necessary"];
      if (byId("qora-cat-analytics")?.checked) cats.push("analytics");
      if (byId("qora-cat-marketing")?.checked) cats.push("marketing");
      saveConsent(cats);
    });

    document.querySelectorAll("[data-qora-open-cookie-modal]").forEach((btn) => btn.addEventListener("click", openModal));
  };

  document.addEventListener("keydown", (e) => {
    if (e.key !== "Escape") return;
    const modal = byId("qora-cookie-modal");
    const panel = byId("qora-a11y-panel");
    if (modal && !modal.hidden) modal.hidden = true;
    if (panel && !panel.hidden) {
      panel.hidden = true;
      byId("qora-a11y-trigger")?.setAttribute("aria-expanded", "false");
    }
  });

  const boot = () => {
    initA11y();
    initCookies();
  };

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();
