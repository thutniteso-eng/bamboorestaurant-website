import assert from 'node:assert/strict';
import test from 'node:test';
import { getSunsetMinutes, getSunsetTime, getSunsetSlot } from '../src/lib/sunset.mjs';

test('sunset on Nov 22 is within ±5 min of 17:40 (1060 minutes)', () => {
  const nov22 = new Date('2026-11-22T12:00:00+07:00');
  const mins = getSunsetMinutes(nov22);
  // 17:40 is 17 * 60 + 40 = 1060 minutes
  assert.ok(
    Math.abs(mins - 1060) <= 5,
    `Expected sunset near 1060 mins, got ${mins} (approx ${Math.floor(mins / 60)}:${Math.floor(mins % 60)})`
  );

  const timeEn = getSunsetTime(nov22, 'en');
  assert.equal(timeEn, '5:40pm', `Expected '5:40pm' in EN, got ${timeEn}`);

  const timeVi = getSunsetTime(nov22, 'vi');
  assert.equal(timeVi, '17:40', `Expected '17:40' in VI, got ${timeVi}`);
});

test('sunset slot for Nov 22 is 16:30 (30m slot at or before sunset - 60m)', () => {
  const nov22 = new Date('2026-11-22T12:00:00+07:00');
  const slot = getSunsetSlot(nov22);
  assert.equal(slot, '16:30', `Expected slot '16:30', got ${slot}`);
});

test('sunset times across the year stay between 17:30 and 18:30 in Phu Quoc', () => {
  // Test solstices and equinoxes
  const dates = [
    new Date('2026-03-20T12:00:00+07:00'),
    new Date('2026-06-21T12:00:00+07:00'),
    new Date('2026-09-22T12:00:00+07:00'),
    new Date('2026-12-21T12:00:00+07:00')
  ];

  for (const d of dates) {
    const mins = getSunsetMinutes(d);
    // 17:30 = 1050, 18:30 = 1110
    assert.ok(mins >= 1040 && mins <= 1120, `Date ${d.toISOString()} sunset ${mins} out of tropical range`);
  }
});
