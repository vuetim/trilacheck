const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname, '../../assets/js/offer-dashboard.js'), 'utf8');
class Element {
  constructor() { this.children = []; this.listeners = {}; this.dataset = {}; this.value = ''; this.hidden = false; this.disabled = false; this.textContent = ''; }
  append(...nodes) { this.children.push(...nodes); }
  replaceChildren(...nodes) { this.children = nodes; }
  addEventListener(type, callback) { this.listeners[type] = callback; }
  querySelectorAll() { return this.children.flatMap(node => [...(node.dataset.offerId ? [node] : []), ...node.querySelectorAll()]); }
}
const flush = () => new Promise(resolve => setImmediate(resolve));
function create(initial = []) {
  const names = ['tc-offer-dashboard', 'tc-offer-ids', 'tc-offer-mode', 'tc-offer-phone-items', 'tc-offer-phone-picker', 'tc-offer-phone', 'tc-offer-subid', 'tc-offer-query', 'tc-offer-status', 'tc-offer-results', 'tc-offer-selected', 'tc-offer-more', 'tc-offer-search'];
  const nodes = Object.fromEntries(names.map(name => [name, new Element()]));
  nodes['tc-offer-ids'].value = JSON.stringify(initial);
  nodes['tc-offer-mode'].value = 'sim';
  nodes['tc-offer-phone-items'].value = '[]';
  nodes['tc-offer-subid'].value = 'trilacheck-test';
  nodes['tc-offer-dashboard'].dataset.nonce = 'nonce';
  const responses = [];
  const requests = [];
  vm.runInNewContext(source, {
    URL, URLSearchParams,
    window: { ajaxurl: '/wp-admin/admin-ajax.php', confirm: () => true },
    document: { getElementById: id => nodes[id], createElement: () => new Element() },
    fetch: async (url, options) => {
      requests.push({ url, body: new URLSearchParams(options.body), credentials: options.credentials });
      const next = responses.shift();
      if (!next) throw new Error('API unavailable');
      return { ok: next.ok !== false, json: async () => next };
    },
  });
  return { nodes, responses, requests };
}
const offer = id => ({ id, name: 'Advanced', provider: 'Unlimited Mobile', data: 'Unlimited', network: 'o2', term: '24 Monate', monthly: '17,99 €', once: '0,00 €', average: '17,99 €', billing: 'pro Monat', link: `https://www.tariffuxx.de/handytarife/angebot/${id}?r=1111811&subid=trilacheck-test` });
const response = (offers, more = false) => ({ success: true, data: { offers, more } });
(async () => {
  const { nodes, responses, requests } = create();
  nodes['tc-offer-query'].value = 'Unlimited Mobile';
  responses.push(response([offer(60612), offer(60613)], true));
  nodes['tc-offer-search'].listeners.click(); await flush();
  assert.equal(nodes['tc-offer-results'].children.length, 2);
  assert.equal(requests[0].body.get('q'), 'Unlimited Mobile');
  assert.equal(requests[0].body.get('nonce'), 'nonce');
  assert.equal(requests[0].credentials, 'same-origin');
  nodes['tc-offer-results'].children[0].children[1].listeners.click();
  assert.deepEqual(JSON.parse(nodes['tc-offer-ids'].value), [60612]);
  assert.equal(nodes['tc-offer-results'].children[0].children[1].disabled, true);
  nodes['tc-offer-selected'].children[0].children[1].listeners.click();
  assert.deepEqual(JSON.parse(nodes['tc-offer-ids'].value), []);
  assert.equal(nodes['tc-offer-results'].children[0].children[1].disabled, false);
  nodes['tc-offer-query'].value = 'Changed without searching';
  responses.push(response([offer(60613)]));
  nodes['tc-offer-more'].listeners.click(); await flush();
  assert.equal(requests[1].body.get('q'), 'Unlimited Mobile', 'Pagination must use the executed search, not an unsent query.');
  assert.equal(nodes['tc-offer-results'].children.length, 2, 'Pagination must deduplicate offers.');
  nodes['tc-offer-results'].children[1].children[1].listeners.click();
  nodes['tc-offer-search'].listeners.click(); await flush();
  assert.deepEqual(JSON.parse(nodes['tc-offer-ids'].value), [60613], 'API failure must preserve saved selection.');
  assert.equal(nodes['tc-offer-search'].disabled, false, 'A failed search must be retryable.');
  const limited = create(Array.from({ length: 12 }, (_, i) => i + 1));
  await flush(); // Initial availability failure must not discard stored IDs.
  assert.equal(JSON.parse(limited.nodes['tc-offer-ids'].value).length, 12);
  limited.responses.push(response([offer(60612)]));
  limited.nodes['tc-offer-search'].listeners.click(); await flush();
  limited.nodes['tc-offer-results'].children[0].children[1].listeners.click();
  assert.equal(JSON.parse(limited.nodes['tc-offer-ids'].value).length, 12, 'The picker must enforce its selection limit.');
  assert.match(limited.nodes['tc-offer-status'].textContent, /Maximal 12/);
  const phones = create();
  phones.responses.push({ success: true, data: { phones: [{ slug: 'apple-iphone-17', name: 'Apple iPhone 17' }] } });
  phones.nodes['tc-offer-mode'].value = 'phone';
  phones.nodes['tc-offer-mode'].listeners.change(); await flush();
  assert.equal(phones.nodes['tc-offer-phone-picker'].hidden, false);
  assert.equal(phones.nodes['tc-offer-phone'].children[0].value, 'apple-iphone-17');
  const reference = { product_id: 59758, config_id: 9841852, phone: 'apple-iphone-17', hardware: [1143] };
  const phoneOffer = { ...offer(59758), key: '59758:9841852', reference, name: 'Apple iPhone 17 256GB Schwarz', tariff: 'otelo Allnet', device_price: '49,00 €' };
  phones.nodes['tc-offer-phone'].value = 'apple-iphone-17';
  phones.responses.push(response([phoneOffer]));
  phones.nodes['tc-offer-search'].listeners.click(); await flush();
  assert.equal(phones.requests[1].body.get('mode'), 'phone');
  assert.equal(phones.requests[1].body.get('phone'), 'apple-iphone-17');
  phones.nodes['tc-offer-results'].children[0].children[1].listeners.click();
  assert.deepEqual(JSON.parse(phones.nodes['tc-offer-phone-items'].value), [reference], 'Phone selection must retain configuration and hardware, not just tariff ID.');
  assert.deepEqual(JSON.parse(phones.nodes['tc-offer-ids'].value), [], 'Phone references must not leak into the SIM selector.');
  phones.nodes['tc-offer-selected'].children[0].children[1].listeners.click();
  assert.deepEqual(JSON.parse(phones.nodes['tc-offer-phone-items'].value), []);
  phones.nodes['tc-offer-mode'].value = 'sim';
  phones.nodes['tc-offer-mode'].listeners.change();
  assert.equal(phones.nodes['tc-offer-phone-picker'].hidden, true);
  console.log('PASS: dashboard search, stable selection, pagination, API errors, removal and selection limit.');
})().catch(error => { console.error(error); process.exitCode = 1; });
