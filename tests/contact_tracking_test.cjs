const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
let onClick;
const sent = [];
const context = {
  URL, location: new URL('https://example.com/room-booking.php'),
  crypto: { randomUUID: () => '12345678-1234-1234-1234-123456789012' },
  document: {
    currentScript: { src: 'https://example.com/assets/js/contact-tracking.js?v=1' },
    addEventListener(type, handler, capture) { assert.equal(type, 'click'); assert.equal(capture, true); onClick = handler; }
  },
  fetch(url, options) { sent.push({url, options, data: JSON.parse(options.body)}); return Promise.reject(new Error('Offline')); }
};
vm.runInNewContext(fs.readFileSync(__dirname + '/../assets/js/contact-tracking.js', 'utf8'), context);
for (const [href, channel] of [
  ['https://wa.me/919999999999?text=private', 'whatsapp'], ['tel:+919999999999', 'call'],
  ['mailto:hello@example.com', 'email'], ['#location', 'contact'],
  ['https://maps.google.com', 'directions']
]) {
  const link = { href, textContent: 'Contact us', dataset: {contact: channel === 'directions' ? channel : ''}, closest: () => null, getAttribute: () => null };
  onClick({target: {closest: () => link}, preventDefault: () => { throw new Error('Contact blocked'); }});
  assert.equal(sent.at(-1).data.channel, channel);
  assert.equal(sent.at(-1).data.page_path, '/room-booking.php');
  assert.equal(sent.at(-1).options.keepalive, true);
  assert.equal(sent.at(-1).url, 'https://example.com/track-contact.php');
  assert(!sent.at(-1).options.body.includes('private'));
}
const count = sent.length;
onClick({target: {closest: () => ({href:'https://example.com/#gallery', dataset:{}, closest:()=>null})}});
assert.equal(sent.length, count);
console.log('All contact channels tracked without blocking navigation or collecting message contents.');
