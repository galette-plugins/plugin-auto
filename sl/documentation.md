---
title: Dokumentacija
description: Vtičnik za upravljanje avtomobilskih klubov
---

Ta vtičnik omogoča upravljanje vozil za avtomobilske klube, upravljate lahko:

* vozila (lastnik, več informacij, fotografija itd.),
* sprememba zgodovine vozila (lastnik, barva, ...),
* blagovne znamke,
* modeli,
* vrste prenosov,
* tipi telesa,
* barve,
* sklepi,
* države.

Ta vtičnik je bil prvotno razvit v sodelovanju z Anatolejem iz kluba [Club
404](https://www.leclub404.com/) in Françoisom iz kluba [club Fiat
500](http://www.club500.fr/). Velika zahvala za dragoceno pomoč med razvojem
vtičnika :)

## Namestitev

Najprej prenesite vtičnik:

* [Pridobite najnovejši vtičnik
  Auto!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Pridobite najnovejši vtičnik
  Auto!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Razširite prenesen arhiv v imenik Galette `plugins`. Na primer v Linuxu
(zamenjajte `{url}` in `{version}` s pravilnimi vrednostmi):

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Inicializacija baze podatkov

Za delovanje ta vtičnik potrebuje več tabel v bazi podatkov. Glejte [Vmesnik za
upravljanje vtičnikov
Galette](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

In to je končano; vtičnik Auto je nameščen :)

Ni potrebna posebna nastavitev, podatke lahko le vnesete v bazo podatkov.

## Konfigurirajte obvezna polja

When adding a new vehicle in database, there are several fields that are
required, but that may not fit your needs. Administrators choose them from the
`Preferences` entry of the `Cars` menu. Model, brand, dates, color, state, body,
transmission and finition are always required.

Before version 2.3.0, required fields were declared in a
`local_auto_required.inc.php` file, in your Galette `config` directory. Its
values are imported once, then the file is no longer read: you can remove it.
