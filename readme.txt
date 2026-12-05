=== Insurance Panda: Car Insurance Minimums by State ===
Contributors: insurancepanda
Tags: insurance, car insurance, auto insurance, table, block
Requires at least: 6.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the minimum car insurance each U.S. state requires, as a table of all states or a card for one state. Data included, no outside calls.

== Description ==

Insurance agents, driving schools, credit unions and personal finance writers get asked the same question all the time: what car insurance does my state require? This plugin answers it on your site with a block or a shortcode.

**What it shows**

* The minimum liability limits for all 50 states and Washington, D.C., written both ways: 25/50/25 and $25,000 / $50,000 / $25,000.
* Other coverage a state requires, such as personal injury protection (PIP), uninsured motorist coverage or medical payments.
* Whether the state uses an at-fault, no-fault or choice no-fault system.
* Optional links to the official state source for each row.
* Optionally, the year each state's current limits took effect. Washington's date from 1980.

**Two ways to display it**

* A table of every state, or only the states you pick.
* A card for a single state, for city and state landing pages.

**How current is the data**

The data ships inside the plugin, so your pages load nothing from another server. Liability limits come from the [Insurance Panda open dataset of U.S. auto insurance requirements](https://github.com/insurance-panda/us-auto-insurance-data), and the other required coverages were checked against each state's insurance department, motor vehicle agency or statute on December 2, 2026. When a state changes its law, the new numbers arrive in a plugin update.

For a plain-English walkthrough of every state, see the [state-by-state auto insurance requirements guide](https://www.insurancepanda.com/4662/state-by-state-auto-insurance-requirements/). Guides for each state are in the [Insurance Panda state guides](https://www.insurancepanda.com/state-guide/).

**Privacy**

The plugin makes no external requests, sets no cookies and collects no data about your visitors.

**Shortcodes**

* `[state_car_insurance_minimums]` shows all 50 states and D.C.
* `[state_car_insurance_minimums states="TX,OK,LA" sources="yes"]` shows chosen states with links to official sources.
* `[state_car_insurance_minimum state="TX"]` shows a card for one state. Add `heading="h2"` to change the heading level.
* Add `since="yes"` to either shortcode to show the year the state's current limits took effect.

General information only. This is not legal or insurance advice.

== Installation ==

1. Install the plugin from the Plugins screen, or upload the folder to `/wp-content/plugins/`.
2. Activate it.
3. Add the "State Car Insurance Minimums" block to a page, or paste a shortcode.

Settings are under Settings > Car Insurance Minimums.

== Frequently Asked Questions ==

= Where does the data come from? =

From an open dataset published by Insurance Panda, with an official state source for every state. You can turn on links to those sources with `sources="yes"` or the block toggle.

= Does the plugin add a credit link to my site? =

No. A small "Data: Insurance Panda" line is available under Settings > Car Insurance Minimums, and it is off unless you turn it on.

= Does it load anything from another server? =

No. The data file, stylesheet and script are all inside the plugin.

= What happens when a state changes its minimum? =

The numbers are updated in the next plugin release. The date the data was last checked is shown under every table and card.

= What does "In force since" mean? =

It is the year a state's current minimum liability limits took effect. Turn it on with `since="yes"` or the block toggle. For a few states the exact year is not confirmed from an official source, and the plugin says so.

= Can I restyle the table? =

Yes. The markup uses plain classes that start with `uscim-`, and the stylesheet is short. Add your own CSS in the Customizer or your theme.

= New Hampshire and Florida look different. Why? =

New Hampshire does not require most drivers to buy insurance, so its limits apply when a policy is bought. Florida requires property damage liability and personal injury protection, but not bodily injury liability for most drivers.

== Screenshots ==

1. The table of all states, with links to official sources turned on.
2. A card for one state.
3. The block settings in the editor, with the new "In force since" toggle.

== Changelog ==

= 1.1.0 =
* New: an optional "In force since" column in the table and line on the card, showing the year each state's current liability limits took effect. Turn it on with `since="yes"` or the block toggle. It is off by default, so existing pages do not change.
* Data version 2026.6.0.
* The optional credit link, which is still off by default, now points to the Insurance Panda home page.

= 1.0.0 =
* First release. Data version 2026.5.1, checked December 2, 2026.

== Upgrade Notice ==

= 1.1.0 =
Adds an optional "In force since" column. Nothing changes on your pages unless you turn it on.

= 1.0.0 =
First release.
