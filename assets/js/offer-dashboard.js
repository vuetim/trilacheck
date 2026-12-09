/* API offer picker. No credentials or API calls leave the WordPress server. */
(() => {
  'use strict';
  const root = document.getElementById('tc-offer-dashboard');
  if (!root) return;
  const hidden = document.getElementById('tc-offer-ids');
  const mode = document.getElementById('tc-offer-mode');
  const phoneItems = document.getElementById('tc-offer-phone-items');
  const phonePicker = document.getElementById('tc-offer-phone-picker');
  const phone = document.getElementById('tc-offer-phone');
  const subid = document.getElementById('tc-offer-subid');
  const query = document.getElementById('tc-offer-query');
  const status = document.getElementById('tc-offer-status');
  const results = document.getElementById('tc-offer-results');
  const selectedBox = document.getElementById('tc-offer-selected');
  const more = document.getElementById('tc-offer-more');
  const search = document.getElementById('tc-offer-search');
  let currentMode = mode.value;
  const savedItems = JSON.parse(phoneItems.value);
  const references = new Map(savedItems.map(item => [`${item.product_id}:${item.config_id}`, item]));
  const selected = new Map((currentMode === 'phone' ? [...references.keys()] : JSON.parse(hidden.value)).map(id => [id, null]));
  const offerKey = offer => currentMode === 'phone' ? offer.key : offer.id;
  const buttonKey = button => currentMode === 'phone' ? button.dataset.offerId : Number(button.dataset.offerId);
  const sync = () => {
    hidden.value = JSON.stringify(currentMode === 'sim' ? [...selected.keys()] : []);
    phoneItems.value = JSON.stringify(currentMode === 'phone' ? [...selected.keys()].map(key => references.get(key)) : []);
  };
  let page = 1;
  let busy = false;
  let searchedQuery = '';
  let searchedPhone = '';
  let generation = 0;
  let modelsLoaded = false;
  const element = (tag, text, className) => {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  };
  const message = text => { status.textContent = text; };
  const request = async params => {
    const body = new URLSearchParams({ action: 'tc_offer_search', nonce: root.dataset.nonce, subid: subid.value, mode: currentMode, ...params });
    const response = await fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body });
    const json = await response.json();
    if (!response.ok || !json.success) throw new Error(json.data?.message || 'Die API-Anfrage ist fehlgeschlagen. Bitte erneut versuchen.');
    return json.data;
  };
  const row = (offer, id, chosen) => {
    const card = element('div', undefined, 'tc-offer-admin-card');
    const content = element('div');
    content.append(element('strong', offer ? `${offer.name} · ${offer.provider}` : `Angebot ${id}: Verfügbarkeit noch nicht bestätigt`));
    if (offer) {
      if (currentMode === 'phone') content.append(element('p', `Tarif: ${offer.tariff}`));
      content.append(element('p', `${offer.data} · ${offer.network} · ${offer.term}`));
      content.append(element('p', `${offer.monthly} ${offer.billing}${offer.phases ? ' · Weitere Preisphasen beachten' : ''} | ${currentMode === 'phone' ? 'Weitere Einmalkosten' : 'Einmalig'}: ${offer.once} | Ø über 24 Monate: ${offer.average}`));
      if (currentMode === 'phone') content.append(element('p', `Einmaliger Gerätepreis: ${offer.device_price} (zusätzlich zu den weiteren Einmalkosten)`));
      const link = element('a', 'Angebot prüfen ↗');
      // The server validates every link; enforce the expected destination here too.
      const url = new URL(offer.link);
      if (url.protocol === 'https:' && url.hostname === 'www.tariffuxx.de' && url.searchParams.get('r') === '1111811') {
        link.href = url.href;
        link.target = '_blank';
        link.rel = 'noopener sponsored';
        content.append(link);
      }
    }
    const button = element('button', chosen ? 'Entfernen' : selected.has(id) ? 'Ausgewählt' : 'Auswählen', 'button');
    button.type = 'button';
    button.disabled = !chosen && selected.has(id);
    button.addEventListener('click', () => {
      if (chosen) selected.delete(id);
      else if (selected.size < 12) {
        selected.set(id, offer);
        if (offer.reference) references.set(id, offer.reference);
      }
      else { message('Maximal 12 Angebote pro Gruppe.'); return; }
      sync();
      renderSelected();
      // Keep existing search results, updating their buttons without another API call.
      for (const resultButton of results.querySelectorAll('[data-offer-id]')) {
        const active = selected.has(buttonKey(resultButton));
        resultButton.disabled = active;
        resultButton.textContent = active ? 'Ausgewählt' : 'Auswählen';
      }
    });
    button.dataset.offerId = String(id);
    card.append(content, button);
    return card;
  };
  function renderSelected() {
    selectedBox.replaceChildren();
    if (!selected.size) selectedBox.append(element('p', 'Noch keine Angebote ausgewählt.'));
    for (const [id, offer] of selected) selectedBox.append(row(offer, id, true));
  }
  const find = async append => {
    if (busy) return;
    busy = true;
    search.disabled = more.disabled = true;
    if (!append) { page = 1; searchedQuery = query.value.trim(); searchedPhone = phone.value; results.replaceChildren(); }
    const token = generation;
    message('Angebote werden aus der API geladen …');
    try {
      const data = await request({ q: searchedQuery, phone: searchedPhone, page: String(page) });
      if (token !== generation) return;
      const seen = new Set([...results.querySelectorAll('[data-offer-id]')].map(buttonKey));
      for (const offer of data.offers) {
        const key = offerKey(offer);
        if (!seen.has(key)) { results.append(row(offer, key, false)); seen.add(key); }
      }
      more.hidden = !data.more;
      message(data.offers.length ? 'Aktuelle API-Ergebnisse. Auswahl anschließend speichern.' : 'Keine weiteren passenden Angebote gefunden. Suche kürzer oder nach dem Anbieter.');
      page += 1;
    } catch (error) { message(error.message); }
    finally { busy = false; search.disabled = more.disabled = false; }
  };
  search.addEventListener('click', () => find(false));
  more.addEventListener('click', () => find(true));
  query.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); find(false); } });
  const loadPhones = async () => {
    if (modelsLoaded) return;
    message('Gerätekatalog wird geladen …');
    try {
      const data = await request({ mode: 'phone', catalogue: 'phones' });
      for (const item of data.phones) {
        const option = element('option', item.name);
        option.value = item.slug;
        phone.append(option);
      }
      modelsLoaded = true;
      if (currentMode === 'phone' && savedItems[0]) phone.value = savedItems[0].phone;
      message('Smartphone wählen und anschließend Angebote suchen.');
    } catch (error) { message(error.message); }
  };
  mode.addEventListener('change', () => {
    if (selected.size && !window.confirm('Beim Wechsel der Angebotsart wird die aktuelle Auswahl in diesem Formular geleert. Fortfahren?')) {
      mode.value = currentMode; return;
    }
    generation += 1;
    currentMode = mode.value;
    selected.clear(); references.clear(); sync(); renderSelected();
    results.replaceChildren(); more.hidden = true; query.value = ''; page = 1;
    phonePicker.hidden = currentMode !== 'phone';
    if (currentMode === 'phone') loadPhones();
  });
  phone.addEventListener('change', () => { generation += 1; results.replaceChildren(); more.hidden = true; page = 1; });
  renderSelected();
  if (currentMode === 'phone') loadPhones();
  if (selected.size) {
    const token = generation;
    request(currentMode === 'phone' ? { items: JSON.stringify(savedItems) } : { ids: JSON.stringify([...selected.keys()]) }).then(data => {
      if (token !== generation) return;
      const found = new Set();
      for (const offer of data.offers) {
        const key = offerKey(offer);
        if (selected.has(key)) { selected.set(key, offer); found.add(key); }
      }
      renderSelected();
      message(found.size < selected.size ? 'Einige gespeicherte Angebote sind nicht mehr verfügbar. Entferne oder ersetze sie; sie werden öffentlich nicht mit alten Preisen gezeigt.' : 'Gespeicherte Angebote erfolgreich geprüft.');
    }).catch(error => message(error.message));
  }
})();
