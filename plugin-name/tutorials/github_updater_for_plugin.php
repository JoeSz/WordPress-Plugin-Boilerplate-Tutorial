<?php

/*******************************************************
 * UPDATES FROM THE GITHUB RELEASES (NO UPDATE SERVER) *
 * --------------------------------------------------- *
 *******************************************************/

/*
 * An alternative to custom_updater_for_plugin.php: WordPress gets new versions of the plugin
 * from the releases of its GitHub repository. No update server, no third party library.
 *
 * Files (already in this plugin):
 * - includes/class-plugin-name-github-updater.php  asks GitHub for the latest release, adds it to
 *                                                   Plugins > Updates, installs it
 * - includes/class-plugin-name-github-token.php    GitHub token for private repositories, the row
 *                                                   with the "pencil" on the plugin list, the page
 *                                                   Settings > Exopite Updates and the notice if a
 *                                                   token is missing or does not work
 * - tutorials/github-release-workflow.yml          GitHub Action that creates the releases
 *
 * For your own plugin, replace "Plugin_Name" / "plugin_name" / "plugin-name" in both class
 * files with the prefix and slug of your plugin (every plugin brings its own copy under its own
 * name). The shared names ("exopite_github_..." options, the page "exopite-github-updates") are
 * meant to be the same in all plugins that use these classes: they share one settings page.
 */

 ///////
// FIRST

// Load the updater in the main plugin file (see the commented block "ALTERNATIVE: UPDATES FROM
// THE GITHUB RELEASES" in plugin-name.php), on the admin screens and in cron (auto-updates):
if ( ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) && ( ! defined( 'PLUGIN_NAME_UPDATE_CHECKER' ) || PLUGIN_NAME_UPDATE_CHECKER ) ) {
	require_once PLUGIN_NAME_BASE_DIR . 'includes/class-plugin-name-github-updater.php';
	$plugin_name_updater = new Plugin_Name_GitHub_Updater(
		__FILE__,                            // Full path of the main plugin file.
		PLUGIN_NAME_VERSION,                 // Installed version, same as "Version:" in the header.
		'your-github-user/your-repository',  // GitHub "owner/repository".
		'plugin-name.zip'                    // File attached to every release.
	);
	$plugin_name_updater->register();
}

// Also add to the plugin header, so a plugin with the same folder name on wordpress.org never
// replaces yours:
// * Update URI:        https://github.com/your-github-user/your-repository

 ////////
// SECOND

// Releases. A release needs:
// - the tag = the version (e.g. "20261210" or "1.2.0"; a leading "v" is fine),
// - the attached file "plugin-name.zip" with the folder "plugin-name/" inside
//   (the zip GitHub builds by itself has another folder name, so it is not used).
//
// Automatic (recommended): copy tutorials/github-release-workflow.yml to
// .github/workflows/release.yml of your repository and change SLUG, MAIN and NOTES_FILE.
// On every push it reads the version from the plugin header; if there is no release with that
// version yet, it builds the zip (git archive) and creates the release, the notes come from the
// changelog section "= <version> =" of README.txt. You only raise the version, commit and push.
//
// By hand: in the repository root
//   git archive --format=zip -o plugin-name.zip HEAD plugin-name
// then on GitHub: Releases > Draft a new release, tag = version, attach plugin-name.zip, Publish.

 ///////
// THIRD

// How often: GitHub is asked at most every 48 hours (if it does not answer, or the repository is
// private without token, again after 24 hours). To check at once:
//   wp transient delete plugin_name_github_release --network
// Switch it off on one site in wp-config.php:
//   define( 'PLUGIN_NAME_UPDATE_CHECKER', false );

 ////////
// FOURTH

// Private repository: create a fine-grained token on GitHub
// (https://github.com/settings/personal-access-tokens/new, Repository access: only your
// repository, Permissions: Contents: Read-only) and enter it
// - with the pencil in the plugin's row on Plugins, or
// - under Settings > Exopite Updates, or
// - in wp-config.php (wins over a saved token):
//     define( 'EXOPITE_GITHUB_TOKENS', array( 'your-github-user/your-repository' => 'github_pat_...' ) );
//   or one token for all plugins:
//     define( 'EXOPITE_GITHUB_TOKEN', 'github_pat_...' );
// The token is stored encrypted, never shown again and only sent to api.github.com. If it is
// missing or expired, the plugin list row turns red and a notice is shown (it can be hidden).
// The results of the checks are also in the site option "exopite_github_update_status"
// (no tokens), e.g. for a site monitor.
