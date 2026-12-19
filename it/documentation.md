---
title: Documentazione
description: Plugin to manage Automobile clubs
---

Questo componente aggiuntivo fornisce la gestione del parco auto per gli
automobile club. Puoi gestire:

* veicoli (proprietario, altre informazioni, foto, etc),
* storia delle modifiche del veicolo (proprietari, colore, ...),
* marche,
* modelli,
* tipo di trasmissione,
* tipo di carrozzeria,
* colori,
* finiture,
* condizioni.

Questo componente aggiuntivo è stato inizialmente sviluppato in collaborazione
con Anatole del [Club 404](https://www.leclub404.com/), e François del [club
Fiat 500](http://www.club500.fr/). Un grande grazie per il loro prezioso aiuto
durante lo sviluppo :)

## Installazione

Prima di tutto, scaricare il plugin:

* [Get latest Auto
  plugin!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Get Auto plugin nightly
  build!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Estrarre l'archivio scaricato nella directory `plugins` di Galette. Ad esempio,
su Linux (sostituendo `{url}` e `{version}` con i valori corretti):

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Inizializzazione database

Per funzionare, questo plugin richiede diverse tabelle nel database. Vedere
[Interfaccia di gestione dei plugin
Galette](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

Abbiamo finito; il componente aggiuntivo Auto è stato installato :)

Non ci sono particolari impostazioni richieste, puoi direttamente inserire i
dati nel database.

## Configura i campi necessari

When adding a new vehicle in database, there are several fields that are
required, but that may not fit your needs. Administrators choose them from the
`Preferences` entry of the `Cars` menu. Model, brand, dates, color, state, body,
transmission and finition are always required.

Before version 2.3.0, required fields were declared in a
`local_auto_required.inc.php` file, in your Galette `config` directory. Its
values are imported once, then the file is no longer read: you can remove it.
