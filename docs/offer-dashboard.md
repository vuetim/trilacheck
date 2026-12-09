# Tarifangebote und redaktionelle Aktualisierungen

## Angebotsgruppe erstellen

Nach Veröffentlichung der Theme-Dateien gibt es im WordPress-Admin das Menü
**Tarifangebote**. Die erste Version verwaltet SIM-only-Tarife; bestehende
Handy-Kalkulatoren und bisherige Shortcodes funktionieren weiter.

1. **Tarifangebote → Erstellen** öffnen und einen internen Gruppentitel vergeben.
2. Tarif/Anbieter suchen, z. B. `Unlimited Mobile`, `Happy SIM` oder eine Produkt-ID.
3. Die gewünschten Angebote über **Auswählen** hinzufügen (maximal 12).
4. Eine passende Sub-ID setzen, z. B. `trilacheck-unlimited-advanced`.
5. Optional die dynamische Kostenübersicht aktivieren und die Gruppe veröffentlichen.
6. Den im Editor angezeigten Shortcode kopieren und im Beitrag in einen
   **Shortcode-Block** zwischen die Custom-HTML-Blöcke setzen.

Beispiel (123 durch die tatsächliche Gruppen-ID ersetzen):

```text
[trilacheck_mobile_deals gruppe="123"]
```

Spätere Änderungen erfolgen in der Gruppe: Angebote entfernen/hinzufügen und
speichern. Der Shortcode bleibt derselbe, auch wenn sich Produkt-IDs ändern.
Eine Gruppe kann in mehreren Beiträgen verwendet werden; Änderungen gelten
dann überall. Neue Gruppen verändern bestehende Beiträge nicht automatisch.
Pro Seite bleibt wie bisher ein Vergleich möglich.

Die Suche und Links laufen serverseitig über den vorhandenen API-Schlüssel.
Nur Administratoren können Gruppen verwalten. Die Gruppe selbst ist keine
öffentliche, indexierbare Landingpage. Es werden ausschließlich ausgewählte,
verfügbare Produkte mit gültigem Partnerlink ausgegeben. Abgelaufene Produkte
werden als fehlend gemeldet, nicht durch andere Tarife ersetzt. Ein API-Ausfall
überschreibt die gespeicherte Auswahl nicht.

## Unlimited umstellen

Eine Gruppe mit den Angeboten **60612 / Unlimited Advanced** und
**60613 / Unlimited Advanced Flex** erstellen. Sub-ID
`trilacheck-unlimited-advanced` verwenden und den bisherigen Unlimited-Shortcode
einmalig gegen den Gruppen-Shortcode austauschen.

Die dynamische Tabelle und die Karten verwenden dieselbe API-Antwort. Sie
berücksichtigen auch Preisphasen und beziehen die Gesamtkosten auf 24 Monate
Nutzung. Das ist bei Flex ein Vergleichsszenario, keine Mindestlaufzeit.
Bonuskonditionen bleiben in den Tarifdetails sichtbar.

Statische Preisangaben und die manuell geschriebene Kostentabelle aus den
Custom-HTML-Blöcken entfernen, sobald die dynamische Übersicht verwendet wird.
Auch FAQ, Meta Description und Excerpt möglichst ohne feste Preise formulieren.
Die redaktionelle Erklärung bleibt im Beitrag. Sie muss weiterhin geprüft
werden, wenn neue Angebote andere Vertragsbedingungen haben.

## Redaktionelles Datum

Im Beitragseditor steht die Box **Redaktionelle Aktualisierung**. Nur wenn
**Dieses Speichern als redaktionelle Aktualisierung markieren** angehakt ist
und der veröffentlichte Beitrag gespeichert wird, wird ein neues Datum gesetzt.
Bei Gutenberg ist die Box gegebenenfalls unterhalb des Inhalts oder in den
Editor-Einstellungen unter Bedienfeldern zu finden.

Der Artikelkopf zeigt dann automatisch **Aktualisiert am TT.MM.JJJJ** neben
der ursprünglichen Veröffentlichung. Normales Speichern, Autosaves,
API-Abrufe und Gruppenspeicherungen ändern dieses Datum nicht. Yoast erhält
dasselbe redaktionelle Datum für `dateModified`; `datePublished` bleibt erhalten.
Manuelle „Aktualisiert“-Zeilen aus Custom HTML entfernen, um doppelte Daten zu vermeiden.

Die Gruppenangebote zeigen unabhängig davon den Zeitstempel des letzten
erfolgreichen API-Abrufs. Dieser bedeutet keine redaktionelle Prüfung.

## Cache und Veröffentlichung

API-Angebote werden fünf Minuten, der Suchkatalog eine Stunde zwischengespeichert.
Ein vorgeschalteter Seiten-/CDN-Cache kann die Ausgabe länger halten. Nach
Gruppenänderungen betroffene Beiträge im vorhandenen Cache leeren; für laufende
Angebotsseiten dessen TTL passend begrenzen. Dieses Feature ändert keine
Cache-Plugin-Konfiguration und stellt keine alten Preise als neu geprüft dar.

Vor der Veröffentlichung im Browser prüfen: gewünschte Karten, Preise,
Einmalkosten, Bedingungen und Partnerlinks. Die Prüfung der Bestellung endet
vor Eingabe oder Absenden persönlicher Daten.
