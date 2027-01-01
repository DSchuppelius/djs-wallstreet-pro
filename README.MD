# DJS-Wallstreet-Pro

![Theme](screenshot.png)


## Developing

- **Contributors:** DSchuppelius
- **Version:** 3.94.1
- **Requires at least:** 6.3
- **Tested up to:** 7.2
- **Requires PHP:** 8.0
- **Requires MySQL:** 5.0
- **License:** GNU General Public License v3 or later
- **License URI:** http://www.gnu.org/licenses/gpl.html


## Development

The styles are built with [Tailwind CSS 4](https://tailwindcss.com) and [daisyUI 5](https://daisyui.com).
The compiled stylesheet `assets/dist/theme.css` and the minified scripts `assets/dist/*.min.js` are part of the repository, so the server needs no Node.js. With `SCRIPT_DEBUG` WordPress loads the readable scripts from `assets/js` instead.

```bash
npm install      # once
npm run build    # src/css/* -> assets/dist/theme.css + tiles.css + solutions.css + guides.css + media.css + editor.css + print.css, assets/js/*.js -> assets/dist/*.min.js
npm run watch    # rebuild on every change
npm run check    # script syntax, version numbers, assets/dist up to date, tests/ (also runs in CI)
```

Static analysis of the PHP code (PHPStan, level 5, checked against the oldest supported PHP version) needs Composer and the DJS plugins next to the theme, the way they sit in a WordPress installation (`wp-content/plugins/djs-wallstreet-pro-core`, `-post-types`, `-extensions`, `-angularjs`). The theme itself needs no Composer; `vendor/` is not part of the repository.

```bash
composer install # once
composer stan    # phpstan.neon.dist (also runs in CI)
```

- `src/css/theme.css` – entry point: Tailwind, daisyUI themes (wallstreet-dark / wallstreet-light), imports
- `src/css/tokens.css` – Customizer values (colors, radii, logo sizes) mapped to design tokens
- `theme_setup_data.php` – the default of every theme option (`wallstreet_pro_options`). The Customizer brings no defaults of its own: `djs_customizer_setup_defaults()` (`functions/customizer/customizer.php`) fills them in from this setup and the setups of the DJS plugins, so it shows what the site uses while nothing is saved. Logo and fixed header theme mods: `djs_theme_mod_defaults()`. `tests/customizer-defaults.test.php` checks both
- `src/css/layout.css`, `components.css`, `sections.css`, `content.css` – theme styles
- `src/css/plugins.css` – styles for plugin markup (unlayered on purpose), `compat.css` – Bootstrap 3 classes in stored content
- `src/css/blocks.css` – WordPress blocks since 6.9 (accordion, details, tabs, math, icon, playlist) and the Button block (the theme's glossy button from glass.css) in the theme's look, unlayered like plugins.css because the core block and layout CSS is unlayered
- `src/css/accent.css` – accent styles (Customizer: Theme style > Accent style): alternatives to the classic left edge and the line with bar and diamond; every rule starts with an `.accent-` class, the list of styles is in `functions/theme/accent_style.php`
- `src/css/tiles.css` – tile styles (Customizer: Theme style > Tile style): how the cards of the toolbox and databox are built in the layout "Hub"; built to its own file (`assets/dist/tiles.css`), which only an overview with a tile style other than "Classic" links. Every rule contains `.tool-tiles`; the list of styles and what they calculate (mosaic sizes, symbols, the figures of the styles with a shape of their own) is in `functions/theme/tile_style.php`
- `src/css/guides.css` – overview and guides (route, workbench, checklist to print), built to its own file (`assets/dist/guides.css`) in the same way
- `src/css/media.css` – overview (shelf, evening programme, catalog, recordings) and entries of the media library, built to its own file (`assets/dist/media.css`) in the same way
- `src/css/catalog.css` – what "Errors & Solutions", "Guides" and the media library have in common (filter buttons, hits, boxes, code blocks), imported by all three
- `src/css/solutions.css` – overview and entries of "Errors & Solutions", built to its own file (`assets/dist/solutions.css`), which only these pages and search results with an entry link
- `theme.json` – what the block editor offers: the theme palette ("Theme: Primary" follows the Customizer link color, `functions/theme/theme_colors.php`), font sizes and spacing on the theme's scale, the shadows Glass and Tile, the outline style of the Button block and the flat buttons of other blocks (e.g. file download). WordPress's own presets are switched off; their classes are still printed for stored content. `tests/theme-json.test.mjs` checks it
- `assets/js/theme.js` – navigation, sticky header, search, display settings, page fader, soft page transition, parallax, tabs
- `assets/js/header-fit.js` – collapses what does not fit into its row: the header menu behind the menu button when it does not fit next to the logo (at 60 % of its width) and the tools, and the symbols of external services in the top bar behind one button (a pop-over with their names) when they do not fit next to the contact details; printed inline right after the header, before the first paint. `tools/nav-compact.mjs` (part of `build:css`) puts every rule of `@media (width >= 70rem)` under `html:not(.nav-compact)` and repeats the rules of `@media (width < 70rem)` for `html.nav-compact`, so the collapsed header uses the narrow-screen rules without a second copy in the sources
- `assets/js/tools.js` (toolbox: filter, favourites, hub, table tools), `assets/js/solutions.js` (errors and solutions: search field, event log), `assets/js/guides.js` (guides: ticks, values, views, tools within a step), `assets/js/media.js` (media library: cover, programme, filters, recordings, marks), `assets/js/copy-code.js` (button "Copy" on command blocks), `assets/js/carousel.js`, `assets/js/lightbox.js` – loaded only where needed
- `src/css/print.css` – print view, built to its own file (`assets/dist/print.css`) and linked with `media="print"`
- `src/css/editor.css` – the block editor shows posts like the website: the same sources as theme.css plus the editor canvas, built to `assets/dist/editor.css`; `tools/editor-css.mjs` then moves every rule for `.entry-content` to the editor's content (`.is-root-container`). `functions/scripts/editor.php` adds it to the post editor's settings (after WordPress's base styles, as on the website) and sets color scheme and content options on the editor frame

Design rules (look and identity, colors and tokens, type, spacing, building blocks, motion, accessibility, theme CSS against WordPress's unlayered CSS) are in [DESIGN.md](DESIGN.md) (German). What the theme does for accessibility, how it is checked (`tools/a11y.mjs` against a running site: axe-core, keyboard, 400 % zoom) and its known limits: [ACCESSIBILITY.md](ACCESSIBILITY.md) (German).

Header presets, blog/service/team/testimonial variants are configuration (`djs_header_preset()`, template arguments),
not separate template files.

## Description

A Premium multi colored Business Blog theme for WordPress that supports Primary menu's, Primary sidebar, Four widgets area at the footer region etc. 
It has a perfect design that's great for any Business/Firms Blogs who wants a new look for their site. Three page templates Home, Blog and Contact Page. 
Theme supports featured slider managed from Theme Option Panel.

- **Base Theme Wallstreet-Pro (Old)**
    - **Homepage Url:** http://webriti.com/demo/wp/wallstreet/
    - **Author:**
        - Priyanshu Mittal
        - Hari Maliya
        - Shahid Mansuri
        - Vibhor Purandare
- **Theme DJS-Wallstreet-Pro (This Theme)**
    - **Homepage Url:** https://github.com/DSchuppelius/djs-wallstreet-pro/
    - **Author:**
        - Daniel Jörg Schuppelius

### About

DJS-Wallstreet-Pro a theme for business, consultancy firms etc. Initial created by Webriti and continued by Daniel Jörg Schuppelius (Base Author URI: http://webriti.com) (Author URI: http://schuppelius.org). 

The CSS, HTML5 and design is released under GPL:
http://www.opensource.org/licenses/gpl-license.php

Feel free to use as you please. I would be very pleased if you could keep the Auther-link in the footer. Thanks and enjoy.

Wallstreet supports Custom Menu, Widgets and the following extra features:

 - Pre-installed menu and content colors
 - Custom Background
 - Loading animation between pages (Customizer > Global options > Loading animation): its own logo, also an
   animated SVG, one per color scheme if needed, and its own width; empty, it shows the logo of the website
 - Parallax-Features (Background and some Site-Elements)
 - Cookie Accept for external IFRAMEs (if you load plugin "DJS-Wallstreet-Pro Extensions")
 - Diffrent Post-Typs (if you load plugin "DJS-Wallstreet-Pro Post-Types")
    - Portfolio
    - Client
    - Partner
    - Services (Post-Types 1.36.0 or newer: an image background per card, the colour behind images with
      transparent parts such as a logo; `--service-image-bg` on the card, used by all six styles)
    - Slider (Homepage)
    - Team
    - Testimonial
 - Diffrent Post-Formats for Blogging
    - Aside
    - Audio
    - Chat
    - Gallery
    - Image
    - Quote
    - Status
    - Video
 - Diffrent Shortcodes (if you load plugin "DJS-Wallstreet-Pro Extensions")
    - ZDF-Mediathek [zdf url="mediathek_url"]description[/zdf] o. [zdf src="direct_src"]description[/zdf] o. [zdf media_id="mediaID"]description[/zdf]
    - DIV Shortcode for code that is otherwise manipulated by WordPress
    - PAYPAL Donationbutton
    - AGE for dynamic Timespans [age begin="12.12.2012"] [age date=true begin="12.12.2012" end="now"]
    - And so on, the old codes are still there (but some of them are buggy)
 - Responsive
 - Custom sidebars
 - Support for post thumbnails
 - Similar posts feature
 - 4 widgetized areas in the footer
 - Customise Front Page 
 - Custom footer
 - Support for GoogleFonts (not recommended in Germany)
 - Local fonts installed and available in customizer with a GoogleFont remover (check your code (plugins/css?))
    - Anonymous Pro
    - Atkinson Hyperlegible Next
    - Dancing Script
    - El Messiri
    - Fira Sans
    - Geist
    - IBM Plex Sans
    - Manrope
    - Montserrat
    - Open Sans Condensed
    - Overlock
    - Roboto (default)
    - Rubik
    - Saira
    - Space Grotesk
    - Sulphur Point
 - Translation Ready 
 

## Basic Setup of the Theme

Fresh installation!

1. Upload the DJS-Wallstreet-Pro Theme folder to your wp-content/themes folder.
2. Activate the theme from the WP Dashboard.
3. Done!

### Images

All images in DJS-Wallstreet-Pro are licensed under the terms of the GNU GPL.

### Top Navigation Menu

Default the page-links start from the left! Use the Menus function in Dashboard/Appearance to rearrange the buttons and build your own Custom-menu. DO NOT USE LONG PAGE NAMES, Maximum 14 letters/numbers incl. spaces!
Read more here: http://codex.wordpress.org/WordPress_Menu_User_Guide

### Page Templates

Contact Page Tempalte: Create a page as you do in WordPress and select the page template with the name 'Contact'

### Front Page Added with the theme

It has header(logo + menus), Home Featured Image, services, recent comments widgets and footer.

### Comments: keeping automated spam out

Customizer > General settings > "Keep automated comments out" (default: on). Comments sent by
programs are rejected before WordPress stores them, so they reach neither the database nor a spam
filter such as Akismet. Two checks, no captcha, no cookie, no external service: a trap field people
do not see, and a key in a hidden field that a script fills in once somebody uses the form. The key
depends on post and website, not on time - cached pages work. Only the comment form is checked and
only for visitors who are not logged in; pingbacks, the REST API and other plugins' comments are
left alone. Visitors without JavaScript cannot comment. Rules: `DJS_Comment_Guard`
(`tests/comment-guard.test.php`). Filters `djs_comment_guard_enabled`, `djs_comment_guard_reject`,
action `djs_comment_guard_rejected`. Rejected comments are counted (total, per reason, per day for
the last 30 days; option `djs_comment_guard_stats`): the figure is shown above the list of comments
in the backend and under "At a glance" on the dashboard.

### AI agents: llms.txt, ARD manifest, WebMCP

Customizer > General settings > "Help AI agents use the website" (default: on; always off on a
website hidden from search engines). The theme then answers three addresses itself - per website of
a network, without files and without rewrite rules - and marks its forms as tools:

- `/llms.txt` - overview in Markdown ([llmstxt.org](https://llmstxt.org/)): title, summary, main
  menu, latest posts, toolbox and databox areas, feed, sitemap
- `/.well-known/ard.json` - manifest ([Agentic Resource Discovery](https://agenticresourcediscovery.org/spec/)
  v0.91), linked as `rel="ard"`. Its one entry is the guide for agents at
  `/.well-known/agent-skills/site-guide/SKILL.md`. The website runs no MCP server and no agent, so
  none is listed
- WebMCP, declarative: search, comment and contact form carry `toolname` and `tooldescription`.
  Only the search may be submitted by an agent; comments and messages are sent by the visitor
- WebMCP, imperative: `assets/js/agent.js` registers `find_content`, `find_tool` and
  `get_site_overview` (read only). It is loaded only where the browser offers `document.modelContext`

Names, descriptions and inputs of the tools are data (`functions/theme/agent-tools.json`; a tool
there needs its function in `agent.js`), the documents are built by `DJS_Agent_Discovery`
(`tests/agent-discovery.test.php`). Texts for agents are English and not translated. Filters:
`djs_agent_discovery_enabled`, `djs_agent_sections`, `djs_agent_endpoints`, `djs_agent_tools`,
`djs_agent_ard_entries`, `djs_agent_document`. WebMCP and ARD are proposals that still change -
Chrome offers WebMCP as an origin trial; without it the attributes and the script do nothing.

### Media library

Content type of DJS-Wallstreet-Pro Post-Types (1.30.0 or newer): videos and recordings presented on the website.
Running time, channel, deadline and whether a video still exists come from DJS-Wallstreet-Pro Extensions (1.28.0 or
newer). The theme announces `add_theme_support("djs-media")` and renders overview and entry
(`functions/theme/media.php`, `template-parts/media/`). Without the plugin nothing changes. How to fill it:
`docs/MEDIATHEK.md` in the plugin.

- **Overview:** three views (`?view=`) - "Shelf" (one board per topic, every video a spine: the longer, the thicker;
  a click shows its cover below the board), "Tonight" (videos that fit into the time at hand, a different proposal
  every day) and "Catalog" (list with search, running time, topic, channel; the choice is part of the address).
  Recordings have a page of their own, several can play at once
- **Kinds** (Post-Types 1.31.0 or newer), each with its own page and look: shows (the overview), film tips (wall of
  posters), own videos (film strip), music (crates of records, one on the turntable), sounds (pads to tap)
- **Collections:** every crate of playlists, group of film tips and topic of sounds has its own page (`?area=<slug>`),
  linked from its name, the breadcrumbs and the entries in it. A topic shared with shows keeps its part on the page of the
  kind (`/mediathek/geraeusche/?area=<slug>`). A collection of playlists shows every one with its sleeve;
  the card in front is as wide as it takes to fill all rows (`djs_media_wall_spans()`, `template-parts/media/collection.php`)
- **Quotes** from films and series have a board of their own on the page of the sounds: search, choice of film, random
  quote, a display that shows what is playing, 24 at a time (12 on a phone). One plays at a time
  (`template-parts/media/quotes.php`)
- **Colour and dial:** the colour of a video stands for its channel or series (`djs_media_ink()`, filter
  `djs_media_inks`), the dial for its running time, once around is an hour. There are no preview images of the
  providers - they would come from their servers. The player of a video loads after consent, as everywhere
- **Vanished videos** leave shelf, programme and catalog. The shelf keeps a gap with their number, the catalog lists them
  on request, their pages say so and suggest others
- **Saved and watched** stay in the browser of the visitor (`localStorage`, `djs-media`), per domain and in every
  language the same. The key disappears with the last mark. Every kind can be saved; saved things carry a yellow ribbon,
  "Saved" above an overview leaves only them (`?keep=1`, no gaps either), the bar of kinds shows how many there are
- **Support section (donations)** below overview and entry, by default with music and own videos only: shows, films and
  quotes belong to others (option `support_on_media`: `none`, `own`, `all`). Every kind has its own sentence, music its
  own text field; the turntable links to the section (`functions/theme/support.php`, filter `djs_support_shown` with
  place and kind)
- Entries also appear in the suggestions of the header search, in search results, `/llms.txt`, the main menu and with
  their own share image. Filters: `djs_media_default_view`, `djs_media_suggest_scope`
- Without JavaScript shelf, posters and records link to the pages of the entries, all quotes are listed, the catalog filters by topic, and every recording has
  its page with a player

Tests: `tests/media.test.php` (views, facts, boards, columns, collections), `tests/media-tools.test.mjs` (marks,
programme, search, filters, quotes, full rows), `tests/support.test.php` (support section)

### Guides

Content type of DJS-Wallstreet-Pro Post-Types (1.29.0 or newer): an instruction to tick off. The plugin reads
the steps from the subheadings of the content, the theme announces `add_theme_support("djs-guides")` and
renders overview and guide (`functions/theme/guides.php`, `template-parts/guide/`). Without the plugin
nothing changes. How to write a guide: `docs/RATGEBER.md` in the plugin.

- **Guide:** three views (`?view=`) - "Route" (all steps along a line), "Workbench" (one large step at a
  time, for the phone next to the work) and "Checklist to print" (one sheet with boxes, fields and a QR code
  back to the page, `functions/theme/class-qr-code.php`, no service involved). Route and workbench are the same
  markup, switching does not reload the page. A tool of the toolbox unfolds within its step; its embedding
  is loaded only then
- **Ticks and values** stay in the browser of the visitor (`localStorage`, `djs-guide:<site>:<post>`),
  written only when somebody ticks or enters something. Both are valid in every language and on the printed
  sheet
- **Overview:** started guides first ("Continue where you left off", only those of the same domain - a browser
  cannot read what another domain stored), below it all guides by area, one dot per step
- Guides also appear in the suggestions of the header search, in search results, `/llms.txt`, the main menu and
  with their own share image. Filters: `djs_guide_default_view`, `djs_guide_suggest_scope`
- Without JavaScript all steps, links to the tools and the printable sheet remain

**Shared parts of these content types** (`functions/theme/class-catalog-pages.php`, `functions/theme/catalog.php`,
`template-parts/catalog/`): areas, titles, canonical, breadcrumbs, suggestions, sitemap, outline for agents. A
further content type with a directory is one more configuration of `DJS_Catalog_Pages`.

Tests: `tests/guides.test.php` (steps, views, lists), `tests/guide-state.test.mjs` (ticks and values),
`tests/qr-code.test.php` (compared with another implementation)

### Errors & Solutions

The content type comes from the plugin DJS-Wallstreet-Pro Post-Types (1.28.0 or newer): error
message, code, cause, short solution and steps, on request from all websites of a network. The theme
announces `add_theme_support("djs-solutions")` and renders overview and entry
(`functions/theme/solutions.php`, `template-parts/solution/`). Without the plugin nothing changes.

- **Two views of the overview:** "Search field" (the default: paste a message, the matching entry is
  on top, below it all entries by system) and "Event log" (list on the left, cause and short solution
  on the right, filter by system). The plugin's settings choose the default, visitors switch with
  `?view=search` and `?view=log`; the canonical address names neither. Both come from the server and
  work without JavaScript: the event log is a list of links, the search field is not shown then
- **The search runs in the browser.** Messages often contain computer and user names - what somebody
  pastes is not sent anywhere. A code in the text wins (`0x709` finds `0x00000709`,
  `Event-ID: 4012` finds `Ereignis 4012`), otherwise the share of matching words decides. No entry for
  a known kind of code: a link to the lookup tool of the toolbox (`djs_solution_lookups` in the plugin)
- **Entry:** full width, no side column. On top pairs of panels of equal height: message with its codes,
  short solution, cause, facts. Below them the steps (the content), what to watch out for, the origin,
  matching tools and the way to help. What an entry does not have leaves no gap. Every `<pre>` gets a
  copy button. Jetpack's related posts are left out where the page itself lists more entries
- Entries appear in the suggestions of the header search, in the search results, in `/llms.txt` and
  with their own share image. Filters: `djs_solution_default_view`, `djs_solution_card_limit`
  (entries per system card, 4), `djs_solution_suggest_scope`

Tests: `tests/solution-search.test.mjs` (search), `tests/solutions.test.php` (entry, views, data)

### security.txt: where to report security problems

Customizer > General settings > "Publish security.txt" (default: on). The theme answers
`/.well-known/security.txt` ([RFC 9116](https://www.rfc-editor.org/rfc/rfc9116)) itself - per
website of a network, with its own details, without files and without rewrite rules. `/security.txt`
redirects there (301). The file needs a contact, taken in this order:

1. "Contact for security reports" in the same section: e-mail address, `https://` address or
   `tel:` number, several separated by spaces
2. otherwise the e-mail address of Customizer > "Profile (company or person)"
3. otherwise the first published page with the template "Contact Us", if the website runs on https
4. in a network, a website that has none of these uses the contact of the main site, found the same
   way - the websites of a network are usually run by the same people

Without a contact there is no file (404) rather than an invalid one. WordPress does not redirect a
404 under `/.well-known/` or at `/security.txt` to a post with a similar name. The administrator's address
is never used by itself - it is not public. `Expires` is 180 days ahead and moves with the day,
`Preferred-Languages` lists the languages of the website (DJS-Wallstreet-Pro Multilingual) and
English, `Canonical` is only written on https. Only the website at the root of a host has the file:
a website in a subfolder of a network leaves the address to the main site. A real file in the
document root is served by the web server first and wins. Rules: `DJS_Security_Txt`
(`tests/security-txt.test.php`). Filters: `djs_security_txt_enabled`, `djs_security_txt_contacts`,
`djs_security_txt` (all fields, also `policy`, `acknowledgments`, `hiring`, `encryption`).

### Developer console: a greeting

Customizer > General settings > "Developer console" (default: on, style "Terminal"). People who open
the developer tools on the website read a greeting in the console, in the theme color: name and
tagline of the website, a text ("Nice to see you looking under the hood.", translated; an own text in
the same section) and links to the source code of the theme (`Theme URI`), `security.txt`, the
contact page and `/llms.txt` - each only if it exists. Logged-in users also read a warning not to
paste any code that someone sent them (self-XSS). Five styles: a terminal window, a glass plate, a
banner with a curved lower edge, a button with an icon field, and the logo of the website.

The theme only prints the data before `theme.js` (`window.djsConsole`) - no file, no request.
`theme.js` writes the greeting when the browser is idle, only in the top window (not in embedded
tools) and in the Customizer preview. Whether `security.txt` has a contact and which page is the
contact page is remembered per website for 12 hours; saving the theme settings or changing a page
forgets it. Rules: `DJS_Console_Greeting` (`tests/console-greeting.test.php`), look: `consoleGreeting`
in `assets/js/theme.js` (`tests/console-greeting.test.mjs`). Filters: `djs_console_greeting_enabled`,
`djs_console_greeting_links`, `djs_console_greeting` (all data).

### AI training: refused, search and AI search welcome

Customizer > General settings > "Refuse the training of AI models" (default: on). The theme states it
in every form that is read, per website of a network, without files and without rewrite rules:

- `robots.txt`: `User-agent: __usage_ai-training` with `Disallow: /` - the shared token for all
  providers ([draft](https://datatracker.ietf.org/doc/draft-kelley-aipref-training-preference-signal/)),
  announced by Anthropic, Google, Microsoft and OpenAI in October 2026. Until it is honored
  everywhere, the crawlers and tokens that collect training data are listed by name
  (`functions/theme/ai-training-crawlers.json`). `Content-Signal: search=yes, ai-input=yes,
  ai-train=no` says what stays allowed
- [TDMRep](https://www.w3.org/community/reports/tdmrep/CG-FINAL-tdmrep-20240510/):
  `/.well-known/tdmrep.json`, `/tdm-policy.json`, two headers and two `<meta>` tags on every page
- a line in `/llms.txt`

Search engines, AI search and fetches on behalf of a person (OAI-SearchBot, ChatGPT-User,
Claude-SearchBot, PerplexityBot, ...) are not restricted. One side effect: Google ties training and
the use as a source in Gemini Apps to the same token (`Google-Extended`). Google Search is not
affected. Whoever wants to stay in Gemini removes the name with the filter `djs_ai_training_crawlers`
and allows it in `robots.txt`.

A real `robots.txt` in the root directory wins over WordPress - the Customizer says so. Rules:
`DJS_AI_Training`, `DJS_Robots_Txt` (`tests/ai-training.test.php`). Filters:
`djs_ai_training_refused`, `djs_ai_training_crawlers`.

### Crawlers of SEO tools: kept out

Customizer > General settings > "Keep crawlers of SEO tools out" (default: on). `robots.txt` forbids
the crawlers of Semrush and SE Ranking (`functions/theme/seo-crawlers.json`). They read the whole
website for databases that competitors use as well; search engines are not affected. Switch it off if
you work with these tools yourself. Filters: `djs_seo_crawlers_refused`, `djs_seo_crawlers` (names).

### Crawlers that ignore robots.txt: trap and server rules

Customizer > General settings > "Trap for programs that ignore robots.txt" (default: on).
`robots.txt` forbids `/djs-index/` in every group. Two days later - crawlers may cache the file - every
page gets a link to it that people do not see (`hidden`, a different address on each page). Whoever
follows it gets a 403 and an entry in the access log. The theme itself blocks nobody and stores no
addresses; pages from a cache never reach it anyway. If `robots.txt` does not come from WordPress,
there is no link.

The blocking is done by the web server: `server/` holds filters and jails for fail2ban (trap, too many
pages per minute, too many pages per hour), an installer that only observes at first, and
`djs-known-crawler`, which exempts search engines by their published addresses, and `log-report.py`,
which tells visitors from programs in the access log. Guide (German):
`server/README.md`. Rules: `DJS_Crawler_Trap` (`tests/crawler-trap.test.php`, also the filters;
`tests/server-install.test.mjs`). Filter `djs_crawler_trap_enabled`, action `djs_crawler_trap_hit`.

The `.htaccess` of the theme keeps `.git`, `tests`, `tools`, `server` and the package files out of
reach. nginx does not read it, see `server/README.md`.

### Profile: who is behind the website

Customizer > "Profile (company or person)". The details are entered once and shown twice:

- as structured data (JSON-LD, schema.org) in the `<head>` of the home page - type by the chosen
  kind, only what is filled in, `@id` `<home>#profile`
- as the home page section `profile` (heading, picture, text, optionally address, phone and email,
  a button to a page with more) - enable and position it in the theme layout manager
  (Post-Types plugin 1.27.2 or newer)

Without a kind there is no profile. The kinds are data (`functions/theme/site-profile-types.json`;
each needs a label in `functions/customizer/childs/customizer-profile.php`), the structured data is
built by `DJS_Site_Profile` (`tests/site-profile.test.php`). Filters: `djs_site_profile`,
`djs_site_profile_schema`, `djs_site_profile_schema_enabled` - switch the output off with the last
one if an SEO plugin already describes the same company or person, otherwise it is there twice.

### Site fonts: one list, new fonts built by a script

Customizer > Typography settings > Local font > Font style offers the fonts in `functions/font/site-fonts.json`: the
stored value, the name in the Customizer and the font's stylesheet in `assets/css/fonts/`. All are
served from the theme, nothing is loaded from Google. Values saved before stay valid; an unknown
value falls back to El Messiri, as before.

Atkinson Hyperlegible Next, Fira Sans, Geist, IBM Plex Sans, Manrope, Saira and Space Grotesk are built by
`tools/site-fonts.py` (Python with fontTools, brotli and skia-pathops; how to run it is in its
header). It downloads the sources named in the list at a fixed commit, checks their SHA-256 and
writes for every weight from 300 to 700:

- a TTF with all characters, for the share image (GD reads only TTF)
- two WOFF2 files: Latin, which German and English pages need, and the rest of the font. Each
  `unicode-range` names exactly the characters of its file, so the browser loads the second one only
  when a page uses one of them
- the stylesheet with fallbacks in the font's measures for Arial and Roboto, so the text does not
  jump when the font arrives, and the block for the font in `local-families.css`

The same sources give the same files, byte for byte. IBM Plex Sans is IBM's own files, unchanged:
"Plex" is a Reserved Font Name of its licence, and a subset or an instance of a variable font is a
modified version that may not carry it. A new font: an entry with `build` in the list, run the
script. `tests/site-fonts.test.php` checks list, files and licences, `tests/font-faces.test.mjs` the
stylesheets against the characters of each font.

Headings can have a font of their own: Customizer > Typography settings > Local font > Heading font,
one of the same list. The default is "Same as the font style", and then nothing more is loaded,
nor when the chosen font is the site font. Otherwise the theme adds that font's `@font-face` rules
under the name "SiteHead" inline after the site font's stylesheet and sets `--font-heading`.
Headings h1 to h6 and the titles without a heading tag use it, in the block editor too, and so does
the title of the share image. Its Medium weight is preloaded for the banner title. Menu,
breadcrumbs, buttons and body text stay in the site font. With custom typography switched on, the
setting does nothing.

### Share images: previews for social networks

Pages without a large picture of their own - tools, toolbox and databox, the home page, archives,
posts without a featured image - showed only the 128-pixel site icon when shared, and networks drew
a small card. The theme now gives them a 1200 x 630 picture in its own look: background, veil and
colours of the colour scheme, the frame with its panel, the area with its symbol (tools) or the
category (posts), the title in the heading font, site icon, name and domain.

It replaces only a weak picture chosen by the Open Graph plugin ("OG" by iworks, or Jetpack): none,
the site icon, Jetpack's placeholder or narrower than 600 pixels. Featured images and video
thumbnails stay. Search, date and author archives keep the plugin's picture.

A picture is drawn only when a network fetches it, not for every page a search engine visits: the
page names it (`/djs-share/<page>.<language>.<checksum>.jpg`) and stores what it shows as a
transient for 90 days; the first fetch draws it with GD into `uploads/djs-share/`, later pages link
the file directly. Only descriptions stored by a page are drawn - no text can be injected through
the address. New text, colours or background give a new name; the old file of that page and
language is removed. Needs GD with FreeType and JPEG; without it nothing changes.

Image addresses on `http://` from hosts that also serve `https://` (YouTube thumbnails, Gravatar,
the website itself) are switched to `https://`.

Drawing: `DJS_Share_Image` (`tests/share-image.test.php`). The symbols are drawn without ligatures:
`MaterialIcons-Regular.codepoints` lists name and character, written from the font by
`node tools/material-icons.mjs` (`tests/material-icons.test.mjs` checks list, WOFF2, WOFF and TTF).
Filters: `djs_share_image_enabled`, `djs_share_image_context`, `djs_share_image_https_hosts`.

### Embedding tools on other websites

Below every tool, "Embed" opens a window with the code for a frame (iframe) that shows the tool on
another website: colour scheme to choose (system, light, dark), a preview and "Copy code". A small
script in the code lets the frame grow with the tool; without it, the frame stays 640 pixels high
and scrolls.

The frame shows `<tool>/embed/` (`template-parts/tool/embed.php`): instead of WordPress' card with
title and excerpt, the tool itself in the theme's frame and panel - title, calculator or table,
the "no warranty" notice and "A tool by <site>", both linking back to the tool. No header, menu,
consent or statistics: only files from WordPress, the theme and the Post-Types and AngularJS
plugins are printed, the theme script, the web app and the calculators' share bar stay out.
`assets/js/tool-embed.js` reports the height to the page around the frame in the format of
WordPress' `wp-embed.js` - WordPress sites that paste the tool's address (oEmbed) get the same
embed and start at 640 pixels.

Whether a browser shows the frame on another website is decided by the server's
`X-Frame-Options` and `Content-Security-Policy: frame-ancestors` headers. The window asks the server
and says so when embedding only works on certain websites, only on the site itself or not at all.
To allow it everywhere, drop `X-Frame-Options` for `/embed/` addresses and open `frame-ancestors`
there; every other page keeps its protection. With Apache, after the lines that set the headers
(server configuration or `.htaccess`):

```apache
<If "%{THE_REQUEST} =~ m#^[A-Z]+ /[^?\s]*/embed/?(\?\S*)? HTTP/#">
    Header unset X-Frame-Options
    Header always unset X-Frame-Options
    Header edit Content-Security-Policy "frame-ancestors [^;,]*" "frame-ancestors *"
    Header always edit Content-Security-Policy "frame-ancestors [^;,]*" "frame-ancestors *"
</If>
```

`THE_REQUEST` is the original request line: WordPress' rewrite to `index.php` makes
`REQUEST_URI` and variables from `SetEnvIf` useless here. Both header tables (with and without
`always`) are covered, and the other directives of the policy stay.

Rules: `DJS_Tool_Embed` (`tests/tool-embed.test.php`), the window in `assets/js/tools.js`
(`tests/tool-embed.test.mjs`). Filters: `djs_tool_embed_enabled`, `djs_tool_embed_asset_prefixes`,
`djs_tool_embed_dequeue`.

### Site Title and Description

Site Title and its description in not shown on home page besides this both are used above each page / post along with the search field.
    

## Support

Do you enjoy this theme? Send your ideas - issues - on the github. Thank you!


### Imagesources

