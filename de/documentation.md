---
title: Dokumentation
description: Plugin to manage Automobile clubs
---

Dieses Plugin bietet Fahrzeugmanagement für Automobilclubs, hier können Sie
diese verwalten:

* Fahrzeuge (Eigentümer, Zusatzinformationen, Foto usw.),
* Fahrzeughistorie Änderungen (Besitzer, Farbe, ...),
* Marken,
* Modelle,
* Getriebe Typen,
* body types,
* Farben,
* finitions,
* Zustände.

Dieses Plugin wurde in Zusammenarbeit mit Anatole von [Club
404](https://www.leclub404.com/) und François von [club Fiat
500](http://www.club500.fr/) entwickelt. Ein großer Dank gilt ihnen für ihre
wertvolle Hilfe bei der Plugin-Entwicklung :)

## Installation

Als erstes, Lade das Plugin herunter:

* [Get latest Auto
  plugin!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Get Auto plugin nightly
  build!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Extract the downloaded archive in Galette `plugins` directory. For example,
under linux (replacing `{url}` and `{version}` with correct values):

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Datenbank Initialisierung

Damit es Funktioniert, benötigt dieses Plugin verschiedene Tabellen in der
Datenbank. Weiteres sehen sie hier [Galette plugins management
interface](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

Und es ist abgeschlossen; Auto Plugin ist installiert :)

Es ist kein bestimmtes Setup erforderlich, Sie können einfach Daten in die
Datenbank eingeben.

## Benötigte Felder konfigurieren

When adding a new vehicle in database, there are several fields that are
required, but that may not fit your needs. Administrators choose them from the
`Preferences` entry of the `Cars` menu. Model, brand, dates, color, state, body,
transmission and finition are always required.

Before version 2.3.0, required fields were declared in a
`local_auto_required.inc.php` file, in your Galette `config` directory. Its
values are imported once, then the file is no longer read: you can remove it.
