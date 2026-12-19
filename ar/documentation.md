---
title: Documentation
description: Plugin to manage Automobile clubs
---

This plugin provides vehicles management for automobile clubs, you can manage:

* vehicles (owner, several information, photo, etc),
* vehicle history modification (owner, color, ...),
* brands,
* models,
* transmission types,
* body types,
* colors,
* finitions,
* states.

This plugin has been initially developed in collaboration with Anatole from
[Club 404](https://www.leclub404.com/), and François from [club Fiat
500](http://www.club500.fr/). A big thanks to them for their precious help
during plugin development :)

## Installation

First of all, download the plugin:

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

## Database initialisation

In order to work, this plugin requires several tables in the database. See
[Galette plugins management
interface](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

And this is finished; Auto plugin is installed :)

There is no particular setup required, you can just enter data in the database.

## Configure required fields

When adding a new vehicle in database, there are several fields that are
required, but that may not fit your needs. Administrators choose them from the
`Preferences` entry of the `Cars` menu. Model, brand, dates, color, state, body,
transmission and finition are always required.

Before version 2.3.0, required fields were declared in a
`local_auto_required.inc.php` file, in your Galette `config` directory. Its
values are imported once, then the file is no longer read: you can remove it.

## Photo credits

The cars of the screenshots come from Wikimedia Commons. Photos have been
resized, and number plates blurred:

* [Citroën
  2CV](https://commons.wikimedia.org/wiki/File:Citroen_2CV_Stormont.jpg),
  Ddoherty958, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/)
* [Peugeot
  404](https://commons.wikimedia.org/wiki/File:Peugeot_404_Cabriolet_outside_fish_restaurant.jpg),
  Charles01, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/)
* [Volkswagen
  Beetle](https://commons.wikimedia.org/wiki/File:Volkswagen_Beetle_1200_%281965%29.jpg),
  SG2012, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/)
* [Fiat 500](https://commons.wikimedia.org/wiki/File:Fiat_nuova_500_02.JPG), Ad
  Meskens, [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/)
* [Renault
  4](https://commons.wikimedia.org/wiki/File:Renault_4_GTL_%289374276605%29.jpg),
  FaceMePLS, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/)
* [Mini
  Cooper](https://commons.wikimedia.org/wiki/File:Morris_Mini_Cooper_%281967%29_-_14285798174.jpg),
  SG2012, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/)
* [Lancia Delta HF
  Integrale](https://commons.wikimedia.org/wiki/File:Lancia_Delta_HF_Integrale_in_competition_Classic-Days_2022_DSC_0231.jpg),
  Alexander Migl, [CC BY-SA
  4.0](https://creativecommons.org/licenses/by-sa/4.0/)
* [Audi
  quattro](https://commons.wikimedia.org/wiki/File:Audi_Quattro_A2_P5200989.jpg),
  Ermell, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/)
* [Subaru Impreza
  WRC](https://commons.wikimedia.org/wiki/File:2006FOS_-_Burns%27_Subaru_Impreza_WRC_-_001.jpg),
  Mark Woodbury, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/)
