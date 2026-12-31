=== CircleOne Vuokrakohteet ===
Contributors: teemujonkkari
Tags: vuokrakohteet, kivi, kiinteistöt
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.4
Requires Plugins: advanced-custom-fields-pro
Stable tag: 0.1.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hakee vuokrakohteet ja niiden kuvat Kivi-kiinteistöjärjestelmästä ja pitää ne ajan tasalla.

== Description ==

* Synkkaus kerran tunnissa: uudet kohteet lisätään, muuttuneet päivitetään paikallaan ja poistuneet poistetaan kuvineen.
* Vain puuttuvat kuvat ladataan. Lataus keskeytyy, kun palvelin ei pysty tallentamaan kuvia, ja syy näkyy hallinnassa.
* Tunnukset ovat tiedostossa wp-config.php.

Vaatii Advanced Custom Fields Pron ja Kiven rajapintatunnukset.

== Changelog ==

= 0.1.4 =
* Puuttuvat kuvat haetaan, vaikka Kivi ei vastaa tai sen hakuraja on täynnä.

= 0.1.3 =
* Kun kuvaa ei voi tallentaa, ilmoitus kertoo myös palvelimen antaman syyn.

= 0.1.2 =
* Kohteet ovat hallinnassa vain luettavia: ne lisätään, muutetaan ja poistetaan Kivessä.

= 0.1.1 =
* WordPress tunnistaa, että lisäosa vaatii Advanced Custom Fields Pron.

= 0.1.0 =
* Ensimmäinen versio.
