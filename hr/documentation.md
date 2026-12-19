---
title: Dokumentacija
description: Dodatak za upravljanje automobilskim klubovima
---

Dodatak omogućuje automobilskim klubovima upravljanje:

* vozilima (vlasnik, razni podaci, fotografija i slično),
* poviješću izmjena vozila (vlasnik, boja i slično),
* markama,
* modelima,
* vrstama mjenjača,
* vrstama karoserije,
* bojama,
* paketima opreme,
* stanjima vozila.

Dodatak je izvorno razvijen u suradnji s Anatoleom iz [Club
404](https://www.leclub404.com/) i Françoisom iz [club Fiat
500](http://www.club500.fr/). Hvala im na dragocjenoj pomoći pri razvoju :)

## Instalacija

Najprije preuzmite dodatak:

* [Preuzmite najnoviji dodatak
  Auto!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Preuzmite noćnu razvojnu verziju dodatka
  Auto!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Raspakirajte preuzetu arhivu u Galetteovu mapu `plugins`. Primjerice, na Linuxu
(zamijenite `{url}` i `{version}` odgovarajućim vrijednostima):

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Inicijalizacija baze podataka

Dodatak zahtijeva nekoliko tablica u bazi. Pogledajte [sučelje za upravljanje
dodacima
Galettea](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

Gotovo; dodatak Auto je instaliran :)

Nisu potrebne posebne postavke; možete odmah unositi podatke u bazu.

## Podešavanje obveznih polja

When adding a new vehicle in database, there are several fields that are
required, but that may not fit your needs. Administrators choose them from the
`Preferences` entry of the `Cars` menu. Model, brand, dates, color, state, body,
transmission and finition are always required.

Before version 2.3.0, required fields were declared in a
`local_auto_required.inc.php` file, in your Galette `config` directory. Its
values are imported once, then the file is no longer read: you can remove it.
