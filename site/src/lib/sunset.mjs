/**
 * NOAA Solar Calculation for Phu Quoc, Vietnam
 * Latitude: 10.2485 N, Longitude: 103.9449 E, Timezone: UTC+7
 */

export const PHU_QUOC_LAT = 10.2485;
export const PHU_QUOC_LON = 103.9449;
export const PHU_QUOC_TZ = 7;

/**
 * Returns raw local sunset time in minutes from midnight (UTC+7)
 * using the standard NOAA algorithm.
 * @param {Date} [date]
 * @returns {number} minutes from midnight (0..1440)
 */
export function getSunsetMinutes(date = new Date()) {
  const utc = date.getTime() + date.getTimezoneOffset() * 60000;
  const localDate = new Date(utc + PHU_QUOC_TZ * 3600000);

  const startOfYear = new Date(localDate.getFullYear(), 0, 1);
  const dayOfYear = Math.floor((localDate - startOfYear) / 86400000) + 1;

  // Fractional year in radians
  const gamma = ((2 * Math.PI) / 365) * (dayOfYear - 1 + (12 - 12) / 24);

  // Equation of time in minutes
  const eqtime =
    229.18 *
    (0.000075 +
      0.001868 * Math.cos(gamma) -
      0.032077 * Math.sin(gamma) -
      0.014615 * Math.cos(2 * gamma) -
      0.040849 * Math.sin(2 * gamma));

  // Solar declination in radians
  const decl =
    0.006918 -
    0.399912 * Math.cos(gamma) +
    0.070257 * Math.sin(gamma) -
    0.006758 * Math.cos(2 * gamma) +
    0.000907 * Math.sin(2 * gamma) -
    0.002697 * Math.cos(3 * gamma) +
    0.00148 * Math.sin(3 * gamma);

  const latRad = (PHU_QUOC_LAT * Math.PI) / 180;
  const zenithRad = (90.833 * Math.PI) / 180; // 90°50' standard zenith for atmospheric refraction

  const cosHa =
    Math.cos(zenithRad) / (Math.cos(latRad) * Math.cos(decl)) -
    Math.tan(latRad) * Math.tan(decl);

  // Clamp cosHa to [-1, 1]
  const clampedCosHa = Math.max(-1, Math.min(1, cosHa));
  const haDeg = (Math.acos(clampedCosHa) * 180) / Math.PI;

  // Solar noon in UTC minutes: 720 - 4 * lon - eqtime
  // Sunset in UTC minutes: solar noon + haDeg * 4
  const sunsetUtcMinutes = 720 - 4 * PHU_QUOC_LON - eqtime + haDeg * 4;

  let localMinutes = sunsetUtcMinutes + PHU_QUOC_TZ * 60;
  while (localMinutes < 0) localMinutes += 1440;
  while (localMinutes >= 1440) localMinutes -= 1440;

  return localMinutes;
}

/**
 * Returns sunset time rounded to the nearest 5 minutes, formatted for locale.
 * EN: "5:40pm"
 * VI & others: "17:40"
 * @param {Date} [date]
 * @param {string} [locale='en']
 * @returns {string}
 */
export function getSunsetTime(date = new Date(), locale = 'en') {
  const rawMinutes = getSunsetMinutes(date);
  const rounded = Math.round(rawMinutes / 5) * 5;
  const hours = Math.floor(rounded / 60) % 24;
  const minutes = rounded % 60;
  const mm = String(minutes).padStart(2, '0');

  if (locale === 'en') {
    const h12 = hours % 12 || 12;
    const ampm = hours >= 12 ? 'pm' : 'am';
    return `${h12}:${mm}${ampm}`;
  }

  return `${String(hours).padStart(2, '0')}:${mm}`;
}

/**
 * "Sunset slot" = the 30-minute booking slot at or before (sunset − 60 min).
 * Booking slots are 09:00 to 21:00 every 30 minutes.
 * @param {Date} [date]
 * @returns {string} "HH:mm" slot e.g. "16:30"
 */
export function getSunsetSlot(date = new Date()) {
  const rawMinutes = getSunsetMinutes(date);
  const targetMinutes = rawMinutes - 60;

  // Slots in minutes from midnight: 9:00 (540) to 21:00 (1260) every 30m
  let bestSlot = '17:00'; // fallback
  for (let m = 540; m <= 1260; m += 30) {
    if (m <= targetMinutes) {
      const h = String(Math.floor(m / 60)).padStart(2, '0');
      const min = String(m % 60).padStart(2, '0');
      bestSlot = `${h}:${min}`;
    } else {
      break;
    }
  }

  return bestSlot;
}
