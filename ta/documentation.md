---
title: ஆவணமாக்கல்
description: Plugin to manage Automobile clubs
---

இந்த சொருகி ஆட்டோமொபைல் கிளப்புகளுக்கான வாகன நிர்வாகத்தை வழங்குகிறது, நீங்கள்
நிர்வகிக்கலாம்:

* வாகனங்கள் (உரிமையாளர், பல தகவல்கள், புகைப்படம் போன்றவை)
* வாகன வரலாறு மாற்றம் (உரிமையாளர், நிறம், ...),
* பிராண்டுகள்,
* மாதிரிகள்,
* பரிமாற்ற வகைகள்,
* உடல் வகைகள்,
* நிறங்கள்,
* முடிகிறது,
* மாநிலங்கள்.

இந்தச் செருகுநிரல் ஆரம்பத்தில் [கிளப் 404](https://www.leclub404.com/) இலிருந்து
அனடோல் மற்றும் [கிளப் ஃபியட் 500](http://www.club500.fr/) இலிருந்து François
உடன் இணைந்து உருவாக்கப்பட்டது. சொருகி மேம்பாட்டின் போது அவர்களின் விலைமதிப்பற்ற
உதவிக்கு அவர்களுக்கு ஒரு பெரிய நன்றி :)

## நிறுவல்

முதலில், சொருகி பதிவிறக்கவும்:

* [Get latest Auto
  plugin!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Get Auto plugin nightly
  build!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

பதிவிறக்கம் செய்யப்பட்ட காப்பகத்தைக் கேலட் `செருகுநிரல்கள்` கோப்பகத்தில்
பிரித்தெடுக்கவும். எடுத்துக்காட்டாக, லினக்சின் கீழ் (`{url}` மற்றும் `{version}`
ஆகியவற்றை சரியான மதிப்புகளுடன் மாற்றுகிறது):

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## தரவுத்தள துவக்கம்

வேலை செய்ய, இந்தச் சொருகி தரவுத்தளத்தில் பல அட்டவணைகள் தேவை. காண்க [கேலட்
செருகுநிரல்கள் மேலாண்மை
இடைமுகம்](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

மேலும் இது முடிந்தது; தானியங்கு செருகுநிரல் நிறுவப்பட்டது :)

குறிப்பிட்ட அமைப்பு எதுவும் தேவையில்லை, நீங்கள் தரவுத்தளத்தில் தரவை உள்ளிடலாம்.

## தேவையான புலங்களை உள்ளமைக்கவும்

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
