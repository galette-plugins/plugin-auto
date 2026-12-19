---
title: Документація
description: Plugin to manage Automobile clubs
---

Це розширення забезпечує управління транспортними засобами для автомобільних
клубів, ви можете управляти:

* транспортні засоби (власник, кілька відомостей, світлина тощо),
* модифікація історії автомобіля (власник, колір, ...),
* бренди,
* моделі,
* види передачі,
* види кузова,
* кольори,
* оздоблення,
* функції.

Це розширення було спочатку розроблене у співпраці з Anatole з [Club
404](https://www.leclub404.com/), та François з [club Fiat
500](http://www.club500.fr/). Красно дякуємо їм за дорогоцінну допомогу під час
розвитку розширення :)

## Встановлення

Перш за все, завантажте плагін:

* [Get latest Auto
  plugin!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Get Auto plugin nightly
  build!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Розпакуйте завантажений архів у каталог Galette `plugins`. Наприклад, під Linux
(замінивши `{url}` і `{version}` на правильні значення):

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Ініціалізація бази даних

Для роботи цього плагіна потрібно кілька таблиць у базі даних. Перегляньте
[Інтерфейс керування плагінами
Galette](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

Усе завершено. Розширення "Auto" встановлено :)

Особливого налаштування не потрібно, ви можете просто ввести дані в базу даних.

## Налаштуйте обов’язкові поля

When adding a new vehicle in database, there are several fields that are
required, but that may not fit your needs. Administrators choose them from the
`Preferences` entry of the `Cars` menu. Model, brand, dates, color, state, body,
transmission and finition are always required.

Before version 2.3.0, required fields were declared in a
`local_auto_required.inc.php` file, in your Galette `config` directory. Its
values are imported once, then the file is no longer read: you can remove it.
