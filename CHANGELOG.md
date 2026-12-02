# Changelog

All notable changes to `actualizer/sulu-passkey` are listed here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/).

German version: [CHANGELOG.de.md](CHANGELOG.de.md)

## [0.2.1] - 2026-12-02

### Security

- The passkey login now respects the user checker of the `admin` firewall. Up to `symfony/security-http` 7.4.22,
  `Security::login()` did not run `checkPostAuth()` ([GHSA-8f57-m8wj-x65w](https://github.com/advisories/GHSA-8f57-m8wj-x65w)).
  An account that an application's own user checker refuses after authentication, an expired account for example, could
  still sign in with a passkey while the password login refused it. The bundle now requires `symfony/security-http`
  7.4.23 or newer. Applications without their own user checker were not affected: Symfony's default checker does
  nothing in `checkPostAuth()`.
- Requires `web-auth/webauthn-lib` 5.3.13 or newer, which fixes six advisories in the library, among them a denial of
  service through CBOR length fields and forged `packed` attestations
  ([GHSA-rxc4-cg58-jrpw](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-rxc4-cg58-jrpw),
  [GHSA-c9p6-r72h-rp3x](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-c9p6-r72h-rp3x),
  [GHSA-8gvp-8vj9-p3q7](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-8gvp-8vj9-p3q7),
  [GHSA-p8cj-mmjr-5c2m](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-p8cj-mmjr-5c2m),
  [GHSA-2jv3-c2vg-rhc4](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-2jv3-c2vg-rhc4),
  [GHSA-p653-gg6c-rrjw](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-p653-gg6c-rrjw)).

### Fixed

- A login that the user checker refuses is answered with the bundle's own `401` JSON refusal and logged as a notice.
  Before, the firewall's entry point answered it in its own format, which the login button could not read. The passkey
  is not marked as used.

### Documentation

- The README names the exact host a challenge is issued for, the cookie name without HTTPS, and the databases the
  migration supports.

### Upgrading

- `composer update actualizer/sulu-passkey --with-dependencies`. No migration, and no new admin build: the admin
  JavaScript did not change.

## [0.2.0] - 2026-11-23

### Upgrading

- Requires Doctrine DBAL 4.
- Run `bin/adminconsole sulu:admin:update-build` after the update: the admin JavaScript changed together with the
  server.
- `POST /admin/passkey/reauth` now needs a `purpose` (`register`, or `delete` with a `credentialId`).
- Only the host of `PASSKEY_ORIGIN` gets a challenge. Subdomains are refused.
- No new migration. The existing one now builds its table through the schema, so it also runs on PostgreSQL and
  MariaDB.

### Changed

- A confirmation is for one change only, adding one passkey or deleting the passkey it was given for, and is used up
  when that change starts. Sessions without locking can no longer share it.
- Challenges are bound to the cookie `__Host-sulu_passkey_binding` instead of the session, so the public login options
  no longer start a session for every anonymous request.
- Request bodies are only read when sent as JSON.

### Fixed

- Database failures and PHP errors are no longer answered as a refused passkey. Refusals are logged with class and
  message only.
- A failing activity log no longer fails the change or loses its log line.
- The user form shows when deleting a passkey failed, and the login button finds the login form behind other password
  fields.

## [0.1.1] - 2026-11-02

### Documentation

- How to keep the bundle in the admin build: by default `sulu:admin:update-build` replaces `package.json` with the
  skeleton's and drops the bundle, so the build fails. The README lists the answers that keep it and how to recover.

## [0.1.0] - 2026-11-02

### Added

- Usernameless passkey login for the Sulu 3 admin through `Security::login()` on the `admin` firewall. Passkey logins
  skip scheb's e-mail code; `security.yaml` needs no change.
- Passkeys managed in the user profile. Each change is confirmed with the password or an existing passkey; a password
  set in the same session does not count.
- Administrators with `sulu.security.passkeys` can delete, never add, other users' passkeys. Sessions of a deleted
  passkey end on their next request.
- Rate limits, activity log entries, log records and owner mails for every change.
- `sulu-passkey:install` wires the admin build and the routes.
- Security policy for reporting vulnerabilities.

[0.2.1]: https://github.com/actualizer/sulu-passkey/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/actualizer/sulu-passkey/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/actualizer/sulu-passkey/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/actualizer/sulu-passkey/releases/tag/v0.1.0
