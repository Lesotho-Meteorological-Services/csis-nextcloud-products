const path = require('path')
const baseConfig = require('@nextcloud/webpack-vue-config/webpack.config.js')

module.exports = {
	...baseConfig,
	entry: {
		init: path.resolve(path.join('src', 'init.js')),
		// Loaded on every page; hides the OIDC button on the login screen.
		'login-screen': path.resolve(path.join('src', 'login-screen.js')),
	},
}
