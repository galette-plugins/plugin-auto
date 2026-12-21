---
title: Dokumentation
description: Insticksmodul för att hantera bilklubbar
---

Insticksmodulen hjälper bilklubbar att hantera:

* fordon (ägare, uppgifter, bild med mera),
* ändringar i fordonshistoriken (ägare, färg ...),
* märken,
* modeller,
* växellådstyper,
* karosstyper,
* färger,
* utrustningsnivåer,
* skick.

Insticksmodulen utvecklades ursprungligen tillsammans med Anatole från [Club
404](https://www.leclub404.com/) och François från [club Fiat
500](http://www.club500.fr/). Stort tack för er värdefulla hjälp under
utvecklingen :)

## Installation

Hämta först insticksmodulen:

* [Hämta senaste
  Auto-insticksmodulen!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Hämta nattbygget av
  Auto-insticksmodulen!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Packa upp det hämtade arkivet i Galettes katalog `plugins`. Under Linux kan du
till exempel göra så här och ersätta `{url}` och `{version}` med rätt värden:

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Initiera databasen

Insticksmodulen behöver flera tabeller i databasen för att fungera. Se [Galettes
gränssnitt för
insticksmoduler](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

Klart, Auto-insticksmodulen är installerad :)

Ingen särskild konfiguration krävs. Du kan börja ange data i databasen.

## Konfigurera obligatoriska fält

När ett nytt fordon läggs till finns flera obligatoriska fält som kanske inte
passar dina behov. Administratörer väljer dem via `Inställningar` i menyn
`Bilar`. Modell, märke, datum, färg, skick, kaross, växellåda och
utrustningsnivå är alltid obligatoriska.

Före version 2.3.0 angavs obligatoriska fält i filen
`local_auto_required.inc.php` i Galettes katalog `config`. Värdena importeras en
gång och filen läses sedan inte längre. Du kan ta bort den.

## Bildkällor

Bilarna på skärmbilderna kommer från Wikimedia Commons. Bilderna har
storleksändrats och registreringsskyltarna suddats:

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
