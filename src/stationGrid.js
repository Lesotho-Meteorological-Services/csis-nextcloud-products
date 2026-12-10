/**
 * Station grid (E-08): every station is listed at once, in the LMS default order,
 * so forecasters capture all temperatures in one pass instead of adding rows.
 *
 * - Each station has an "include" checkbox; the header checkbox includes or excludes all.
 * - Excluded stations keep their typed values (re-including restores them) but are never submitted.
 * - Included stations left blank are skipped, so they never create empty rows in the document.
 * - The excluded set is remembered per product in localStorage ("saved station set").
 * - Enter / ArrowDown move to the same column in the next included station; Shift+Enter / ArrowUp go back.
 */

const STORAGE_PREFIX = 'csis_products.stationgrid.'

export const STATION_GRID_TYPES = new Set(['temperaturetable', 'twodaytemperaturetable'])

const TEMPERATURE_MIN = -10
const TEMPERATURE_MAX = 50

const COLUMN_SETS = {
	temperaturetable: [{ key: 'temperature', label: 'Max (°C)', title: 'Expected maximum temperature' }],
	twodaytemperaturetable: [
		{ key: 'max_this_afternoon', label: 'Max', group: 'Today', title: 'Maximum this afternoon' },
		{ key: 'min_tonight', label: 'Min', group: 'Today', title: 'Minimum tonight' },
		{ key: 'max_tomorrow', label: 'Max', group: 'Tomorrow', title: 'Maximum tomorrow' },
		{ key: 'min_tomorrow', label: 'Min', group: 'Tomorrow', title: 'Minimum tomorrow' },
	],
}

function escapeHtml(value) {
	return String(value ?? '')
		.replaceAll('&', '&amp;')
		.replaceAll('<', '&lt;')
		.replaceAll('>', '&gt;')
		.replaceAll('"', '&quot;')
		.replaceAll("'", '&#039;')
}

function getColumns(type) {
	return COLUMN_SETS[type] || COLUMN_SETS.temperaturetable
}

function getStations(field) {
	return (Array.isArray(field.areaOptions) ? field.areaOptions : [])
		.map((option) => String(option?.value ?? '').trim())
		.filter((value) => value !== '')
}

// Accepts the typographic minus (−) and en dash that forecasters may paste from documents.
function cellValue(input) {
	return String(input?.value ?? '')
		.trim()
		.replace(/^[\u2212\u2013]/, '-')
}

function isNumericTemperature(value) {
	if (!/^-?\d+(\.\d+)?$/.test(value)) {
		return false
	}
	const numeric = Number(value)
	return Number.isFinite(numeric) && numeric >= TEMPERATURE_MIN && numeric <= TEMPERATURE_MAX
}

function createHeaderMarkup(columns) {
	const hasGroups = columns.some((column) => column.group)
	const toggleCell = `
		<th scope="col" class="csis-stations__col-check" ${hasGroups ? 'rowspan="2"' : ''}>
			<input type="checkbox" class="csis-stations__checkbox" data-stationgrid-toggle-all aria-label="Include all stations">
		</th>
		<th scope="col" class="csis-stations__col-station" ${hasGroups ? 'rowspan="2"' : ''}>Station</th>
	`

	if (!hasGroups) {
		return `<tr>${toggleCell}${columns
			.map(
				(column) => `
			<th scope="col" class="csis-stations__col-value" title="${escapeHtml(column.title)}">${escapeHtml(column.label)}</th>
		`,
			)
			.join('')}</tr>`
	}

	const groups = []
	for (const column of columns) {
		const last = groups[groups.length - 1]
		if (last && last.name === column.group) {
			last.span++
		} else {
			groups.push({ name: column.group, span: 1 })
		}
	}

	return `
		<tr>
			${toggleCell}
			${groups.map((group) => `<th scope="colgroup" colspan="${group.span}" class="csis-stations__col-group">${escapeHtml(group.name)} (°C)</th>`).join('')}
		</tr>
		<tr>
			${columns
				.map(
					(column) => `
				<th scope="col" class="csis-stations__col-value" title="${escapeHtml(column.title)}">${escapeHtml(column.label)}</th>
			`,
				)
				.join('')}
		</tr>
	`
}

function createRowMarkup(station, index, columns) {
	const inputId = (key) => `csis-station-${index}-${key}`
	return `
		<tr class="csis-stations__row" data-stationgrid-row data-station="${escapeHtml(station)}">
			<td class="csis-stations__col-check">
				<input
					type="checkbox"
					class="csis-stations__checkbox"
					data-stationgrid-include
					checked
					aria-label="Include ${escapeHtml(station)}"
				>
			</td>
			<th scope="row" class="csis-stations__col-station">
				<label for="${inputId(columns[0].key)}">${escapeHtml(station)}</label>
			</th>
			${columns
				.map(
					(column) => `
				<td class="csis-stations__col-value">
					<input
						id="${inputId(column.key)}"
						type="text"
						inputmode="numeric"
						autocomplete="off"
						maxlength="5"
						class="csis-stations__input"
						data-stationgrid-input
						data-key="${escapeHtml(column.key)}"
						aria-label="${escapeHtml(station)}: ${escapeHtml(column.title)} (°C)"
					>
				</td>
			`,
				)
				.join('')}
		</tr>
	`
}

export function createStationGridMarkup(field, { fieldClasses, requiredMarker, helpText }) {
	const columns = getColumns(field.type)
	const stations = getStations(field)

	return `
		<fieldset
			class="${fieldClasses.join(' ')} csis-product-form__fieldset"
			data-field="${escapeHtml(field.name)}"
			data-stationgrid-field="${escapeHtml(field.name)}"
			data-stationgrid-type="${escapeHtml(field.type)}"
		>
			<legend class="csis-product-form__label">${escapeHtml(field.label)} ${requiredMarker}</legend>
			<div class="csis-stations">
				<div class="csis-stations__toolbar">
					<p class="csis-stations__summary" data-stationgrid-summary aria-live="polite"></p>
					<div class="csis-stations__toolbar-actions">
						<button type="button" class="csis-stations__link" data-stationgrid-action="include-all" hidden>Include all stations</button>
						<button type="button" class="csis-stations__link" data-stationgrid-action="clear" disabled>Clear values</button>
					</div>
				</div>
				<div class="csis-stations__scroll">
					<table class="csis-stations__table csis-stations__table--${columns.length > 1 ? 'multi' : 'single'}">
						<thead>${createHeaderMarkup(columns)}</thead>
						<tbody>${stations.map((station, index) => createRowMarkup(station, index, columns)).join('')}</tbody>
					</table>
				</div>
			</div>
			${helpText}
			<p class="csis-product-form__error" hidden></p>
		</fieldset>
	`
}

function getRows(wrapper) {
	return Array.from(wrapper.querySelectorAll('[data-stationgrid-row]'))
}

function readRow(row) {
	const values = {}
	for (const input of row.querySelectorAll('[data-stationgrid-input]')) {
		values[input.dataset.key] = cellValue(input)
	}
	return values
}

function isIncluded(row) {
	return row.querySelector('[data-stationgrid-include]')?.checked === true
}

/**
 * Submitted value: only included stations with at least one value, in station order.
 */
export function getStationGridValues(wrapper) {
	const columns = getColumns(wrapper.dataset.stationgridType)
	return getRows(wrapper)
		.filter(isIncluded)
		.map((row) => ({ area: row.dataset.station, ...readRow(row) }))
		.filter((row) => columns.some((column) => row[column.key] !== ''))
}

/**
 * Returns an error message for the field value, or '' when valid.
 */
export function validateStationGridValue(field, value) {
	const columns = getColumns(field.type)
	const rows = Array.isArray(value) ? value : []
	if (rows.length === 0) {
		return field.required ? 'Enter temperatures for at least one station.' : ''
	}

	for (const row of rows) {
		for (const column of columns) {
			const cell = String(row?.[column.key] ?? '')
			if (cell === '') {
				return `${row.area}: enter all ${columns.length > 1 ? 'four temperatures' : 'values'} or leave the row blank.`
			}
			if (!isNumericTemperature(cell)) {
				return `${row.area}: ${column.title.toLowerCase()} must be a number from ${TEMPERATURE_MIN} to ${TEMPERATURE_MAX}°C.`
			}
		}
	}

	return ''
}

function storageKey(wrapper) {
	return `${STORAGE_PREFIX}${wrapper.dataset.productType || 'product'}.${wrapper.dataset.stationgridField}`
}

function loadExcluded(wrapper) {
	try {
		const parsed = JSON.parse(window.localStorage.getItem(storageKey(wrapper)) || '[]')
		return new Set(Array.isArray(parsed) ? parsed.map(String) : [])
	} catch (error) {
		return new Set()
	}
}

function saveExcluded(wrapper) {
	const excluded = getRows(wrapper)
		.filter((row) => !isIncluded(row))
		.map((row) => row.dataset.station)
	try {
		if (excluded.length === 0) {
			window.localStorage.removeItem(storageKey(wrapper))
		} else {
			window.localStorage.setItem(storageKey(wrapper), JSON.stringify(excluded))
		}
	} catch (error) {
		// Storage unavailable (private mode, quota): the station set just isn't remembered.
	}
}

function setRowIncluded(row, included) {
	const checkbox = row.querySelector('[data-stationgrid-include]')
	if (checkbox) {
		checkbox.checked = included
	}
	row.classList.toggle('is-excluded', !included)
	for (const input of row.querySelectorAll('[data-stationgrid-input]')) {
		input.disabled = !included
		input.tabIndex = included ? 0 : -1
	}
}

/**
 * Marks invalid cells. Missing cells in a partly filled row are only flagged once the row
 * has lost focus (or on submit), so they don't turn red while the user is still typing across it.
 */
function refreshRowState(row, { flagMissing }) {
	const included = isIncluded(row)
	const inputs = Array.from(row.querySelectorAll('[data-stationgrid-input]'))
	const anyFilled = inputs.some((input) => cellValue(input) !== '')
	let rowHasError = false

	for (const input of inputs) {
		const value = cellValue(input)
		const invalid = included && value !== '' && !isNumericTemperature(value)
		const missing = included && anyFilled && value === '' && (flagMissing || input.classList.contains('is-missing'))
		input.classList.toggle('is-invalid', invalid)
		input.classList.toggle('is-missing', missing)
		input.setAttribute('aria-invalid', String(invalid || missing))
		rowHasError = rowHasError || invalid || missing
	}

	row.classList.toggle('has-row-error', rowHasError)
	row.classList.toggle('is-filled', included && anyFilled)
}

export function refreshStationGrid(wrapper, { flagMissing = false } = {}) {
	const rows = getRows(wrapper)
	for (const row of rows) {
		refreshRowState(row, { flagMissing })
	}

	const included = rows.filter(isIncluded)
	const filled = included.filter((row) => row.classList.contains('is-filled'))
	const excludedCount = rows.length - included.length

	const summary = wrapper.querySelector('[data-stationgrid-summary]')
	if (summary) {
		summary.innerHTML =
			`<strong>${filled.length}</strong> of ${included.length} station${included.length === 1 ? '' : 's'} filled` +
			(excludedCount > 0 ? ` <span class="csis-stations__summary-muted">· ${excludedCount} excluded</span>` : '')
	}

	const toggleAll = wrapper.querySelector('[data-stationgrid-toggle-all]')
	if (toggleAll) {
		toggleAll.checked = included.length === rows.length && rows.length > 0
		toggleAll.indeterminate = included.length > 0 && included.length < rows.length
		toggleAll.setAttribute('aria-label', toggleAll.checked ? 'Exclude all stations' : 'Include all stations')
	}

	const includeAll = wrapper.querySelector('[data-stationgrid-action="include-all"]')
	if (includeAll) {
		includeAll.hidden = excludedCount === 0
	}

	const clear = wrapper.querySelector('[data-stationgrid-action="clear"]')
	if (clear) {
		clear.disabled = !Array.from(wrapper.querySelectorAll('[data-stationgrid-input]')).some(
			(input) => input.value.trim() !== '',
		)
	}
}

function focusSibling(wrapper, input, direction) {
	const key = input.dataset.key
	const rows = getRows(wrapper).filter(isIncluded)
	const currentIndex = rows.indexOf(input.closest('[data-stationgrid-row]'))
	const target = rows[currentIndex + direction]?.querySelector(
		`[data-stationgrid-input][data-key="${CSS.escape(key)}"]`,
	)
	if (target instanceof HTMLInputElement) {
		target.focus()
		target.select()
		return true
	}
	return false
}

function notifyChange(wrapper) {
	// Lets the form re-run validation and progress, like any other field edit.
	wrapper.dispatchEvent(new Event('input', { bubbles: true }))
}

export function initializeStationGridFields(overlay, productType) {
	for (const wrapper of overlay.querySelectorAll('[data-stationgrid-field]')) {
		wrapper.dataset.productType = productType || ''
		const excluded = loadExcluded(wrapper)
		for (const row of getRows(wrapper)) {
			setRowIncluded(row, !excluded.has(row.dataset.station))
		}
		refreshStationGrid(wrapper)

		wrapper.addEventListener('change', (event) => {
			const target = event.target
			if (target.matches('[data-stationgrid-toggle-all]')) {
				const includeAll = target.checked
				for (const row of getRows(wrapper)) {
					setRowIncluded(row, includeAll)
				}
			} else if (target.matches('[data-stationgrid-include]')) {
				setRowIncluded(target.closest('[data-stationgrid-row]'), target.checked)
			} else {
				return
			}
			saveExcluded(wrapper)
			refreshStationGrid(wrapper)
			notifyChange(wrapper)
		})

		wrapper.addEventListener('input', (event) => {
			if (event.target.matches('[data-stationgrid-input]')) {
				refreshStationGrid(wrapper)
			}
		})

		wrapper.addEventListener('click', (event) => {
			const action = event.target.closest('[data-stationgrid-action]')?.dataset.stationgridAction
			if (action === 'include-all') {
				for (const row of getRows(wrapper)) {
					setRowIncluded(row, true)
				}
				saveExcluded(wrapper)
			} else if (action === 'clear') {
				for (const input of wrapper.querySelectorAll('[data-stationgrid-input]')) {
					input.value = ''
					input.classList.remove('is-missing')
				}
				wrapper.querySelector('[data-stationgrid-row]:not(.is-excluded) [data-stationgrid-input]')?.focus()
			} else {
				return
			}
			refreshStationGrid(wrapper)
			notifyChange(wrapper)
		})

		wrapper.addEventListener('keydown', (event) => {
			const input = event.target
			if (!(input instanceof HTMLInputElement) || !input.matches('[data-stationgrid-input]')) {
				return
			}

			if (event.key === 'Enter') {
				// Never submit the whole form from a grid cell.
				event.preventDefault()
				focusSibling(wrapper, input, event.shiftKey ? -1 : 1)
			} else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
				if (focusSibling(wrapper, input, event.key === 'ArrowDown' ? 1 : -1)) {
					event.preventDefault()
				}
			}
		})

		// Flag missing cells in a partly filled row once focus leaves that row.
		wrapper.addEventListener('focusout', (event) => {
			const row = event.target.closest?.('[data-stationgrid-row]')
			if (!row || row.contains(event.relatedTarget)) {
				return
			}
			refreshRowState(row, { flagMissing: true })
		})
	}
}
