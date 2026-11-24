import fs from 'node:fs';
import assert from 'node:assert';
import test from 'node:test';

test('reviews.json schema and consent validation (AG-018)', () => {
  const fileUrl = new URL('../src/data/reviews.json', import.meta.url);
  assert.ok(fs.existsSync(fileUrl), 'src/data/reviews.json must exist');
  
  const raw = fs.readFileSync(fileUrl, 'utf8');
  const data = JSON.parse(raw);
  
  assert.ok(data.rating, 'rating must be defined');
  assert.ok(data.reviewCount, 'reviewCount must be defined');
  assert.ok(data.googleMapsUrl, 'googleMapsUrl must be defined');
  assert.ok(data.tripadvisorUrl, 'tripadvisorUrl must be defined');
  assert.ok(Array.isArray(data.quotes), 'quotes must be an array');
  
  // Rule: each quote must carry source, consent: "yes" and consentDate
  for (const q of data.quotes) {
    assert.strictEqual(q.consent, 'yes', `Quote from "${q.source}" must carry consent: "yes"`);
    assert.ok(q.source && typeof q.source === 'string' && q.source.trim(), 'Quote must carry a non-empty source');
    assert.ok(q.consentDate && typeof q.consentDate === 'string' && q.consentDate.trim(), 'Quote must carry a non-empty consentDate');
  }
});
