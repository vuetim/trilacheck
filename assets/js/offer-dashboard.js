/* API offer picker. No credentials or API calls leave the WordPress server. */
(() => {
  'use strict';
  const root = document.getElementById('tc-offer-dashboard');
  if (!root) return;
  const hidden = document.getElementById('tc-offer-ids');
  const subid = document.getElementById('tc-offer-subid');
  const query = document.getElementById('tc-offer-query');
  const status = document.getElementById('tc-offer-status');
  const results = document.getElementById('tc-offer-results');
  const selectedBox = document.getElementById('tc-offer-selected');
  const more = document.getElementById('tc-offer-more');
  const search = document.getElementById('tc-offer-search');
  const selected = new Map(JSON.parse(hidden.value).map(id => [id, null]));
  let page = 1;
  let busy = false;
  let searchedQuery = '';
  const element = (tag, text, className) => {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  };
  const message = text => { status.textContent = text; };
  const request = async params => {
    const body = new URLSearchParams({ action: 'tc_offer_search', nonce: root.dataset.nonce, subid: subid.value, ...params });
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
      content.append(element('p', `${offer.data} · ${offer.network} · ${offer.term}`));
      content.append(element('p', `${offer.monthly} ${offer.billing}${offer.phases ? ' · Weitere Preisphasen beachten' : ''} | Einmalig: ${offer.once} | Ø über 24 Monate: ${offer.average}`));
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
      else if (selected.size < 12) selected.set(id, offer);
      else { message('Maximal 12 Angebote pro Gruppe.'); return; }
      hidden.value = JSON.stringify([...selected.keys()]);
      renderSelected();
      // Keep existing search results, updating their buttons without another API call.
      for (const resultButton of results.querySelectorAll('[data-offer-id]')) {
        const active = selected.has(Number(resultButton.dataset.offerId));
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
    if (!append) { page = 1; searchedQuery = query.value.trim(); results.replaceChildren(); }
    message('Angebote werden aus der API geladen …');
    try {
      const data = await request({ q: searchedQuery, page: String(page) });
      const seen = new Set([...results.querySelectorAll('[data-offer-id]')].map(node => Number(node.dataset.offerId)));
      for (const offer of data.offers) {
        if (!seen.has(offer.id)) { results.append(row(offer, offer.id, false)); seen.add(offer.id); }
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
  renderSelected();
  if (selected.size) {
    request({ ids: JSON.stringify([...selected.keys()]) }).then(data => {
      const found = new Set();
      for (const offer of data.offers) {
        if (selected.has(offer.id)) { selected.set(offer.id, offer); found.add(offer.id); }
      }
      renderSelected();
      message(found.size < selected.size ? 'Einige gespeicherte Angebote sind nicht mehr verfügbar. Entferne oder ersetze sie; sie werden öffentlich nicht mit alten Preisen gezeigt.' : 'Gespeicherte Angebote erfolgreich geprüft.');
    }).catch(error => message(error.message));
  }
})();
