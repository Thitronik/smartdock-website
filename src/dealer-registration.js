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
    ['company',1,'organization',254], ['dealer_number',2,'off',100], ['vat_id',3,'off',100],
    ['street',4,'address-line1',200], ['house_number',5,'address-line2',50],
    ['postal_code',6,'postal-code',32], ['city',7,'address-level2',200],
    ['country',8,'country',2], ['phone',9,'tel',100], ['email',10,'email',254],
    ['contact_name',11,'name',200], ['password',12,'new-password',72], ['repeat',13,'new-password',72],
  ];
  const section = document.createElement('details');
  section.className = 'card dealer-registration';
  section.innerHTML = `<summary>${escape(t[0])}</summary><p>${escape(t[24])}</p><form id="dealer-request"><div class="dealer-registration-grid">${fields.map(([name,index,autocomplete,max]) => {
    const optional = ['vat_id','phone'].includes(name);
    const label = `<label for="request-${name}">${escape(t[index])}${optional?'':' *'}</label>`;
    if (name === 'country') return `<div>${label}<select id="request-country" name="country" autocomplete="country" required><option value="">${escape(t[17])}</option>${countries.items.map(country => `<option value="${country.code}">${escape(country.code==='NONEU'?({de:'Nicht-EU (Export)',en:'Non-EU (export)',fr:'Hors UE (exportation)',nl:'Buiten de EU (export)',es:'Fuera de la UE (exportación)'})[language]:region.of(country.code))}</option>`).join('')}</select></div>`;
    const type = ['password','repeat'].includes(name)?'password':name === 'email'?'email':name === 'phone'?'tel':'text';
    return `<div>${label}<input id="request-${name}" name="${name}" type="${type}" autocomplete="${autocomplete}" maxlength="${max}" ${optional?'':'required'} ${type==='password'?'minlength="12" aria-describedby="request-password-help"':''}></div>`;
  }).join('')}</div><p id="request-password-help" class="muted">${escape(t[18])}</p><label class="dealer-terms-consent"><input name="terms" type="checkbox" required> <span>${escape(t[15])} <a href="${url((language==='de'?'':'/'+language)+'/haendlerbereich/nutzungsbedingungen/')}" target="_blank" rel="noopener">${escape(t[16])}</a>. *</span></label><div class="registration-trap" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div><button type="submit">${escape(t[14])}</button><p class="registration-status" role="status" aria-live="polite"></p></form>`;
  root.querySelector('.columns').after(section);
  const form = section.querySelector('form');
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
    const button = form.querySelector('button');
    button.disabled = true;
    status.textContent = t[20];
    const data = Object.fromEntries(new FormData(form));
    data.terms = form.elements.terms.checked;
    data.language = language;
    data.terms_version = 'dealer-terms-2026-12-01';
    try {
      const sessionResponse = await fetch('/api/index.php?action=session&portal=dealer',{credentials:'same-origin',cache:'no-store'});
      if (!sessionResponse.ok) throw Error();
      const session = await sessionResponse.json();
      const response = await fetch('/api/index.php?action=dealer-request&portal=dealer',{
        method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':session.csrf},body:JSON.stringify(data),
      });
      const result = await response.json();
      if (!response.ok) {
        status.textContent = result.code === 'invalid_fields' ? t[23] : t[22];
        return;
      }
      form.reset();
      status.textContent = t[21];
    } catch { status.textContent = t[22]; }
    finally {
      data.password = ''; data.repeat = '';
      password.value = ''; repeat.value = '';
      button.disabled = false;
      busy = false;
    }
  });
}
