---
title: Documentation
description: Plugin pour gérer des clubs automobiles
---

Ce plugin fournit une gestion de véhicules pour des clubs automobiles, vous
pouvez gérer :

* des véhicules (propriétaires, informations diverses, photo, etc),
* l'historique des modifications des véhicules (propriétaire, couleur, ...)
* marques,
* modèles,
* types de transmission,
* types de carrosseries,
* couleurs,
* finitions,
* états.

Ce plugin a été initialement développé en collaboration avec Anatole du [Club
404](https://www.leclub404.com/), et François du [club Fiat
500](http://www.club500.fr/). Un grand merci à eux pour leur aide précieuse
durant le développement du plugin :)

## Installation

Tout d'abord, téléchargez le plugin :

* [Obtenir le dernier plugin Auto
  !](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Obtenir la nightly du plugin Auto
  !](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Extrayez l'archive téléchargée dans le dossier `plugins` de Galette. Par
exemple, sous linux (en remplaçant `{url}` et `{version}` par les valeurs
adéquates) :

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Initialisation de la base de données

Pour fonctionner, ce plugin requiert des tables dans la base de données.
Référez-vous [à l'interface de gestion des plugins de
Galette](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

Et c'est terminé, le plugin Auto est installé :)

Il n'y a aucune configuration requise, vous pouvez juste entrer vos données en
base.

## Configuration des champs requis

Lors de l'ajout d'un nouveau véhicule en base, plusieurs champs sont requis,
mais cela peut ne pas correspondre à vos besoins. Les administrateurs les
choisissent depuis l'entrée `Préférences` du menu `Voitures`. Les modèle,
marque, dates, couleur, état, carrosserie, transmission et finition sont
toujours obligatoires.

Avant la version 2.3.0, les champs requis étaient déclarés dans un fichier
`local_auto_required.inc.php`, dans le dossier `config` de votre Galette. Ses
valeurs sont importées une seule fois, puis le fichier n'est plus lu : vous
pouvez le supprimer.

## Crédits photos

Les voitures des captures d'écran viennent de Wikimedia Commons. Les photos ont
été réduites, et les plaques d'immatriculation floutées :

* [Citroën
  2CV](https://commons.wikimedia.org/wiki/File:Citroen_2CV_Stormont.jpg),
  Ddoherty958, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/)
* [Peugeot
  404](https://commons.wikimedia.org/wiki/File:Peugeot_404_Cabriolet_outside_fish_restaurant.jpg),
  Charles01, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/)
* [Volkswagen
  Coccinelle](https://commons.wikimedia.org/wiki/File:Volkswagen_Beetle_1200_%281965%29.jpg),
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
