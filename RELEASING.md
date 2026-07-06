# WordPress.org Release Guide

Status: v1.1.0 submitted to the plugin directory on 2026-07-06 under the
WPORG account `TM3909`. Review replies come from plugins@wordpress.org
(check spam). This file documents what to do once the plugin is accepted,
and how to ship every release after that.

## On acceptance

The approval email grants access to an SVN repository, normally:

```
https://plugins.svn.wordpress.org/wpflaremail
```

SVN is the release channel only. Day-to-day development stays in this git
repo; you copy files into SVN when publishing.

### 1. Check out the SVN repo (one time)

```bash
cd ~/server
svn co https://plugins.svn.wordpress.org/wpflaremail wpflaremail-svn
```

### 2. Copy the plugin into trunk

Copy the same file set that goes into the distribution zip. Everything the
build excludes (vendor, node_modules, .github, .wordpress-org, composer and
package files, tests, this file) must NOT go to SVN trunk.

```bash
cd ~/server/data/static/sixfoot3/wp-cloudflare-email/wpflaremail
unzip -o release-build/wpflaremail.zip -d /tmp/wpflaremail-dist
rsync -av --delete /tmp/wpflaremail-dist/wpflaremail/ ~/server/wpflaremail-svn/trunk/
```

### 3. Copy directory art and screenshots to assets

The SVN `assets/` directory is a sibling of `trunk/`, not inside it. It
feeds the plugin page on wordpress.org (icon, banner, screenshots), keyed
by filename.

```bash
cp .wordpress-org/icon-128x128.png \
   .wordpress-org/icon-256x256.png \
   .wordpress-org/banner-772x250.png \
   .wordpress-org/banner-1544x500.png \
   .wordpress-org/screenshot-1.png \
   .wordpress-org/screenshot-2.png \
   ~/server/wpflaremail-svn/assets/
```

Screenshot captions come from the `== Screenshots ==` section of
readme.txt, in order (1 = settings screen, 2 = email logs).

### 4. Tag and commit

```bash
cd ~/server/wpflaremail-svn
svn add --force trunk assets
svn cp trunk tags/1.1.0
svn ci -m "Release 1.1.0" --username TM3909
```

The directory page goes live shortly after the first commit. Verify at
https://wordpress.org/plugins/wpflaremail/ that the icon, banner,
screenshots, and readme all render correctly.

## Every release after that

1. Develop and merge in git as usual.
2. Bump the version in `wpflaremail.php` (both the header and the
   `WPFLAREMAIL_VERSION` constant) and in `readme.txt` (`Stable tag`).
   Add a changelog entry; keep the current major version plus one prior.
3. Update `Tested up to` in readme.txt when a new WordPress version ships.
4. Run Plugin Check before releasing (on a test site):
   `wp plugin check wpflaremail`. Zero errors required. The three
   "wp in name/slug" trademark warnings are known false positives
   (Plugin Check's own source marks "wp" as allowed).
5. Build the zip (GitHub release workflow, or `npm run build:zip`).
6. Copy to SVN trunk, `svn cp trunk tags/X.Y.Z`, commit. Users receive the
   update through wordpress.org automatically once the tag matches the
   readme `Stable tag`.

## Rules for the WPORG build (do not regress)

These were removed for directory compliance and must never return to the
free plugin:

- No self-update mechanism (the GitHub updater class). Updates come from
  wordpress.org only. The Pro plugin keeps its own updater; that is fine
  because Pro is not directory-hosted.
- No content injected into outgoing emails (the promotional footer). If a
  "powered by" credit ever returns, it must be an opt-in setting that
  defaults to off.
- No data collection without explicit opt-in consent disclosed in the
  readme (the onboarding newsletter step was removed for this).
- No bundled copies of libraries WordPress ships (jQuery etc.).
- Directory art and screenshots live in `.wordpress-org/` in git and in
  `assets/` in SVN; they never ship inside the plugin zip.

## Reference

- Detailed guidelines: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- Developer FAQ: https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/
- SVN how-to: https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/
- Readme validator: https://wordpress.org/plugins/developers/readme-validator/
