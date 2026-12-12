=== OGD Login Guard ===
Contributors: ogrodutit
Tags: login security, limit login attempts, brute force, login log, security
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

OGD Login Guard – Login Security & Protection. Slow down password guessing with per-address login limits and a lockout, and keep a record of every sign-in attempt.

== Description ==

The WordPress login page accepts unlimited password guesses, and scripts know it. OGD Login Guard puts a simple, honest limit in front of it: each address gets a small number of failed attempts, and after that sign-in from that address pauses for a while. Real people who mistype a password are barely affected; guessing scripts are stopped cold.

**What it does**

* Counts failed sign-ins per IP address and pauses sign-in for that address once your limit is reached (default: 5 attempts, then a 30-minute pause)
* Both numbers are yours to set on a plain settings page
* Anyone locked out sees a clear message saying how long the pause lasts
* A successful sign-in clears the counter for that address
* Records every attempt in a login log: username, IP address, result and time, with paging and a clear-log button in wp-admin

No accounts, no cloud service, no data leaves your site. The counters live in WordPress transients and the log in your own database.

== Installation ==

1. Upload the `ogd-login-guard` folder to `/wp-content/plugins/`, or install the zip through Plugins → Add New → Upload.
2. Activate OGD Login Guard.
3. Open Login Guard in the admin menu to adjust the attempt limit or pause length, if you want anything other than 5 attempts and 30 minutes.

== Frequently Asked Questions ==

= Can I lock myself out? =

Only from the address you are signing in from, and only after the full run of failed attempts. The pause ends on its own after the minutes you set, and signing in successfully from another address or network works as normal.

= Does this block an address forever? =

No. The pause is temporary, and a successful sign-in clears the counter completely.

= Does it work with custom login pages? =

Yes. OGD Login Guard watches the WordPress authentication itself, not one particular form, so attempts are counted wherever the sign-in happens.

== Changelog ==

= 1.0.4 =
* Added: copyright line in the plugin header.

= 1.0.3 =
* New: the login log can be searched by username or IP address, shows 15 entries per page, and search and paging now work without a page reload.

= 1.0.2 =
* Fix: the settings success message was hidden because the notice call filtered it out; saving settings now really shows "Settings saved."

= 1.0.1 =
* Fix: saving settings now shows a success message, and invalid values show a message naming the field and the value saved instead; clearing the login log now shows an error message when the database delete fails.

= 1.0.0 =
* First release: per-address failed-attempt limits, timed lockout with a clear message, login log with paging and clear log, settings for attempts and pause length.
