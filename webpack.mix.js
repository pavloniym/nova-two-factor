const mix = require('laravel-mix')
const tailwindcss = require('tailwindcss')

require('./nova.mix')

mix
  .setPublicPath('dist')
  .alias({ '~': __dirname + '/resources/js' })
  .ts('resources/js/tool.ts', 'js', { transpileOnly: true })
  .vue({ version: 3 })
  .postCss('resources/sass/tool.css', 'css', [tailwindcss('tailwind.config.js')])
  .nova('pavloniym/nova-two-factor')
