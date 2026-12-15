=== Elementor Section Scheduler & Auto Cache Purge ===
Contributors: habibimroncn
Tags: elementor, scheduler, visibility, cache purge, automation
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Schedule Elementor sections and containers to show or hide by day, date, and time, with automatic cache purging whenever visibility changes.

== Description ==

**Elementor Section Scheduler & Auto Cache Purge** lets you control when any Elementor Section or Flexbox Container appears or disappears on the frontend based on:

* Days of the week (Monday through Sunday)
* Start date and end date (`YYYY-MM-DD`)
* Start time and end time (`HH:MM` in your WordPress site timezone, including overnight ranges)
* Visibility mode: **Show Section** or **Hide Section** when matched

Whenever a scheduled section transitions between shown and hidden states, the plugin automatically purges Elementor CSS/file caches, WordPress object cache, and popular caching plugins (LiteSpeed Cache, WP Rocket, WP Super Cache, W3 Total Cache, Autoptimize, and Breeze).

== Installation ==

1. Upload `elementor-section-scheduler.zip` via **Plugins > Add New > Upload Plugin** in your WordPress dashboard.
2. Activate the plugin.
3. Edit any page with Elementor, select a **Section** or **Container**, open the **Advanced** tab, and configure **Schedule & Cache Purge**.
