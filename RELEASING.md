# WordPress.org Release Guide

Status: **APPROVED 2026-07-18** (Review ID `APPROVED flarepipe-email/flarepipe/8Jul26/T2`).
Submitted 2026-07-06 as WPFlareMail under `TM3909`, pended in pre-review, renamed
to Flarepipe Email for Cloudflare and resubmitted. The review team allocated the
slug `flarepipe-email` and transferred ownership to the **`flarepipe`** account.

SVN is the release channel only. Day-to-day development stays in this git repo;
you copy files into SVN when publishing. It is a release system, not a VCS: only
push ready-to-ship versions.

### 0. Prerequisites (one time)

**Account.** The plugin is owned by `flarepipe`, so that is the SVN username.
It is case-sensitive. The SVN password is **separate from the wordpress.org
login password** and is set/retrieved, while logged in as `flarepipe`, at
https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password

`tm3909` cannot commit until it is added as a committer under the plugin page's
Advanced tab (do this after the first commit puts the page live).

**Client.** Apple removed svn from the Xcode command line tools, so install it:

```bash
brew install subversion
```

### 1. Check out the SVN repo (one time)

Commit access is granted within an hour of the approval email.

```bash
cd ~/server
svn co https://plugins.svn.wordpress.org/flarepipe-email flarepipe-email-svn
```

A fresh repo contains empty `trunk/`, `tags/`, `branches/` and `assets/`.

### 2. Copy the plugin into trunk

Copy the same file set that goes into the distribution zip. Everything the
build excludes (vendor, node_modules, .github, .wordpress-org, composer and
package files, tests, this file) must NOT go to SVN trunk.

```bash
cd ~/server/data/static/sixfoot3/wp-cloudflare-email/wpflaremail
unzip -o release-build/flarepipe-email.zip -d /tmp/flarepipe-email-dist
rsync -av --delete /tmp/flarepipe-email-dist/flarepipe-email/ ~/server/flarepipe-email-svn/trunk/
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
   ~/server/flarepipe-email-svn/assets/
```

Screenshot captions come from the `== Screenshots ==` section of
readme.txt, in order (1 = settings screen, 2 = email logs).

### 4. Tag and commit

```bash
cd ~/server/flarepipe-email-svn
svn add --force trunk assets
svn cp trunk tags/1.2.0
svn ci -m "Release 1.2.0" --username flarepipe
```

`Stable tag` in readme.txt must match the tag directory name exactly, or
wordpress.org will serve the wrong version (or nothing).

The directory page goes live shortly after the first commit. Verify at
https://wordpress.org/plugins/flarepipe-email/ that the icon, banner,
screenshots, and readme all render correctly.

## Every release after that

1. Develop and merge in git as usual.
2. Bump the version in `flarepipe-email.php` (both the header and the
   `FLAREPIPE_EMAIL_VERSION` constant) and in `readme.txt` (`Stable tag`).
   All three must agree.
   Add a changelog entry; keep the current major version plus one prior.
3. Update `Tested up to` in readme.txt when a new WordPress version ships.
4. Run Plugin Check before releasing (on a test site):
   `wp plugin check flarepipe-email`. Zero errors and zero warnings is the
   current baseline; do not let anything regress that.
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
- No identifier may use a `wp`/`wpf`/`wpflaremail` prefix. Everything the
  plugin declares (classes, functions, options, tables, REST namespace,
  settings groups, form actions, cron hooks, CSS and JS globals) is prefixed
  `flarepipe_email_` / `Flarepipe_Email_` / `flarepipe-email-`. The only place
  the old names may appear is `includes/flarepipe-email-migrate.php`, where
  they are data being migrated away from.

## Reference

- Detailed guidelines: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- Developer FAQ: https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/
- SVN how-to: https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/
- Readme validator: https://wordpress.org/plugins/developers/readme-validator/
