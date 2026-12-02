# Changelog

Alle nennenswerten Änderungen an `actualizer/sulu-passkey`. Das Format folgt
[Keep a Changelog](https://keepachangelog.com/de/1.1.0/), die Versionen folgen [Semantic Versioning](https://semver.org/lang/de/).

English version: [CHANGELOG.md](CHANGELOG.md)

## [0.2.1] - 2026-12-02

### Sicherheit

- Die Passkey-Anmeldung beachtet jetzt den User-Checker der `admin`-Firewall. Bis `symfony/security-http` 7.4.22 hat
  `Security::login()` `checkPostAuth()` nicht ausgeführt ([GHSA-8f57-m8wj-x65w](https://github.com/advisories/GHSA-8f57-m8wj-x65w)).
  Ein Konto, das der eigene User-Checker einer Anwendung nach der Authentifizierung ablehnt, etwa ein abgelaufenes
  Konto, kam per Passkey trotzdem herein, obwohl die Anmeldung mit Passwort es abwies. Das Bundle verlangt jetzt
  `symfony/security-http` 7.4.23 oder neuer. Anwendungen ohne eigenen User-Checker waren nicht betroffen: Der
  Standard-Checker von Symfony prüft in `checkPostAuth()` nichts.
- Verlangt `web-auth/webauthn-lib` 5.3.13 oder neuer. Die Version behebt sechs Sicherheitslücken der Bibliothek,
  darunter eine Überlastung durch CBOR-Längenangaben und gefälschte `packed`-Attestierungen
  ([GHSA-rxc4-cg58-jrpw](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-rxc4-cg58-jrpw),
  [GHSA-c9p6-r72h-rp3x](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-c9p6-r72h-rp3x),
  [GHSA-8gvp-8vj9-p3q7](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-8gvp-8vj9-p3q7),
  [GHSA-p8cj-mmjr-5c2m](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-p8cj-mmjr-5c2m),
  [GHSA-2jv3-c2vg-rhc4](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-2jv3-c2vg-rhc4),
  [GHSA-p653-gg6c-rrjw](https://github.com/web-auth/webauthn-framework/security/advisories/GHSA-p653-gg6c-rrjw)).

### Behoben

- Lehnt der User-Checker eine Anmeldung ab, antwortet das Bundle mit seiner eigenen JSON-Ablehnung (`401`) und schreibt
  einen Log-Eintrag der Stufe `notice`. Bisher antwortete der Entry-Point der Firewall in seinem eigenen Format, mit
  dem der Anmelde-Button nichts anfangen konnte. Der Passkey gilt dabei nicht als benutzt.

### Dokumentation

- Die README nennt den genauen Host, für den es eine Challenge gibt, den Cookie-Namen ohne HTTPS und die Datenbanken,
  auf denen die Migration läuft.

### Aktualisieren

- `composer update actualizer/sulu-passkey --with-dependencies`. Keine Migration, kein neuer Admin-Build: Das
  Admin-JavaScript hat sich nicht geändert.

## [0.2.0] - 2026-11-23

### Aktualisieren

- Verlangt Doctrine DBAL 4.
- Nach dem Update `bin/adminconsole sulu:admin:update-build` ausführen: Das Admin-JavaScript hat sich zusammen mit dem
  Server geändert.
- `POST /admin/passkey/reauth` braucht jetzt einen `purpose` (`register`, oder `delete` mit einer `credentialId`).
- Nur der Host aus `PASSKEY_ORIGIN` bekommt eine Challenge. Subdomains werden abgewiesen.
- Keine neue Migration. Die vorhandene legt ihre Tabelle jetzt über das Schema an und läuft damit auch auf PostgreSQL
  und MariaDB.

### Geändert

- Eine Bestätigung gilt nur für eine Änderung, das Hinzufügen eines Passkeys oder das Löschen des Passkeys, für den
  sie erteilt wurde, und ist verbraucht, sobald diese Änderung beginnt. Sessions ohne Locking können sie nicht mehr
  gemeinsam nutzen.
- Challenges hängen am Cookie `__Host-sulu_passkey_binding` statt an der Session. Die öffentlichen Anmelde-Optionen
  starten deshalb nicht mehr für jede anonyme Anfrage eine Session.
- Request-Bodys werden nur gelesen, wenn sie als JSON gesendet werden.

### Behoben

- Datenbankfehler und PHP-Fehler werden nicht mehr als abgelehnter Passkey beantwortet. Ablehnungen werden nur mit
  Klasse und Meldung protokolliert.
- Ein fehlschlagendes Activity-Log lässt die Änderung nicht mehr scheitern und verliert seinen Log-Eintrag nicht mehr.
- Das Benutzer-Formular zeigt, wenn das Löschen eines Passkeys fehlgeschlagen ist, und der Anmelde-Button findet das
  Login-Formular auch hinter anderen Passwortfeldern.

## [0.1.1] - 2026-11-02

### Dokumentation

- Wie das Bundle im Admin-Build bleibt: `sulu:admin:update-build` ersetzt `package.json` standardmäßig durch die
  Vorlage des Skeletons und wirft das Bundle hinaus, der Build scheitert dann. Die README nennt die Antworten, die es
  behalten, und wie man den Build wiederherstellt.

## [0.1.0] - 2026-11-02

### Hinzugefügt

- Passkey-Anmeldung ohne Benutzernamen für das Sulu-3-Admin über `Security::login()` an der `admin`-Firewall.
  Passkey-Anmeldungen überspringen den E-Mail-Code von scheb; `security.yaml` bleibt unverändert.
- Passkeys werden im Benutzerprofil verwaltet. Jede Änderung wird mit dem Passwort oder einem vorhandenen Passkey
  bestätigt; ein in derselben Session gesetztes Passwort zählt nicht.
- Administratoren mit `sulu.security.passkeys` können Passkeys anderer Benutzer löschen, aber nie anlegen. Sessions
  eines gelöschten Passkeys enden bei ihrer nächsten Anfrage.
- Rate-Limits, Einträge im Activity-Log, Log-Einträge und Mails an den Kontoinhaber bei jeder Änderung.
- `sulu-passkey:install` bindet Admin-Build und Routen ein.
- Sicherheitsrichtlinie zum Melden von Schwachstellen.

[0.2.1]: https://github.com/actualizer/sulu-passkey/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/actualizer/sulu-passkey/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/actualizer/sulu-passkey/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/actualizer/sulu-passkey/releases/tag/v0.1.0
