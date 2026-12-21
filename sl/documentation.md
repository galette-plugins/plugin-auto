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

Pri dodajanju novega vozila v zbirko podatkov je treba izpolniti več obveznih
polj, ki pa morda ne ustrezajo povsem vašim potrebam. Skrbniki lahko ta polja
določijo v razdelku `Nastavitve` (Preferences) v meniju `Vozila` (Cars). Polja
za model, znamko, datume, barvo, stanje, karoserijo, menjalnik in opremo so
vedno obvezna.

Pred različico 2.3.0 so bila obvezna polja določena v datoteki
`local_auto_required.inc.php`, ki se nahaja v mapi `config` vaše namestitve
sistema Galette. Vrednosti iz te datoteke se uvozijo le enkrat, nato pa se
datoteka ne bere več; lahko jo torej izbrišete.

## Avtorstvo fotografij

Vozila na posnetkih zaslona so iz zbirke Wikimedia Commons. Fotografije so bile
pomanjšane, registrske tablice pa zamegljene:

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
