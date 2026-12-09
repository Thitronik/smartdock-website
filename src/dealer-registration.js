const escape = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

export async function mountDealerRegistration(root, language) {
  const url = path => window.__sdPagesUrl?.(path) || path;
  const responses = await Promise.all([
    fetch(url('/data/dealer-registration.json')),
    fetch(url('/data/dealer-countries.json')),
  ]);
  if (responses.some(response => !response.ok)) throw Error('Dealer registration content unavailable.');
  const [content, countries] = await Promise.all(responses.map(response => response.json()));
  if (!root.isConnected) return;
  const t = (content.items.find(item => item.language === language) || content.items[0]).labels;
  const region = new Intl.DisplayNames([language], {type:'region'});
  const fields = [
    ['company',1,'organization',254], ['dealer_number',2,'off',100],
    ['last_name',11,'family-name',200], ['first_name',26,'given-name',200],
    ['street',4,'address-line1',200], ['house_number',5,'address-line2',50],
    ['postal_code',6,'postal-code',32], ['city',7,'address-level2',200],
    ['country',8,'country',2], ['vat_id',3,'off',100],
    ['phone',9,'tel',100], ['email',10,'email',254],
    ['password',12,'new-password',72], ['repeat',13,'new-password',72],
  ];
  const section = document.createElement('details');
  section.className = 'card dealer-registration';
  section.innerHTML = `<summary>${escape(t[0])}</summary><p>${escape(t[24])}</p><form id="dealer-request"><div class="dealer-registration-grid">${fields.map(([name,index,autocomplete,max]) => {
    const optional = ['vat_id','phone','dealer_number'].includes(name);
    const label = `<label for="request-${name}">${escape(t[index])}${optional?'':' *'}</label>`;
    if (name === 'country') return `<div>${label}<select id="request-country" name="country" autocomplete="country" required><option value="">${escape(t[17])}</option>${countries.items.map(country => `<option value="${country.code}">${escape(country.code==='NONEU'?({de:'Nicht-EU (Export)',en:'Non-EU (export)',fr:'Hors UE (exportation)',nl:'Buiten de EU (export)',es:'Fuera de la UE (exportación)'})[language]:region.of(country.code))}</option>`).join('')}</select></div>`;
    const type = ['password','repeat'].includes(name)?'password':name === 'email'?'email':name === 'phone'?'tel':'text';
    return `<div>${label}<input id="request-${name}" name="${name}" type="${type}" autocomplete="${autocomplete}" maxlength="${max}" ${optional?'':'required'} ${type==='password'?'minlength="12" aria-describedby="request-password-help"':''}></div>`;
  }).join('')}</div><p id="request-password-help" class="muted">${escape(t[18])}</p><label class="dealer-terms-consent"><input name="terms" type="checkbox" required> <span>${escape(t[15])} <a href="${url((language==='de'?'':'/'+language)+'/haendlerbereich/nutzungsbedingungen/')}" target="_blank" rel="noopener">${escape(t[16])}</a>. *</span></label><div class="registration-trap" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div><button type="submit">${escape(t[14])}</button><p class="registration-status" role="status" aria-live="polite"></p></form>`;
  root.querySelector('.columns').after(section);
  const form = section.querySelector('form');
  enhanceCountrySelect(form.elements.country);
  const password = form.elements.password;
  const repeat = form.elements.repeat;
  const validate = () => repeat.setCustomValidity(repeat.value && password.value !== repeat.value ? t[19] : '');
  password.addEventListener('input',validate);
  repeat.addEventListener('input',validate);
  let busy = false;
  form.addEventListener('submit',async event => {
    event.preventDefault();
    validate();
    if (busy || !form.reportValidity()) return;
    const status = form.querySelector('[role=status]');
    if (!['test.smartdock.de','smartdock.de','www.smartdock.de'].includes(location.hostname)) {
      status.textContent = t[25];
      return;
    }
    busy = true;
    const button = form.querySelector('button[type=submit]');
    button.disabled = true;
    status.dataset.state = 'sending';
    status.textContent = t[20];
    const data = Object.fromEntries(new FormData(form));
    data.terms = form.elements.terms.checked;
    data.language = language;
    data.terms_version = 'dealer-terms-2026-12-02';
    try {
      const sessionResponse = await fetch('/api/index.php?action=session&portal=dealer',{credentials:'same-origin',cache:'no-store'});
      if (!sessionResponse.ok) throw Error();
      const session = await sessionResponse.json();
      const response = await fetch('/api/index.php?action=dealer-request&portal=dealer',{
        method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':session.csrf},body:JSON.stringify(data),
      });
      const result = await response.json();
      if (!response.ok) {
        status.dataset.state = 'error';
        status.textContent = result.code === 'invalid_fields' ? t[23] : t[22];
        return;
      }
      form.reset();
      status.dataset.state = 'success';
      status.textContent = t[21];
      status.tabIndex = -1;
      status.focus();
    } catch { status.dataset.state = 'error'; status.textContent = t[22]; }
    finally {
      data.password = ''; data.repeat = '';
      password.value = ''; repeat.value = '';
      button.disabled = false;
      busy = false;
    }
  });
}

// Keep the native select as the single source for form values and required validation.
function enhanceCountrySelect(select) {
  const wrapper = document.createElement('div');
  wrapper.className = 'dealer-country-select';
  select.before(wrapper);
  wrapper.append(select);
  select.classList.add('country-native');
  select.tabIndex = -1;
  select.setAttribute('aria-hidden', 'true');
  const label = select.labels[0];
  label.id = 'request-country-label';
  const trigger = document.createElement('button');
  trigger.type = 'button';
  trigger.className = 'country-trigger';
  trigger.setAttribute('role', 'combobox');
  trigger.setAttribute('aria-haspopup', 'listbox');
  trigger.setAttribute('aria-expanded', 'false');
  trigger.setAttribute('aria-required', 'true');
  trigger.setAttribute('aria-controls', 'request-country-options');
  trigger.setAttribute('aria-labelledby', label.id + ' request-country-value');
  trigger.innerHTML = '<span id="request-country-value"></span><span class="country-chevron" aria-hidden="true"></span>';
  const list = document.createElement('div');
  list.id = 'request-country-options';
  list.className = 'country-options';
  list.setAttribute('role', 'listbox');
  list.setAttribute('aria-labelledby', label.id);
  list.hidden = true;
  const options = [...select.options].filter(option => option.value);
  const items = options.map((option, index) => {
    const item = document.createElement('div');
    item.id = 'request-country-option-' + index;
    item.className = 'country-option';
    item.setAttribute('role', 'option');
    item.textContent = option.textContent;
    item.addEventListener('pointermove', () => highlight(index));
    item.addEventListener('mousedown', event => event.preventDefault());
    item.addEventListener('click', () => choose(index));
    list.append(item);
    return item;
  });
  wrapper.append(trigger, list);
  let active = 0;
  let search = '';
  let searchTime = 0;
  function sync() {
    trigger.querySelector('span').textContent = select.selectedOptions[0].textContent;
    items.forEach((item, index) => item.setAttribute('aria-selected', String(options[index].value === select.value)));
  }
  function highlight(index, scroll = false) {
    active = index;
    items.forEach((item, i) => item.classList.toggle('is-active', i === index));
    trigger.setAttribute('aria-activedescendant', items[index].id);
    if (scroll) items[index].scrollIntoView({block:'nearest'});
  }
  function close() {
    list.hidden = true;
    trigger.setAttribute('aria-expanded', 'false');
    trigger.removeAttribute('aria-activedescendant');
  }
  function open() {
    const rect = trigger.getBoundingClientRect();
    const below = innerHeight - rect.bottom - 20;
    const above = rect.top - 90;
    const up = below < 220 && above > below;
    wrapper.classList.toggle('opens-up', up);
    list.style.maxHeight = Math.max(100, Math.min(280, up ? above : below)) + 'px';
    list.hidden = false;
    trigger.setAttribute('aria-expanded', 'true');
    highlight(Math.max(0, options.findIndex(option => option.value === select.value)), true);
  }
  function choose(index) {
    select.value = options[index].value;
    select.dispatchEvent(new Event('change', {bubbles:true}));
    trigger.removeAttribute('aria-invalid');
    sync();
    close();
    trigger.focus();
  }
  trigger.addEventListener('click', () => list.hidden ? open() : close());
  trigger.addEventListener('keydown', event => {
    const key = event.key;
    if (key === 'Tab') { close(); return; }
    if (key === 'Escape') { event.preventDefault(); close(); return; }
    if (['ArrowDown','ArrowUp','Home','End','Enter',' '].includes(key)) {
      event.preventDefault();
      if (list.hidden) { open(); return; }
      if (key === 'Enter' || key === ' ') { choose(active); return; }
      const next = key === 'Home' ? 0 : key === 'End' ? items.length - 1 : Math.max(0, Math.min(items.length - 1, active + (key === 'ArrowDown' ? 1 : -1)));
      highlight(next, true);
    } else if (key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
      event.preventDefault();
      if (list.hidden) open();
      search = Date.now() - searchTime > 700 ? key : search + key;
      searchTime = Date.now();
      const index = options.findIndex(option => option.textContent.toLocaleLowerCase().startsWith(search.toLocaleLowerCase()));
      if (index >= 0) highlight(index, true);
    }
  });
  label.addEventListener('click', event => { event.preventDefault(); trigger.focus(); });
  select.addEventListener('invalid', event => { event.preventDefault(); trigger.setAttribute('aria-invalid', 'true'); trigger.focus(); });
  select.addEventListener('change', sync);
  select.form.addEventListener('reset', () => queueMicrotask(() => { sync(); close(); trigger.removeAttribute('aria-invalid'); }));
  document.addEventListener('pointerdown', event => { if (!wrapper.contains(event.target)) close(); });
  wrapper.addEventListener('focusout', event => { if (!wrapper.contains(event.relatedTarget)) close(); });
  sync();
}
