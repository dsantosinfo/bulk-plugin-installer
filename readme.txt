=== Bulk Plugin Installer ===
Contributors: dsantosinfo
Tags: plugins, bulk install, developer tools, migration, productivity
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Install multiple WordPress plugins at once using drag & drop. Perfect for developers and agencies.

== Description ==

Bulk Plugin Installer allows you to upload and install multiple WordPress plugins in one go.

WordPress only allows installing one plugin at a time. This plugin removes that limitation and saves valuable time during site setup.

Perfect for:
- Developers
- Agencies
- Freelancers
- WordPress power users

== Features ==

✔ Drag & drop multiple plugin ZIP files
✔ Batch installation with queue processing
✔ Optional auto-activation after install
✔ Real-time installation status
✔ Detailed installation log
✔ Upload progress indicator
✔ Quick access button on Plugins page
✔ Secure and WordPress.org compliant

== Why this plugin? ==

Setting up a new WordPress site often requires installing many plugins manually. This repetitive task wastes time and breaks workflow.

Bulk Plugin Installer streamlines the process and boosts productivity.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/` or install via the WordPress plugin directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to **Tools → Bulk Plugin Installer** or click **Bulk Install** on the Plugins page.
4. Drag and drop your plugin ZIP files.
5. Click **Install Plugins**.

== Frequently Asked Questions ==

= Can I activate plugins automatically? =
Yes. There is an option to auto-activate plugins after installation.

= Is this plugin safe? =
Yes. It uses WordPress core APIs and follows WordPress.org security guidelines.

= Does it work on shared hosting? =
Yes. The installation runs in a queue to avoid timeouts.

= What happens if a plugin is already installed? =
The plugin will detect it and skip the installation, optionally activating it if the auto-activate option is enabled.

= Is there a limit on how many plugins I can install at once? =
By default, the limit is 50 plugins per batch. This can be adjusted by developers if needed.

== Screenshots ==

1. Drag & drop upload area
2. Installation queue
3. Installation log
4. Bulk Install button on Plugins page

== Changelog ==

= 1.0.3 =
* Added visual upload progress indicator with percentage
* Added "Bulk Install" button on Plugins page for quick access
* Improved upload feedback with file count display

= 1.0.2 =
* Fixed fatal error with WP_Upgrader_Skin class loading
* Moved BPI_Skin to separate file for proper loading

= 1.0.1 =
* Fixed class loading order issue

= 1.0.0 =
* Initial release
* Bulk plugin upload via drag & drop
* Queue installation system
* Auto-activation option
* Real-time status and logs
* Full WordPress.org security compliance

== Upgrade Notice ==

= 1.0.3 =
New features: upload progress indicator and quick access button on Plugins page.

= 1.0.0 =
Initial release.
