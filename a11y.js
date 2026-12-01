/* Accessibility menu. Choices are kept in this browser only and apply on every page. Nothing is sent anywhere. */
(() => {
  "use strict";
  const KEY = "sm-a11y", root = document.documentElement;
  const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch { return {}; } };
  const st = read();
  const LANGS = { he: "עברית", en: "English", ru: "Русский", ar: "العربية", fr: "Français" };
  const T = {
    he: { title: "התאמות נגישות", close: "סגירה", lang: "שפת התפריט", size: "גודל טקסט", minus: "הקטנת הטקסט", plus: "הגדלת הטקסט", contrast: "ניגודיות", c0: "רגילה", c1: "גבוהה", c2: "הפוכה", c3: "גווני אפור", font: "גופן קריא", space: "ריווח טקסט", links: "הדגשת קישורים", heads: "הדגשת כותרות", calm: "עצירת תנועה", cursor: "סמן גדול", guide: "סרגל קריאה", focus: "הדגשת מיקום במקלדת", reset: "איפוס ההתאמות", decl: "הצהרת נגישות" },
    en: { title: "Accessibility options", close: "Close", lang: "Menu language", size: "Text size", minus: "Smaller text", plus: "Larger text", contrast: "Contrast", c0: "Normal", c1: "High", c2: "Inverted", c3: "Grayscale", font: "Readable font", space: "Text spacing", links: "Highlight links", heads: "Highlight headings", calm: "Stop motion", cursor: "Large cursor", guide: "Reading guide", focus: "Stronger keyboard focus", reset: "Reset options", decl: "Accessibility statement (Hebrew)" },
    ru: { title: "Настройки доступности", close: "Закрыть", lang: "Язык меню", size: "Размер текста", minus: "Уменьшить текст", plus: "Увеличить текст", contrast: "Контраст", c0: "Обычный", c1: "Высокий", c2: "Инверсия", c3: "Серый", font: "Читаемый шрифт", space: "Интервалы текста", links: "Выделить ссылки", heads: "Выделить заголовки", calm: "Остановить движение", cursor: "Большой курсор", guide: "Линейка для чтения", focus: "Выделить фокус клавиатуры", reset: "Сбросить настройки", decl: "Заявление о доступности (иврит)" },
    ar: { title: "خيارات إمكانية الوصول", close: "إغلاق", lang: "لغة القائمة", size: "حجم النص", minus: "تصغير النص", plus: "تكبير النص", contrast: "التباين", c0: "عادي", c1: "مرتفع", c2: "معكوس", c3: "رمادي", font: "خط سهل القراءة", space: "تباعد النص", links: "إبراز الروابط", heads: "إبراز العناوين", calm: "إيقاف الحركة", cursor: "مؤشر كبير", guide: "مسطرة قراءة", focus: "إبراز موضع لوحة المفاتيح", reset: "إعادة الضبط", decl: "بيان إمكانية الوصول (بالعبرية)" },
    fr: { title: "Options d’accessibilité", close: "Fermer", lang: "Langue du menu", size: "Taille du texte", minus: "Réduire le texte", plus: "Agrandir le texte", contrast: "Contraste", c0: "Normal", c1: "Élevé", c2: "Inversé", c3: "Gris", font: "Police lisible", space: "Espacement du texte", links: "Signaler les liens", heads: "Signaler les titres", calm: "Arrêter les animations", cursor: "Grand curseur", guide: "Règle de lecture", focus: "Focus clavier renforcé", reset: "Réinitialiser", decl: "Déclaration d’accessibilité (hébreu)" },
  };
  const FLAGS = ["font", "space", "links", "heads", "calm", "cursor", "guide", "focus"];
  const SIZES = [100, 115, 130, 150];
  if (!T[st.lang]) st.lang = "he";
  const size = () => Math.max(0, Math.min(3, st.size | 0));
  const apply = () => {
    for (const f of FLAGS) root.classList.toggle("a11y-" + f, !!st[f]);
    for (let i = 1; i < 4; i++) { root.classList.toggle("a11y-size" + i, size() === i); root.classList.toggle("a11y-c" + i, (st.contrast | 0) === i); }
    if (st.calm) document.querySelectorAll("video").forEach((v) => v.pause());
  };
  apply();
  document.addEventListener("play", (e) => { if (st.calm && e.target.tagName === "VIDEO" && !e.target.closest(".sv")) e.target.pause(); }, true);

  const ICON = '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="4.4" r="1.7"/><path d="M4.5 8.6c2.4.8 4.9 1.2 7.5 1.2s5.1-.4 7.5-1.2M12 9.8v4.4M12 14.2l-3 6.3M12 14.2l3 6.3"/></svg>';
  const btn = document.createElement("button");
  btn.type = "button"; btn.className = "a11y-btn"; btn.innerHTML = ICON;
  btn.setAttribute("aria-haspopup", "dialog"); btn.setAttribute("aria-expanded", "false"); btn.setAttribute("aria-controls", "a11y-panel");
  const panel = document.createElement("div");
  panel.className = "a11y-panel"; panel.id = "a11y-panel"; panel.hidden = true;
  panel.setAttribute("role", "dialog"); panel.setAttribute("aria-labelledby", "a11y-title");
  const tint = document.createElement("div"); tint.className = "a11y-tint";
  const ruler = document.createElement("div"); ruler.className = "a11y-ruler";
  tint.setAttribute("aria-hidden", "true"); ruler.setAttribute("aria-hidden", "true");

  const draw = () => {
    const t = T[st.lang];
    btn.setAttribute("aria-label", t.title); btn.lang = st.lang;
    panel.lang = st.lang; panel.dir = /he|ar/.test(st.lang) ? "rtl" : "ltr";
    panel.innerHTML = `<div class="a11y-top"><p class="a11y-title" id="a11y-title">${t.title}</p><button type="button" class="a11y-x" data-x aria-label="${t.close}"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>
<label class="a11y-row"><span>${t.lang}</span><select data-k="lang">${Object.keys(LANGS).map((l) => `<option value="${l}" lang="${l}"${l === st.lang ? " selected" : ""}>${LANGS[l]}</option>`).join("")}</select></label>
<div class="a11y-row" role="group" aria-label="${t.size}"><span>${t.size}</span><span class="a11y-step"><button type="button" data-k="minus" aria-label="${t.minus}"${size() ? "" : ' aria-disabled="true"'}>−</button><output aria-live="polite">${SIZES[size()]}%</output><button type="button" data-k="plus" aria-label="${t.plus}"${size() < 3 ? "" : ' aria-disabled="true"'}>+</button></span></div>
<div class="a11y-group" role="group" aria-label="${t.contrast}"><span>${t.contrast}</span><div class="a11y-seg">${[0, 1, 2, 3].map((i) => `<button type="button" data-k="c${i}" aria-pressed="${(st.contrast | 0) === i}">${t["c" + i]}</button>`).join("")}</div></div>
<div class="a11y-grid">${FLAGS.map((f) => `<button type="button" data-k="${f}" aria-pressed="${!!st[f]}">${t[f]}</button>`).join("")}</div>
<div class="a11y-end"><button type="button" data-k="reset">${t.reset}</button><a href="accessibility.html">${t.decl}</a></div>`;
  };
  const update = (key) => {
    try { localStorage.setItem(KEY, JSON.stringify(st)); } catch {}
    apply();
    const y = panel.scrollTop;
    draw();
    panel.querySelector(`[data-k="${key}"]`)?.focus({ preventScroll: true });
    panel.scrollTop = y;
  };
  const open = (on) => {
    panel.hidden = !on; btn.setAttribute("aria-expanded", String(on));
    if (on) panel.querySelector("[data-x]").focus(); else btn.focus();
  };
  btn.addEventListener("click", () => open(panel.hidden));
  panel.addEventListener("click", (e) => {
    e.stopPropagation();
    const b = e.target.closest("button"); if (!b) return;
    if (b.hasAttribute("data-x")) return open(false);
    const k = b.dataset.k;
    if (k === "minus") st.size = Math.max(0, size() - 1);
    else if (k === "plus") st.size = Math.min(3, size() + 1);
    else if (/^c[0-3]$/.test(k)) st.contrast = +k[1];
    else if (k === "reset") { for (const p of Object.keys(st)) if (p !== "lang") delete st[p]; }
    else st[k] = !st[k];
    update(k);
  });
  panel.addEventListener("change", (e) => { if (e.target.dataset.k === "lang") { st.lang = e.target.value; update("lang"); } });
  panel.addEventListener("keydown", (e) => {
    if (e.key === "Escape") { e.stopPropagation(); open(false); }
    if (e.key === "Tab") {
      const f = [...panel.querySelectorAll("button,select,a")], i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); } else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
    }
  });
  document.addEventListener("click", (e) => { if (!panel.hidden && !btn.contains(e.target)) { panel.hidden = true; btn.setAttribute("aria-expanded", "false"); } });
  addEventListener("pointermove", (e) => { if (st.guide) ruler.style.top = e.clientY + "px"; }, { passive: true });
  draw();
  document.body.append(tint, ruler, btn, panel);
})();
