# CircleOne Vuokrakohteet

WordPress-lisäosa, joka hakee vuokrakohteet ja niiden kuvat Kivi-kiinteistöjärjestelmästä ja pitää ne ajan tasalla. Kohteet ovat tavallisia WordPress-sisältöjä, jotka sivuston teema näyttää.

## Vaatimukset

| Vaatimus | Versio |
|---|---|
| WordPress | 7.2 tai uudempi |
| PHP | 8.4 tai uudempi |
| Advanced Custom Fields Pro | Pakollinen |
| Kiven rajapintatunnukset | Pakolliset |

Jos jokin puuttuu, lisäosa näyttää hallinnassa ilmoituksen eikä hae mitään.

## Käyttöönotto

1. Lisää tunnukset tiedostoon `wp-config.php` ennen riviä `/* That's all, stop editing! */`:

	```php
	define( 'CIRCLEONE_KIVI_USERNAME', '...' );
	define( 'CIRCLEONE_KIVI_PASSWORD', '...' );
	```

2. Lataa `circleone-vuokrakohteet.zip` [uusimmasta julkaisusta](https://github.com/CircleOneFI/circleone-vuokrakohteet/releases/latest), asenna se kohdasta **Lisäosat > Lisää lisäosa > Lataa lisäosa** ja aktivoi se.
3. Avaa **Vuokrakohteet > Kivi-synkkaus** ja paina **Aja synkkaus nyt**.

Uudet versiot näkyvät WordPressin päivityksissä. Lisäosa asentaa päivityksen vain, jos julkaisu on allekirjoitettu ylläpitäjän avaimella.

Jos teemassa on ennestään Kivi-synkkaus (funktio `kivi_paivitys`), lisäosa odottaa ja pyytää poistamaan sen. Aiemmat kohteet siirtyvät lisäosalle sellaisinaan, ja niiden kuvat vaihtuvat uusiin, kun uudet on tallennettu.

## Synkkaus

Synkkaus ajetaan kerran tunnissa WordPressin ajastuksella.

- **Uusi kohde** lisätään ja julkaistaan.
- **Muuttunut kohde** päivitetään paikallaan, joten sen osoite säilyy.
- **Kivestä poistunut kohde** poistetaan kuvineen.
- **Käsin luotuun kohteeseen**, jolla ei ole Kivi-numeroa, ei kosketa.
- **Kiven virhe**, täysi hakuraja tai tyhjä luettelo ei muuta mitään.

Kentät ovat ACF-ryhmässä **Vuokrakohteen KIVI-tiedot**. Jos sivustolla on jo sama ryhmä tai sisältötyyppi `vuokrakohde`, lisäosa käyttää niitä.

## Kuvat

Vain Kivessä julkisiksi merkityt kuvat haetaan, Kiven järjestyksessä. Pääkuvasta tulee artikkelikuva ja kansikuva. Kenttä `vuokrakohde_kuvagalleria` palauttaa kuvien tunnisteet.

- Vain puuttuvat kuvat ladataan, aina https-yhteydellä.
- Kun kuva ei tallennu palvelimelle, lataus loppuu siltä ajolta. Lokiin tulee yksi rivi, ja hallinnassa näkyy syy.
- Kolme peräkkäistä latausvirhettä lopettaa latauksen samoin.
- Jos aika loppuu, loput kuvat haetaan minuutin päästä ilman uutta hakua Kivestä.
- Seuraava ajo yrittää puuttuvia kuvia uudelleen.

### Kuvat eivät tallennu

Tarkista palvelimen hallinnasta:

1. kansion `wp-content/uploads` omistaja ja oikeudet
2. tilin levykiintiö
3. tilin tiedostojen enimmäismäärä (inodes): se voi täyttyä, vaikka levytilaa on.

### Vanhat kuvat

**Vuokrakohteet > Kivi-synkkaus** kertoo, montako aiemman synkkauksen kuvaa on ilman kohdetta, ja poistaa ne painikkeella. Painike koskee vain tiedostoja, joiden nimi alkaa `kivikohde_`. Artikkeli- tai kansikuvana oleva kuva säilyy. Sivun tekstiin lisättyä kuvaa lisäosa ei tunnista käytössä olevaksi.

## Komennot

```bash
wp vuokrakohteet sync      # ajaa synkkauksen
wp vuokrakohteet status    # viimeisin ajo ja puuttuvat kuvat, vain lukee
```

## Kehitys

Lisäosassa ei ole käännösvaihetta eikä ulkopuolisia kirjastoja.

```
circleone-vuokrakohteet.php   vaatimukset, tiedostojen lataus ja käynnistys
includes/
  class-covk-sync.php         synkkaus: ajastus, lukko, kohteiden lisäys, päivitys ja poisto
  class-covk-kivi.php         haku Kivestä
  class-covk-images.php       kuvat
  class-covk-fields.php       ACF-kentät ja niiden arvot
  class-covk-content.php      sisältötyyppi
  class-covk-admin.php        hallintasivu ja ilmoitukset
  class-covk-cli.php          komennot
  class-covk-updater.php      päivitykset GitHub-julkaisuista
dev/seed.php                  koeajo keksityllä Kivellä
tests/                        testit ja muistinvarainen WordPress
```

```bash
php tests/run.php        # testit, ei vaadi WordPressiä eikä Kiveä
composer install         # kerran: PHPCS
composer lint
```

Koeajo kehityssivustolla, jolla ei ole Kivi-tunnuksia: `wp eval-file dev/seed.php`, muutokset `wp eval-file dev/seed.php muutos`, poisto `wp eval-file dev/seed.php poista`. Yksikään pyyntö ei lähde koneelta.

### Uuden version julkaisu

1. Vaihda versionumero neljään paikkaan: `circleone-vuokrakohteet.php` (rivi `Version` ja vakio `COVK_VERSION`), `readme.txt` (rivi `Stable tag`) ja `package.json`.
2. Kirjaa muutokset tiedoston `readme.txt` osioon Changelog.
3. Tee commit ja työnnä versiotagi: `git tag v0.1.0 && git push origin main v0.1.0`.
4. Kun työnkulku Release on valmis, allekirjoita ja julkaise: `bin/sign-release.sh v0.1.0`.

## Poisto

Lisäosan poistaminen käytöstä pysäyttää synkkauksen. Kohteet, kentät ja kuvat jäävät.

## Lisenssi

GPL-2.0-or-later, katso [LICENSE](LICENSE).

Copyright (C) 2026 CircleOne / Teemu Jönkkäri
