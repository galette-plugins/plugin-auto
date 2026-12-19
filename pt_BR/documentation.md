---
title: Documentação
description: Plugin to manage Automobile clubs
---

Este plugin oferece gerenciamento de veículos para clubes automobilísticos,
permitindo que você gerencie:

* Veículos (proprietário, diversas informações, foto, etc),
* Modificação do histórico do veículo (proprietário, cor, ...),
* Marcas,
* Modelos,
* Tipos de transmissão,
* Tipos de corpo,
* Cores,
* Terminações,
* Estados.

Este plugin foi inicialmente desenvolvido em colaboração com Anatole do [Club
404](https://www.leclub404.com/) e François do [Club Fiat
500](http://www.club500.fr/). Um grande agradecimento a eles pela valiosa ajuda
durante o desenvolvimento do plugin :)

## Instalação

Primeiramente, baixe o plugin:

* [Get latest Auto
  plugin!](https://github.com/galette-plugins/plugin-auto/releases/latest)
* [Get Auto plugin nightly
  build!](https://galette.eu/download/plugins/galette-plugin-auto-dev.tar.bz2)

Extraia o arquivo baixado no diretório `plugins` do Galette. Por exemplo, no
Linux (substituindo `{url}` e `{version}` pelos valores corretos):

```bash
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-auto-{version}.tar.bz2
```

## Inicialização do banco de dados

Para funcionar, este plugin requer várias tabelas no banco de dados. Consulte
[Interface de gerenciamento de plugins do
Galette](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

E está concluído; o plugin Auto está instalado :)

Não é necessária nenhuma configuração específica, basta inserir os dados no
banco de dados.

## Configure os campos obrigatórios

When adding a new vehicle in database, there are several fields that are
required, but that may not fit your needs. Administrators choose them from the
`Preferences` entry of the `Cars` menu. Model, brand, dates, color, state, body,
transmission and finition are always required.

Before version 2.3.0, required fields were declared in a
`local_auto_required.inc.php` file, in your Galette `config` directory. Its
values are imported once, then the file is no longer read: you can remove it.
