=== Karasuno Project Manager ===
Contributors: Karasuno Team
Tags: project management, kanban, task management, elementor, cloud storage
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 2.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A modern, self-hosted project and task management plugin for WordPress built with React, TypeScript, and PHP OOP architecture.

== Description ==

Karasuno Project Manager is a full-featured project management plugin designed for teams and freelancers. It offers an intuitive Kanban board interface, frontend portal shortcodes, time tracking, custom fields, cloud storage integrations, and full Shamsi Jalali date support.

= Features =
* High-performance Drag & Drop Kanban boards (`@dnd-kit`).
* Frontend Portal shortcodes: `[karasuno_board]`, `[karasuno_dashboard]`, `[karasuno_my_tasks]`.
* Custom Elementor Widgets for seamless layout design.
* Cloud Storage: AWS S3, Cloudflare R2, DigitalOcean Spaces, Backblaze B2.
* Native Shamsi Jalali date formatting.
* Time tracking with live ticking timer and CSV export.
* Dark & Light mode support.
* FluentCRM and FluentForms automation integrations.

== Installation ==

1. Upload `karasuno-project-manager` directory to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Access 'Karasuno PM' from your WordPress admin menu.

== Frequently Asked Questions ==

= Is this plugin translation ready? =
Yes, Karasuno Project Manager comes with full i18n support and included Persian (fa_IR) translations.

= Can I embed boards on frontend pages? =
Yes, simply use the shortcode `[karasuno_board id="1"]` on any page or post.

== Changelog ==

= 2.3.0 =
* Security authorization checks on private board endpoints.
* Fixed React rendering in portal app.
* Full-height viewport fit and deep-linking support.
* Enforced Shamsi Jalali dates across all components.

= 2.0.0 =
* Initial release of the decoupled React + PHP OOP rewrite.
