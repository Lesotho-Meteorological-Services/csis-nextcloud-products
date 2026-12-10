// E-08 station grid behaviour test (jsdom). Run with `npm test`.
import { JSDOM } from 'jsdom'

const dom = new JSDOM('<!doctype html><body></body>', { url: 'https://cloud.example/' })
for (const key of ['window', 'document', 'HTMLElement', 'HTMLInputElement', 'Event', 'KeyboardEvent', 'FocusEvent', 'CSS']) {
	globalThis[key] = dom.window[key]
}
globalThis.CSS = globalThis.CSS || { escape: (v) => String(v).replace(/["\\]/g, '\\$&') }
if (!globalThis.CSS.escape) globalThis.CSS.escape = (v) => String(v).replace(/["\\]/g, '\\$&')

const grid = await import(new URL('../../src/stationGrid.js', import.meta.url).href)
const stations = ['Maseru', 'Moshoeshoe I', 'Mafeteng', 'Mohale’s Hoek', 'Quthing', 'Qacha’s Nek', 'Mokhotlong', 'Oxbow', 'Butha-Buthe', 'Leribe', 'Berea', 'Thaba-Tseka', 'Semonkong']
const areaOptions = stations.map((s) => ({ label: s, value: s }))

let pass = 0; let fail = 0
const check = (name, ok, detail = '') => { ok ? pass++ : fail++; console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${detail ? `  [${detail}]` : ''}`) }

function mount(field, productType) {
	const overlay = document.createElement('div')
	overlay.innerHTML = grid.createStationGridMarkup(field, { fieldClasses: ['csis-product-form__field'], requiredMarker: '*', helpText: '' })
	document.body.replaceChildren(overlay)
	let formInputEvents = 0
	overlay.addEventListener('input', () => formInputEvents++)
	grid.initializeStationGridFields(overlay, productType)
	const wrapper = overlay.querySelector('[data-stationgrid-field]')
	return { overlay, wrapper, events: () => formInputEvents }
}
const rowOf = (w, s) => w.querySelector(`[data-station="${s}"]`)
const cell = (w, s, key) => rowOf(w, s).querySelector(`[data-key="${key}"]`)
const type = (input, value) => { input.value = value; input.dispatchEvent(new Event('input', { bubbles: true })) }
const toggle = (cb, checked) => { cb.checked = checked; cb.dispatchEvent(new Event('change', { bubbles: true })) }
const key = (el, k, opts = {}) => { const e = new KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true, ...opts }); el.dispatchEvent(e); return e }

// ---------------- Morning (single column) ----------------
window.localStorage.clear()
const morningField = { name: 'temperature_table', label: 'Expected maximum temperatures by area', type: 'temperaturetable', required: true, areaOptions }
let { wrapper: w, events } = mount(morningField, 'morning')

check('all 13 stations listed on open, in order', Array.from(w.querySelectorAll('[data-stationgrid-row]')).map((r) => r.dataset.station).join('|') === stations.join('|'))
check('no "Add row" button', !w.textContent.includes('Add row'))
check('all included by default', w.querySelectorAll('[data-stationgrid-include]:checked').length === 13)
check('header checkbox checked', w.querySelector('[data-stationgrid-toggle-all]').checked === true)
check('summary 0 of 13 filled', w.querySelector('[data-stationgrid-summary]').textContent.trim() === '0 of 13 stations filled', w.querySelector('[data-stationgrid-summary]').textContent.trim())
check('each input has an accessible name', Array.from(w.querySelectorAll('[data-stationgrid-input]')).every((i) => i.getAttribute('aria-label')?.startsWith(i.closest('tr').dataset.station)))
check('empty grid -> required error', grid.validateStationGridValue(morningField, grid.getStationGridValues(w)) === 'Enter temperatures for at least one station.')

type(cell(w, 'Maseru', 'temperature'), '24')
type(cell(w, 'Quthing', 'temperature'), '−3') // typographic minus
check('values: only filled stations, in order, minus normalised', JSON.stringify(grid.getStationGridValues(w)) === JSON.stringify([{ area: 'Maseru', temperature: '24' }, { area: 'Quthing', temperature: '-3' }]), JSON.stringify(grid.getStationGridValues(w)))
check('summary 2 of 13 filled', w.querySelector('[data-stationgrid-summary]').textContent.trim() === '2 of 13 stations filled')
check('valid -> no error', grid.validateStationGridValue(morningField, grid.getStationGridValues(w)) === '')

type(cell(w, 'Leribe', 'temperature'), '70')
check('out of range cell flagged', cell(w, 'Leribe', 'temperature').classList.contains('is-invalid') && cell(w, 'Leribe', 'temperature').getAttribute('aria-invalid') === 'true')
check('out of range error names station', grid.validateStationGridValue(morningField, grid.getStationGridValues(w)).startsWith('Leribe:'), grid.validateStationGridValue(morningField, grid.getStationGridValues(w)))
type(cell(w, 'Leribe', 'temperature'), '19')
check('fixed cell unflagged', !cell(w, 'Leribe', 'temperature').classList.contains('is-invalid'))

// Exclude a station: value kept but not submitted; inputs disabled
toggle(rowOf(w, 'Leribe').querySelector('[data-stationgrid-include]'), false)
check('excluded row disabled + styled', cell(w, 'Leribe', 'temperature').disabled && rowOf(w, 'Leribe').classList.contains('is-excluded'))
check('excluded station not submitted', !grid.getStationGridValues(w).some((r) => r.area === 'Leribe'))
check('header checkbox indeterminate', w.querySelector('[data-stationgrid-toggle-all]').indeterminate === true)
check('summary shows excluded', /2 of 12 stations filled\s*· 1 excluded/.test(w.querySelector('[data-stationgrid-summary]').textContent.trim()), w.querySelector('[data-stationgrid-summary]').textContent.trim())
check('"Include all stations" visible', w.querySelector('[data-stationgrid-action="include-all"]').hidden === false)
check('form notified of include change', events() > 0)
check('excluded set saved', window.localStorage.getItem('csis_products.stationgrid.morning.temperature_table') === '["Leribe"]')
toggle(rowOf(w, 'Leribe').querySelector('[data-stationgrid-include]'), true)
check('re-included station restores its value', grid.getStationGridValues(w).some((r) => r.area === 'Leribe' && r.temperature === '19'))
check('saved set cleared when all included', window.localStorage.getItem('csis_products.stationgrid.morning.temperature_table') === null)

// Header toggle: exclude all, then include all
toggle(w.querySelector('[data-stationgrid-toggle-all]'), false)
check('header untick excludes all', w.querySelectorAll('[data-stationgrid-include]:checked').length === 0 && grid.getStationGridValues(w).length === 0)
w.querySelector('[data-stationgrid-action="include-all"]').click()
check('"Include all stations" restores all', w.querySelectorAll('[data-stationgrid-include]:checked').length === 13)

// Keyboard: Enter moves down same column, skipping excluded; never submits
toggle(rowOf(w, 'Moshoeshoe I').querySelector('[data-stationgrid-include]'), false)
cell(w, 'Maseru', 'temperature').focus()
let ev = key(cell(w, 'Maseru', 'temperature'), 'Enter')
check('Enter prevented (no form submit)', ev.defaultPrevented)
check('Enter skips excluded station', document.activeElement === cell(w, 'Mafeteng', 'temperature'), document.activeElement?.closest('tr')?.dataset.station)
key(document.activeElement, 'ArrowDown')
check('ArrowDown moves to next station', document.activeElement === cell(w, 'Mohale’s Hoek', 'temperature'))
key(document.activeElement, 'Enter', { shiftKey: true })
check('Shift+Enter moves back', document.activeElement === cell(w, 'Mafeteng', 'temperature'))
key(document.activeElement, 'ArrowUp')
check('ArrowUp skips excluded back to Maseru', document.activeElement === cell(w, 'Maseru', 'temperature'))

// Clear values
w.querySelector('[data-stationgrid-action="clear"]').click()
check('Clear values empties grid', grid.getStationGridValues(w).length === 0 && w.querySelector('[data-stationgrid-action="clear"]').disabled)

// Saved station set restored on next open
const again = mount(morningField, 'morning')
check('next open restores saved exclusions', rowOf(again.wrapper, 'Moshoeshoe I').classList.contains('is-excluded') && !rowOf(again.wrapper, 'Maseru').classList.contains('is-excluded'))
const otherProduct = mount({ ...morningField }, 'two_day_other')
check('saved set is per product', !rowOf(otherProduct.wrapper, 'Moshoeshoe I').classList.contains('is-excluded'))

// ---------------- Two-day (four columns) ----------------
window.localStorage.clear()
const twoField = { name: 'temperature_table', label: 'Expected temperatures by area', type: 'twodaytemperaturetable', required: true, areaOptions }
;({ wrapper: w } = mount(twoField, 'two_day'))
const ths = Array.from(w.querySelectorAll('thead th')).map((t) => t.textContent.trim())
check('two-day header groups Today/Tomorrow', ths.includes('Today (°C)') && ths.includes('Tomorrow (°C)') && ths.filter((t) => t === 'Max').length === 2, ths.join(' | '))
check('two-day: 4 inputs per station', rowOf(w, 'Maseru').querySelectorAll('[data-stationgrid-input]').length === 4)

const fill = (s, vals) => ['max_this_afternoon', 'min_tonight', 'max_tomorrow', 'min_tomorrow'].forEach((k, i) => type(cell(w, s, k), vals[i]))
fill('Maseru', ['25', '9', '26', '10'])
type(cell(w, 'Mokhotlong', 'max_this_afternoon'), '14')
check('partial row: missing not flagged while typing', !cell(w, 'Mokhotlong', 'min_tonight').classList.contains('is-missing'))
rowOf(w, 'Mokhotlong').querySelector('[data-key="max_this_afternoon"]').dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: cell(w, 'Maseru', 'max_this_afternoon') }))
check('partial row: missing flagged after leaving row', cell(w, 'Mokhotlong', 'min_tonight').classList.contains('is-missing') && rowOf(w, 'Mokhotlong').classList.contains('has-row-error'))
check('partial row error names station', grid.validateStationGridValue(twoField, grid.getStationGridValues(w)) === 'Mokhotlong: enter all four temperatures or leave the row blank.', grid.validateStationGridValue(twoField, grid.getStationGridValues(w)))
fill('Mokhotlong', ['14', '-4', '15', '-3'])
check('completed row unflagged', !rowOf(w, 'Mokhotlong').classList.contains('has-row-error'))
check('two-day values valid', grid.validateStationGridValue(twoField, grid.getStationGridValues(w)) === '')
check('two-day: 2 rows submitted in order', grid.getStationGridValues(w).map((r) => r.area).join(',') === 'Maseru,Mokhotlong')
cell(w, 'Maseru', 'min_tonight').focus()
key(cell(w, 'Maseru', 'min_tonight'), 'Enter')
check('two-day Enter stays in same column', document.activeElement === cell(w, 'Moshoeshoe I', 'min_tonight'))

// Submit path: flagMissing on refresh
type(cell(w, 'Berea', 'max_tomorrow'), '20')
grid.refreshStationGrid(w, { flagMissing: true })
check('submit refresh flags missing cells immediately', cell(w, 'Berea', 'min_tomorrow').classList.contains('is-missing'))

// XSS safety: station names are escaped
const evil = mount({ ...morningField, areaOptions: [{ label: 'x', value: '<img src=x onerror=alert(1)>' }] }, 'xss')
check('station names are HTML-escaped', evil.wrapper.querySelector('img') === null)

console.log(`\n${pass} passed, ${fail} failed`)
process.exit(fail === 0 ? 0 : 1)
