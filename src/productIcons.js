// Product family icons, shared by the New menu entries and the product forms
// so each form carries the icon of the menu entry it was opened from. They
// follow the Nextcloud file-type style: a coloured page with a folded corner
// and a single white glyph naming the product family.
const PRODUCT_PAGE_PATH = 'M6 2h8.5L20 7.5V20a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z'
const PRODUCT_PAGE_FOLD = '<path d="M14.5 2v4a1.5 1.5 0 0 0 1.5 1.5h4z" fill="#fff" fill-opacity=".45"/>'
const productIcon = (color, glyph) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
	<path d="${PRODUCT_PAGE_PATH}" fill="${color}"/>${PRODUCT_PAGE_FOLD}${glyph}
</svg>`

// Weather: sun behind a cloud.
export const WEATHER_MENU_ICON = productIcon(
	'#0082c9',
	`
	<circle cx="9.3" cy="11.8" r="2.2" fill="#ffd23f"/>
	<g fill="#fff"><rect x="7.5" y="15" width="9.6" height="3.6" rx="1.8"/><circle cx="10.6" cy="15.3" r="2.1"/><circle cx="13.7" cy="14.4" r="2.8"/></g>`,
)

// Agromet: a sprout growing from the ground.
export const AGROMET_MENU_ICON = productIcon(
	'#2f9e44',
	`
	<g fill="#fff"><path d="M12 15.6c0-2.5-1.7-3.9-4.2-3.9 0 2.5 1.7 3.9 4.2 3.9z"/><path d="M12 13.6c0-2.5 1.7-3.9 4.2-3.9 0 2.5-1.7 3.9-4.2 3.9z"/></g>
	<path d="M12 19v-5.6M8.6 19h6.8" stroke="#fff" stroke-width="1.6" stroke-linecap="round" fill="none"/>`,
)

// Climate: a thermometer with a scale.
export const CLIMATE_MENU_ICON = productIcon(
	'#e8590c',
	`
	<path d="M9.6 15.2v-4.8a1.4 1.4 0 0 1 2.8 0v4.8a2.6 2.6 0 1 1-2.8 0z" fill="#fff"/>
	<circle cx="11" cy="17.4" r="1.2" fill="#e8590c"/>
	<path d="M11 17v-4.4" stroke="#e8590c" stroke-width="1.1" stroke-linecap="round"/>
	<path d="M14.2 11h1.8M14.2 13.2h1.8M14.2 15.4h1.1" stroke="#fff" stroke-width="1.2" stroke-linecap="round"/>`,
)

// Product family (definition.category) -> icon.
export const PRODUCT_CATEGORY_ICONS = {
	weather: WEATHER_MENU_ICON,
	agromet: AGROMET_MENU_ICON,
	climate: CLIMATE_MENU_ICON,
}
