# WordPress Plugin Boilerplate Tutorial with Examples
## **THIS IS A TUTORIAL WITH EXAMPLES**
## Now you can install the plugin, I will implement all functionality.

This is a tutorial plugin with examples. I created some tutorials to help with my work and I thought, I would share this to help others.

More will come... ;)

LAST CHANGE: 2026-11-17

> **Requires the [Exopite Simple Options Framework](https://github.com/JoeSz/Exopite-Simple-Options-Framework) plugin** for the options page and the metabox examples. Install and activate it first (the plugin header has `Requires Plugins: exopite-simple-options`, so WordPress 6.5+ will not activate this plugin without it). The framework is no longer bundled in this plugin.<br />
> Documentation of the framework: https://joesz.github.io/Exopite-Simple-Options-Framework/

---

> A standardized, organized, object-oriented foundation for building high-quality WordPress Plugins.

---

Get the WordPress Plugin Boilerplate from here: https://github.com/DevinVinson/WordPress-Plugin-Boilerplate <br />
Github link for the WordPress Plugin Boilerplate Generator: https://github.com/Tmeister/wppb-gen-site <br />
Generate your personalized plugin: [Plugin Boilerplate Generator](https://wppb.me/)

## Tutorial and example code for:
* How to register a **custom post types** (e.g.: tests) with **taxonomies** and **capabilities**
* How to register a **metabox** for a custom post type (e.g.: tests)
* How to register a metabox for a custom post type with `Exopite Simple Options Framework` (https://github.com/JoeSz/Exopite-Simple-Options-Framework) (e.g.: tests)
* How to get a custom post type (e.g.: customers) **archive template** from plugin folder
* How to add/remove/reorder/sort **custom** post type **list columns** in **admin area** (e.g.: test)
* How to add admin an **options page** to plugin
* How to add an admin options page to plugin with `Exopite Simple Options Framework`
* How to register **shortcodes** in plugin
* How to **access plugins** and it's **methods** later from **inside** and **outside** of the plugin (e.g.: from theme or template file) with use of <b>Singleton class</b>
* How to **access plugin** and it's **methods** later from **outside** of the plugin (e.g.: from theme or template file) with use of <b>global</b>
* How to **access plugin methods** from **inside** of the plugin (e.g.: from admin, from public)
* How to **register, update** and **use custom** datebase **tables**
* Added **custom `get_template_part`** to load (single) template from plugin folder<br />
(`class-gamajo-template-loader.php` from https://github.com/GaryJones/Gamajo-Template-Loader and<br />
`class-custom-template-loader.php`)
* Added template engine to plugin <br />
(`class-exopite-template.php` https://gist.github.com/JoeSz/3e27ee4230b8ce842ac4989016a38caa)
* Register any external php file in permalinks
* Register **AJAX callback** (also JavaScript code)
* Register **POST callback**
* **Export CSV**
* Add **custom updater** for your plugin with `YahnisElsts - Plugin Update Checker` (https://github.com/YahnisElsts/plugin-update-checker)
* Or **updates from the GitHub releases** of your plugin, without an update server (private repositories with a token, a GitHub Action creates the releases)
* Handle AJAX/POST callback (e.g.:)<br />
  * check nonce,
  * insert post and post meta,
  * upload file and add to meta and/or WordPress Media
* Run code on plugin upgrade
* Register a **REST endpoint**
* Keep plugin instances for later use with a **plugin registry** (`plugin_registry.php`: add, get, has, list_keys)

Check out the `/plugin-name/tutorials/`.


### Example Plugins, Plugins I have created with the Boilerplate

#### You could take a look, how you can implement some functions.

* [Exopite-Multifilter-Multi-Sorter](https://github.com/JoeSz/Exopite-Multifilter-Multi-Sorter-WordPress-Plugin) - Working with shortcodes and AJAX
* [Exopite-Notificator](https://github.com/JoeSz/Exopite-Notificator-WordPress-Plugin) - Working with hooks for comments, posts, user profile, authenticate, etc. in WordPress.
* [Exopite-Combiner-and-Minifier-WordPress-Plugin](https://github.com/JoeSz/Exopite-Combiner-and-Minifier-WordPress-Plugin) - Working with output buffering and DOM manipulation with PHP DOMDocument.
* [Exopite-SEO-Core](https://github.com/JoeSz/Exopite-SEO-Core) - Working with several SEO related WordPress hooks.
* [Exopite-Lazy-Load-XT](https://github.com/JoeSz/Exopite-Lazy-Load-XT-WordPress-Plugin) - Working with output buffering as well as content manipulation (like thumbnails, etc.) in WordPress.

## Contents

The WordPress Plugin Boilerplate includes the following files:

* `.gitignore` - Used to exclude certain files from the repository.
* `CHANGELOG.md` - The list of changes to the core project.
* `README.md` - The file that you’re currently reading.
* A `plugin-name` directory that contains the source code - a fully executable WordPress plugin.

## Features

* The Boilerplate is based on the [Plugin API](http://codex.wordpress.org/Plugin_API), [Coding Standards](http://codex.wordpress.org/WordPress_Coding_Standards), and [Documentation Standards](https://make.wordpress.org/core/handbook/best-practices/inline-documentation-standards/php/).
* All classes, functions, and variables are documented so that you know what you need to change.
* The Boilerplate uses a strict file organization scheme that corresponds both to the WordPress Plugin Repository structure, and that makes it easy to organize the files that compose the plugin.
* The project includes a `.pot` file as a starting point for internationalization.

## Installation

1. Install and activate the [Exopite Simple Options Framework](https://github.com/JoeSz/Exopite-Simple-Options-Framework) plugin (copy its `exopite-simple-options` folder to `wp-content/plugins/`).
2. Copy the `plugin-name` folder to `wp-content/plugins/` and activate "Plugin Name".

The active plugin adds some working examples: an options page and a metabox made with the framework, a custom post type `test` with own list columns, and an admin notice after an update. The other topics (shortcodes, AJAX and POST callbacks, REST endpoint, custom tables ...) are code examples in `plugin-name/tutorials/` to copy into your plugin. You will want to rename the folder and the classes inside of it to fit your needs, and delete the tutorials you do not use.

Without the framework plugin the options page and the metabox are not added; administrators see a notice with a link to the framework.

## Tutorial files

You may delete, what you don't use, on production

Tutorial files

* `tutorials/access_plugin_admin_public_methodes_from_inside.php`
* `tutorials/access_plugin_and_its_methodes_later_from_outside_of_plugin_with_global.php`
* `tutorials/access_plugin_and_its_metohs_inside_and_outside_of_plugin_with_singleton_class.php`
* `tutorials/add_custom_get-template-part_to_load_template_from_plugin.php`
* `tutorials/add_remove_reorder_sort_custom_post_type_list_columns_in_admin_area.php`
* `tutorials/add_templater_engine_to_plugin.php`
* `tutorials/app_option_page_for_plugin.php`
* `tutorials/app_option_page_for_plugin_with_options_framework.php`
* `tutorials/custom_post_types.php`
* `tutorials/custom_updater_for_plugin.php`
* `tutorials/github_updater_for_plugin.php` (with `includes/class-plugin-name-github-updater.php`, `includes/class-plugin-name-github-token.php` and the example Action `tutorials/github-release-workflow.yml`)
* `tutorials/export_csv.php`
* `tutorials/get_custom_post_type_archive_template_from_plugin.php`
* `tutorials/handling_POST_request.php`
* `tutorials/meta_box_for_custom_post_type.php`
* `tutorials/meta_box_for_custom_post_type_with_options_framework.php`
* `tutorials/register_ajax_callback.php`
* `tutorials/register_an_external_php_file_in_permalinks.php`
* `tutorials/register_a_shortcode_in_plugin.php`
* `tutorials/register_and_use_custom_tables_in_datebase.php`
* `tutorials/register_post_callback_without_ajax.php`
* `tutorials/register_rest_endpoint.php`
* `tutorials/run_code_on_plugin_upgrade_and_admin_notice.php`

Plugin registry

* `plugin_registry.php` - saves plugin instances for later use (also from other plugins and themes)

Template File Loaders in Plugins

Template file loaders like this are used in a lot of large-scale plugins in order to provide greater flexibility and better control for advanced users that want to tailor a plugin’s output more to their specific needs.

Source: https://github.com/pippinsplugins/pw-sample-template-loader-plugin
Tutorial: https://pippinsplugins.com/template-file-loaders-plugins/

* `includes/libraries/class-gamajo-template-loader.php`
* `includes/libraries/class-custom-template-loader.php`
* `includes/libraries/class-exopite-template.php`
* `templates/partial.html`
* `templates/archive-custom-post-type.php`
* `templates/content-custom-post-type.php`

Helper classes (without the options framework)

* `includes/libraries/class-exopite-meta-boxes.php` - simple metabox field creator (content, hidden, text, gallery ...)
* `includes/libraries/class-exopite-post-types.php` - register custom post types and taxonomies

## WordPress.org Preparation

The original launch of this version of the boilerplate included the folder structure needed for using your plugin on WordPress.org. That folder structure has been moved to its own repo here: https://github.com/DevinVinson/Plugin-Directory-Boilerplate

## Recommended Tools

### i18n Tools

The WordPress Plugin Boilerplate uses a variable to store the text domain used when internationalizing strings throughout the Boilerplate. To take advantage of this method, there are tools that are recommended for providing correct, translatable files:

* [Easy PO](http://www.eazypo.ca/)
* [Poedit](http://www.poedit.net/)
* [makepot](http://i18n.svn.wordpress.org/tools/trunk/)
* [i18n](https://github.com/grappler/i18n)

Any of the above tools should provide you with the proper tooling to internationalize the plugin.

## License

The WordPress Plugin Boilerplate is licensed under the GPL v3 or later.

> This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License, version 2, as published by the Free Software Foundation.

> This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

> You should have received a copy of the GNU General Public License along with this program; if not, write to the Free Software Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA 02110-1301 USA

A copy of the license is included in the root of the plugin’s directory. The file is named `LICENSE`.

## Important Notes

### Licensing

The WordPress Plugin Boilerplate is licensed under the GPL v2 or later; however, if you opt to use third-party code that is not compatible with v2, then you may need to switch to using code that is GPL v3 compatible.

For reference, [here's a discussion](http://make.wordpress.org/themes/2013/03/04/licensing-note-apache-and-gpl/) that covers the Apache 2.0 License used by [Bootstrap](http://twitter.github.io/bootstrap/).

### Includes

Note that if you include your own classes, or third-party libraries, there are three locations in which said files may go:

* `plugin-name/includes` is where functionality shared between the admin area and the public-facing parts of the site reside
* `plugin-name/admin` is for all admin-specific functionality
* `plugin-name/public` is for all public-facing functionality

Note that previous versions of the Boilerplate did not include `Plugin_Name_Loader` but this class is used to register all filters and actions with WordPress.

The example code provided shows how to register your hooks with the Loader class.

### What About Other Features?

The previous version of the WordPress Plugin Boilerplate included support for a number of different projects such as the [GitHub Updater](https://github.com/afragen/github-updater).

These tools are not part of the core of this Boilerplate, as I see them as being additions, forks, or other contributions to the Boilerplate.

The same is true of using tools like Grunt, Composer, etc. These are all fantastic tools, but not everyone uses them. In order to  keep the core Boilerplate as light as possible, these features have been removed and will be introduced in other editions, and will be listed and maintained on the project homepage.

# Credits

The WordPress Plugin Boilerplate was started in 2011 by [Tom McFarlin](http://twitter.com/tommcfarlin/) and has since included a number of great contributions. In March of 2015 the project was handed over by Tom to Devin Vinson.

The current version of the Boilerplate was developed in conjunction with [Josh Eaton](https://twitter.com/jjeaton), [Ulrich Pogson](https://twitter.com/grapplerulrich), and [Brad Vincent](https://twitter.com/themergency).

The homepage is based on a design as provided by [HTML5Up](http://html5up.net), the Boilerplate logo was designed by Rob McCaskill of [BungaWeb](http://bungaweb.com), and the site `favicon` was created by [Mickey Kay](https://twitter.com/McGuive7).

## Documentation, FAQs, and More

If you’re interested in writing any documentation or creating tutorials please [let me know](http://devinvinson.com/contact/) .

CHANGELOG
---------

= 2026-12-10 =
* Add an alternative to the custom updater: updates from the GitHub releases of the plugin (`tutorials/github_updater_for_plugin.php`, commented block in `plugin-name.php`), GitHub token for private repositories, example GitHub Action that creates the releases. The Plugin Update Checker example stays.

= 2026-11-17 =
* Use the Exopite Simple Options Framework plugin (`Requires Plugins: exopite-simple-options`) instead of a bundled copy; notice with a link to the framework if it is missing
* Update the options page and metabox tutorials for the framework plugin

= 2026-10-07 / 2025-06-06 =
* Plugin registry: add `list_keys()` and some optimizations
* Fix typos

= 2023-07-24 =
* Add tutorial: register a REST endpoint

= 2021 =
* Add a simple admin notice after a plugin update
* Simple metabox field creator: field classes, full width without title, callback for content fields, multiple select (Chosen), styles and checks
* Add info for a plugin options page under a custom post type
* Add some constants, update the AJAX and custom table tutorials, fix typos in file names and comments

= 2020-09-16 to 2020-11-27 =
* Add textarea example field, comments
* Simple metabox field creator: WebP images, fix missing post id
* Create the options on `admin_menu` instead of `init` (#30)
* Add SUPPORT/UPDATES/CONTRIBUTIONS

= 2020-07-02 =
* Add tutorial: How to access plugin and it's methods later from inside and outside of the plugin (e.g.: from theme or template file) with a Singleton class

= 2019-05-27 =
* Update Exopite Simple Options Framework

= 2019-04-10 =
* Add gallery to death simple metabox field creator

= 2018-09-30 =
* Add tutorial: run code on plugin upgrade with admin notice
* Add sort to custom post type list columns in admin area
* Add tutorial to plugin: add, remove, reorder and sort custom post type list columns in admin area

= 2018-09-25 =
* Update Exopite Simple Options Framework
* Add tutorial: Export CSV

= 2018-08-29 =
* Add tutorial: How to access plugin and it's methods later from outside of the plugin (e.g.: from theme or template file)
* Add tutorial: Custom updater for your plugin
* Add tutorial: How to register, update and use custom database tables

= 1.0.2 =
* Add tutorial

= 1.0.1 =
* Add shortcode hooks. More: https://github.com/DevinVinson/WordPress-Plugin-Boilerplate/issues/262

= 1.0.0 =
* Initial release

SUPPORT/UPDATES/CONTRIBUTIONS
-----------------------------

If you use my program(s), I would **greatly appreciate it if you kindly give me some suggestions/feedback**. If you solve some issue or fix some bugs or add a new feature, please share with me or make a pull request. (But I don't have to agree with you or necessarily follow your advice.)<br/>
**Before open an issue** please read the readme (if any :) ), use google and your brain to try to solve the issue by yourself. After all, Github is for developers.<br/>
My **updates will be irregular**, because if the current stage of the program fulfills all of my needs or I do not encounter any bugs, then I have nothing to do.<br/>
**I provide no support.** I wrote these programs for myself. For fun. For free. In my free time. It does not have to work for everyone. However, that does not mean that I do not want to help.<br/>
I've always tested my codes very hard, but it's impossible to test all possible scenarios. Most of the problem could be solved by a simple google search in a matter of minutes. I do the same thing if I download and use a plugin and I run into some errors/bugs.
