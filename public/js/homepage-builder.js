(() => {
  const schemas = {
    programs:{label:'Program cards', fields:[['title','Title'],['badge','Badge'],['description','Description'],['icon','Icon']]},
    cards:{label:'Cards', fields:[['title','Title'],['badge','Badge'],['description','Description'],['icon','Icon']]},
    tabs:{label:'Tabs', fields:[['title','Title'],['badge','Badge'],['description','Description']]},
    values:{label:'Values', fields:[['title','Value'],['description','Description']]},
    legacy:{label:'Timeline', key:'timeline', fields:[['year','Year'],['title','Title'],['text','Text']]},
    timeline:{label:'Timeline', fields:[['year','Time / Year'],['title','Title'],['text','Text']]},
    stats:{label:'Stats', fields:[['value','Value'],['label','Label']]},
    steps:{label:'Steps', fields:[['title','Title'],['description','Description']]},
    routes:{label:'Routes', fields:[['title','Route'],['area','Area'],['time','Time'],['description','Description']]},
    download_list:{label:'Downloads', fields:[['title','Title'],['description','Description'],['url','URL']]},
    fee_table:{label:'Fees', fields:[['title','Title'],['amount','Amount'],['note','Note']]},
    gallery_mosaic:{label:'Gallery items', fields:[['title','Title'],['badge','Badge'],['image','Image URL'],['url','URL']]},
    notice_strip:{label:'Notices', fields:[['label','Label'],['text','Text']]},
    comparison:{label:'Comparison rows', fields:[['title','Feature'],['basic','Option A'],['premium','Option B']]},
    bullet_list:{label:'Bullet list', fields:[['text','Text']]}
  };
  const readJson = (el, fallback={}) => { try { return JSON.parse(el?.value || '{}') || fallback; } catch { return fallback; } };
  const pretty = value => JSON.stringify(value || {}, null, 4);
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  function currentLayout(form){ return form.querySelector('[name="type"]')?.value || form.dataset.layout || 'text'; }
  function syncJson(form){
    const layout=currentLayout(form), schema=schemas[layout], extraEl=form.querySelector('[name="extra_json"]');
    if(!extraEl || !schema) return;
    const extra=readJson(extraEl, {}), key=schema.key || 'items';
    extra[key]=[...form.querySelectorAll('.js-friendly-item')].map(row => Object.fromEntries(schema.fields.map(([name]) => [name, row.querySelector(`[data-field="${name}"]`)?.value || '']))).filter(item => Object.values(item).some(Boolean));
    extraEl.value=pretty(extra);
    updatePreview(form);
  }
  function itemMarkup(schema, item={}){
    return `<div class="hb-item js-friendly-item">${schema.fields.map(([name,label])=>`<label><span>${esc(label)}</span><input class="form-control" data-field="${esc(name)}" value="${esc(item[name])}"></label>`).join('')}<button type="button" class="hb-item-remove" title="Remove">×</button></div>`;
  }
  function renderItems(form){
    const layout=currentLayout(form), schema=schemas[layout], wrap=form.querySelector('.js-friendly-wrap'), extraEl=form.querySelector('[name="extra_json"]');
    if(!wrap) return;
    if(!schema){ wrap.innerHTML='<p class="hb-muted">This layout uses the main title/content fields. No repeatable items needed.</p>'; return; }
    const extra=readJson(extraEl, {}), items=extra[schema.key || 'items'] || [];
    wrap.innerHTML=`<div class="hb-friendly-head"><strong>${esc(schema.label)}</strong><button type="button" class="btn btn-outline btn-sm js-add-item">Add item</button></div><div class="js-friendly-items">${items.map(item=>itemMarkup(schema,item)).join('')}</div>`;
  }
  function syncSettings(form){
    const settingsEl=form.querySelector('[name="settings_json"]'); if(!settingsEl) return;
    const settings=readJson(settingsEl, {});
    form.querySelectorAll('[data-setting]').forEach(input => { if(input.value) settings[input.dataset.setting]=input.value; });
    settingsEl.value=pretty(settings);
  }
  function hydrateSettings(form){
    const settings=readJson(form.querySelector('[name="settings_json"]'), {});
    form.querySelectorAll('[data-setting]').forEach(input => { if(settings[input.dataset.setting] != null) input.value=settings[input.dataset.setting]; });
  }
  function updatePreview(form){
    const card=form.closest('.hb-body, .hb-add') || form;
    const title=card.querySelector('.js-preview-title'), subtitle=card.querySelector('.js-preview-subtitle'), count=card.querySelector('.js-preview-count');
    if(title) title.textContent=form.querySelector('[name="title"]')?.value || 'Section Title';
    if(subtitle) subtitle.textContent=form.querySelector('[name="subtitle"]')?.value || 'Short supporting text';
    if(count){ const schema=schemas[currentLayout(form)]; count.textContent=schema ? `${form.querySelectorAll('.js-friendly-item').length} items` : 'content section'; }
  }
  function init(form){
    renderItems(form); hydrateSettings(form); updatePreview(form);
    form.addEventListener('input', e => { if(e.target.matches('[data-field]')) syncJson(form); if(e.target.matches('[data-setting]')) syncSettings(form); if(e.target.matches('[name="title"],[name="subtitle"]')) updatePreview(form); });
    form.addEventListener('click', e => {
      if(e.target.closest('.js-add-item')){ const schema=schemas[currentLayout(form)]; form.querySelector('.js-friendly-items')?.insertAdjacentHTML('beforeend', itemMarkup(schema)); syncJson(form); }
      if(e.target.closest('.hb-item-remove')){ e.target.closest('.js-friendly-item').remove(); syncJson(form); }
      if(e.target.closest('.js-toggle-advanced')){ form.querySelector('.js-advanced')?.classList.toggle('open'); }
      if(e.target.closest('.js-hb-preset')){ const ex=window.homepageLayoutExamples?.[currentLayout(form)] || {}; const extra=form.querySelector('[name="extra_json"]'), settings=form.querySelector('[name="settings_json"]'); if(extra) extra.value=pretty(ex.extra); if(settings) settings.value=pretty(ex.settings); hydrateSettings(form); renderItems(form); updatePreview(form); }
    });
    form.querySelector('[name="type"]')?.addEventListener('change', () => { const guide=form.querySelector('.js-hb-guide'); if(guide) guide.textContent=window.homepageLayoutGuides?.[currentLayout(form)] || 'Choose a layout.'; renderItems(form); syncJson(form); updatePreview(form); });
  }
  document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.js-homepage-form').forEach(init));
})();
