<?php
/**
 * Statuten definition: chapter => question blocks => fields + articles.
 * Article 'text' returns paragraphs separated by an empty line; '' hides the article.
 * {art:key} is replaced by the number of that article.
 * Keys are stored in saved variants: never rename them.
 */
defined( 'ABSPATH' ) || exit;

$bul = fn( string $list ) => implode( "\n", array_map( fn( $l ) => '• ' . $l, array_filter( array_map( 'trim', explode( "\n", $list ) ) ) ) );
$par = fn( ...$p ) => implode( "\n\n", array_filter( $p ) );
$yn  = [ 'yes' => 'Ja', 'no' => 'Nee' ];

$T  = fn( $l, $d = '' ) => [ 'label' => $l, 'type' => 'text', 'default' => $d ];
$L  = fn( $l ) => [ 'label' => $l, 'type' => 'textarea' ];
$N  = fn( $l, $min, $d ) => [ 'label' => $l, 'type' => 'number', 'min' => $min, 'default' => $d ];
$S  = fn( $l, array $o, $d = null ) => [ 'label' => $l, 'type' => 'select', 'options' => $o ] + ( $d === null ? [] : [ 'default' => $d ] );
$D  = fn( $l ) => [ 'label' => $l, 'type' => 'date' ];
$Q  = fn( $q, $fields, $articles, $help = null ) => compact( 'q', 'fields', 'articles' ) + ( $help ? [ 'help' => $help ] : [] );
$A  = fn( $title, $text ) => compact( 'title', 'text' );
$date  = fn( $d ) => date_i18n( 'd/m/Y', strtotime( $d ) );
$list  = fn( $intro, $v ) => trim( $v ) ? $intro . "\n" . $bul( $v ) : '';
$join  = fn( array $items ) => count( $items ) > 1 ? implode( ', ', array_slice( $items, 0, -1 ) ) . ' en ' . end( $items ) : ( $items[0] ?? '' );
$organ = [ 'het bestuursorgaan' => 'Bestuursorgaan', 'de algemene vergadering' => 'Algemene vergadering' ];
$send  = [ 'per brief of e-mail' => 'Brief of e-mail', 'per e-mail' => 'E-mail', 'per brief' => 'Brief', 'per aangetekend schrijven' => 'Aangetekend schrijven' ];
$maj   = [ '2/3' => '2/3', '3/4' => '3/4', '4/5' => '4/5' ];
$read  = [ 'none' => 'Enkel wie wettelijk inzage heeft', 'assoc' => 'Ook toegetreden leden', 'all' => 'Ook toegetreden leden en derden' ];
// fee article: one-off and/or yearly, each with a ceiling
$fee = function ( string $who, $once, $year, $by ) {
    $p = [];
    if ( $once > 0 ) $p[] = "$who betalen bij toetreding een eenmalige bijdrage die " . $by . " vaststelt en die maximum $once euro bedraagt.";
    if ( $year > 0 ) $p[] = "$who betalen een jaarlijkse bijdrage die " . $by . " vaststelt en die maximum $year euro per jaar bedraagt.";
    return $p ? implode( "\n\n", $p ) : "$who betalen geen bijdrage.";
};

$definition = [
'vereniging' => [ 'title' => 'De vereniging', 'questions' => [
    $Q( 'Wat is de naam van de vzw?', [ 'name' => $T( 'Naam' ), 'short' => $T( 'Afkorting (optioneel)' ) ], [
        'naam' => $A( 'Benaming', fn( $a ) => $par(
            "De vereniging draagt de naam \"{$a['name']}\"" . ( $a['short'] ? ", afgekort \"{$a['short']}\"" : '' ) . '.',
            'Alle akten, facturen, aankondigingen, bekendmakingen, brieven, orders, websites en andere stukken die uitgaan van de vzw vermelden de naam, onmiddellijk voorafgegaan of gevolgd door de woorden "vereniging zonder winstoogmerk" of de afkorting "vzw", samen met het adres van de zetel, het ondernemingsnummer, het woord "rechtspersonenregister" of de afkorting "RPR", de rechtbank van de zetel en, in voorkomend geval, het e-mailadres en de website en of de vzw in vereffening is.' ) ) ] ),
    $Q( 'Waar is de vzw gevestigd?', [
        'region'  => $S( 'Gewest', [ 'Vlaamse Gewest' => 'Vlaams Gewest', 'Waalse Gewest' => 'Waals Gewest', 'Brusselse Hoofdstedelijke Gewest' => 'Brussels Hoofdstedelijk Gewest' ] ),
        'address' => $T( 'Volledig adres (leeg = enkel het gewest, aanbevolen)' ),
        'move'    => $S( 'Zetel verplaatsen', [ 'board' => 'Bestuursorgaan mag dit', 'av' => 'Enkel de algemene vergadering' ] ),
    ], [ 'zetel' => $A( 'Zetel', fn( $a ) => $par(
        "De zetel van de vzw is gevestigd in het {$a['region']}" . ( $a['address'] ? ", op het adres {$a['address']}" : '' ) . '.',
        $a['move'] === 'board'
            ? 'Het bestuursorgaan is bevoegd om de zetel binnen België te verplaatsen, voor zover dit volgens de taalwetgeving niet tot een wijziging van de taal van de statuten verplicht. In het andere geval beslist de algemene vergadering met inachtneming van de vereisten voor een statutenwijziging.'
            : 'Alleen de algemene vergadering kan de zetel verplaatsen, met inachtneming van de vereisten voor een statutenwijziging.' ) ) ] ),
    $Q( 'Wat zijn het doel en de activiteiten van de vzw?', [ 'purpose' => $L( 'Belangeloos doel' ), 'activities' => $L( 'Activiteiten (één per lijn)' ) ], [
        'doel' => $A( 'Belangeloos doel en voorwerp', fn( $a ) => $par(
            "De vzw heeft als belangeloos doel:\n{$a['purpose']}",
            $list( 'Om dit doel te verwezenlijken heeft zij onder meer de volgende activiteiten tot voorwerp:', $a['activities'] ),
            'Daarnaast kan de vzw alle activiteiten verrichten die rechtstreeks of onrechtstreeks bijdragen tot haar doel en voorwerp, met inbegrip van commerciële en winstgevende activiteiten, waarvan de opbrengsten volledig bestemd worden voor het belangeloos doel.',
            'De vzw mag rechtstreeks noch onrechtstreeks enig vermogensvoordeel uitkeren of bezorgen aan de oprichters, de leden, de bestuurders of enige andere persoon, behalve voor het in de statuten bepaalde belangeloos doel. Elke verrichting in strijd met dit verbod is nietig.' ) ) ] ),
    $Q( 'Hoe lang zal de vzw bestaan?', [ 'end_date' => $D( 'Einddatum (optioneel)' ), 'project' => $T( 'Of: tot verwezenlijking van dit project (optioneel)' ) ], [
        'duur' => $A( 'Duur', fn( $a ) => $a['end_date']
            ? 'De vzw is opgericht voor een bepaalde duur en is van rechtswege ontbonden op ' . $date( $a['end_date'] ) . '.'
            : ( $a['project'] ? "De vzw is opgericht voor de verwezenlijking van het volgende project: {$a['project']}. Zij is van rechtswege ontbonden zodra dit verwezenlijkt is."
            : 'De vzw is opgericht voor onbepaalde duur en kan op elk ogenblik ontbonden worden.' ) ) ] ),
] ],

'reglementen' => [ 'title' => 'Reglementen', 'settings_only' => true, 'questions' => [
    $Q( 'Intern reglement en clubreglement', [
        'rules'           => $S( 'Mag het bestuursorgaan een intern reglement uitvaardigen?', $yn, 'yes' ),
        'rules_date'      => $D( 'Datum van de laatst goedgekeurde versie van het intern reglement (inclusief eventueel clubreglement, optioneel)' ) + [ 'show_if' => [ 'rules' => 'yes' ] ],
        'club_rules'      => $S( 'Heeft de vzw een extra clubreglement (voor toegetreden leden)?', $yn, 'no' ) + [ 'show_if' => [ 'rules' => 'yes' ] ],
        'club_rules_name' => $T( 'Naam clubreglement', 'clubreglement' ) + [ 'show_if' => [ 'rules' => 'yes', 'club_rules' => 'yes' ] ],
    ], [], [
        'title'      => 'Intern reglement en clubreglement',
        'paragraphs' => [
            'Het bestuursorgaan kan een intern reglement alleen uitvaardigen als de statuten daartoe de machtiging geven (art. 2:59 WVV). Het intern reglement en elke wijziging daarvan worden aan de leden meegedeeld overeenkomstig artikel 2:32 WVV of ter beschikking gesteld op de website van de vereniging.',
            'Een clubreglement voor toegetreden leden maakt integraal deel uit van het intern reglement. De rechten en plichten van toegetreden leden moeten uitsluitend in de statuten staan (art. 9:3 §2 WVV); het clubreglement kan alleen praktische regels uitwerken.',
            'De datum is optioneel. Laat je ze leeg, dan verwijzen de statuten algemeen naar de laatst goedgekeurde versie op de website en op de zetel.',
        ],
    ] ),
] ],

'leden' => [ 'title' => 'Leden', 'questions' => [
    $Q( "Telt de vzw enkel werkende leden of ook toegetreden leden?", [ 'associates' => $S( 'Ook toegetreden leden', $yn, 'no' ) ], [
        'soorten' => $A( 'Soorten leden', fn( $a ) => $a['associates'] === 'yes' ? "De vzw telt werkende leden (hierna 'leden') en toegetreden leden." : "De vzw telt enkel werkende leden (hierna 'leden'). Er zijn geen toegetreden leden." ) ], [
        'title'      => 'Werkende leden en toegetreden leden',
        'paragraphs' => [
            '<strong>Werkende leden:</strong> Deze groep wordt ook wel de “gewone leden”, “vaste leden” of “effectieve leden” genoemd. De officiële benaming in de nieuwe wetgeving is gewoon “leden”. Deze groep heeft stemrecht in de algemene vergadering. Het zijn deze leden die moeten bijgehouden worden in het ledenregister. De rechten en plichten van de leden worden enerzijds bepaald door de statuten van de vzw en anderzijds de wetgeving. Het zijn tevens ook de statuten die bepalen wie een werkend lid kan worden van de vzw. Indien er in de statuten niets specifiek geschreven staat, dan heeft het bestuursorgaan zelf de vrijheid om de leden te benoemen.',
            '<strong>Toegetreden leden:</strong> Dit zijn leden die zich bij de vzw hebben aangesloten met de bedoeling actief deel te nemen aan wat de vereniging organiseert of aanbiedt. In dit geval zijn de toegetreden leden van een voetbalclub, bijvoorbeeld de spelers die komen spelen in de club. Het is mogelijk dat deze leden wel lidgeld betalen. De toegetreden leden hebben GEEN stemrecht in de algemene vergadering en moeten niet in het ledenregister worden opgenomen. Hun rechten en plichten moeten uitsluitend in de statuten worden bepaald (art. 9:3 §2 WVV); een intern reglement (met inbegrip van een eventueel clubreglement) volstaat daarvoor niet.',
        ],
    ] ),
    $Q( 'Hoeveel leden telt de vzw?', [ 'min_members' => $N( 'Minimum aantal leden', 2, 3 ) ], [
        'aantal' => $A( 'Aantal leden', fn( $a ) => "De vzw telt minstens {$a['min_members']} leden." ) ] ),
    $Q( 'Hoe kan je lid worden van de vzw?', [
        'who'        => $S( 'Wie kan lid worden', [ 'Elke natuurlijke persoon' => 'Natuurlijke personen', 'Elke rechtspersoon' => 'Rechtspersonen', 'Elke natuurlijke persoon of rechtspersoon' => 'Beide' ] ),
        'conditions' => $L( 'Voorwaarden (één per lijn, optioneel)' ),
        'apply'      => $S( 'Aanvraag', [ 'schriftelijk' => 'Schriftelijk', 'per aangetekend schrijven' => 'Aangetekend schrijven' ] ),
        'admit_by'   => $S( 'Wie beslist', $organ ),
        'motivate'   => $S( 'Weigering motiveren', $yn, 'no' ),
        'reapply'    => $N( 'Nieuwe aanvraag na weigering, na (maanden, 0 = meteen)', 0, 12 ),
    ], [ 'toetreding' => $A( 'Toetreding van leden', fn( $a ) => $par(
        "{$a['who']} kan zich kandidaat stellen als lid en dient daartoe {$a['apply']} een aanvraag in bij het bestuursorgaan.",
        $list( 'De voorwaarden om als lid toe te treden zijn:', $a['conditions'] ),
        ( $a['rules'] ?? 'yes' ) === 'yes'
            ? 'Door toe te treden onderschrijven leden de statuten en het intern reglement, met inbegrip van latere wijzigingen.'
            : 'Door toe te treden onderschrijven leden de statuten, met inbegrip van latere wijzigingen.',
        ucfirst( $a['admit_by'] ) . ' beslist op de eerstvolgende vergadering over de aanvaarding. ' . ( $a['motivate'] === 'yes' ? 'Een weigering wordt gemotiveerd.' : 'Deze beslissing moet niet gemotiveerd worden.' ) . ' Tegen de beslissing is geen beroep mogelijk.',
        $a['reapply'] > 0 ? "Na een weigering kan een nieuwe aanvraag pas na {$a['reapply']} maanden worden ingediend." : '' ) ) ] ),
    $Q( 'Wat zijn de rechten en plichten van de leden?', [ 'extra_rights' => $L( 'Extra rechten (één per lijn)' ), 'extra_duties' => $L( 'Extra plichten (één per lijn)' ) ], [
        'rechten' => $A( 'Rechten en plichten van leden', fn( $a ) => $par(
            'Leden hebben de rechten en plichten die in het Wetboek van vennootschappen en verenigingen (WVV) en in deze statuten zijn vastgelegd.',
            ( $a['rules'] ?? 'yes' ) === 'yes' ? 'De leden zijn verplicht de statuten en het intern reglement na te leven.' : '',
            $list( 'Leden hebben daarnaast de volgende rechten:', $a['extra_rights'] ),
            $list( 'Leden hebben daarnaast de volgende plichten:', $a['extra_duties'] ),
            'Het bestuursorgaan houdt op de zetel een ledenregister bij, eventueel in elektronische vorm. Elk lid kan het register daar raadplegen na een schriftelijk verzoek aan het bestuursorgaan, met wie datum en uur worden afgesproken. Het register wordt niet verplaatst.' ) ) ] ),
    $Q( 'Moet een lid een bijdrage betalen?', [
        'once_fee' => $N( 'Eenmalig bij toetreding, maximum euro (0 = geen)', 0, 0 ),
        'max_fee'  => $N( 'Jaarlijks, maximum euro (0 = geen)', 0, 0 ),
        'fee_by'   => $S( 'Bedrag bepaald door', array_reverse( $organ ) ),
    ], [ 'bijdrage' => $A( 'Lidmaatschapsbijdrage', fn( $a ) => $fee( 'De leden', $a['once_fee'], $a['max_fee'], $a['fee_by'] ) ) ] ),
    $Q( 'Hoe eindigt het lidmaatschap van een lid?', [
        'resign_by'      => $S( 'Ontslag meedelen', $send ),
        'notice'         => $N( 'Opzegtermijn in maanden (0 = geen)', 0, 0 ),
        'suspend_resign' => $S( 'Ontslag opschorten als het minimum in het gedrang komt', $yn, 'yes' ),
        'auto_end'       => $L( 'Automatisch einde in deze gevallen (één per lijn, optioneel)' ),
        'secret'         => $S( 'Geheime stemming bij uitsluiting', $yn, 'yes' ),
        'suspension'     => $S( 'Bestuursorgaan kan een lid schorsen', $yn, 'yes' ),
    ], [
        'ontslag' => $A( 'Ontslagneming van leden', fn( $a ) => $par(
            "Elk lid kan op elk moment uittreden door dit {$a['resign_by']} mee te delen aan het bestuursorgaan." . ( $a['notice'] > 0 ? " De opzegtermijn bedraagt {$a['notice']} maanden." : '' ),
            $a['suspend_resign'] === 'yes' ? 'Daalt het aantal leden hierdoor onder het wettelijk minimum of het minimum van artikel {art:aantal}, dan wordt de ontslagneming opgeschort tot na een redelijke termijn in vervanging is voorzien.' : '',
            $list( 'Een lid wordt geacht ontslag te nemen in de volgende gevallen:', $a['auto_end'] ) ) ),
        'schorsing' => $A( 'Schorsing van leden', fn( $a ) => $a['suspension'] === 'yes' ? 'Handelt een lid in strijd met het doel van de vzw, dan kan het bestuursorgaan het lidmaatschap schorsen tot de algemene vergadering over de uitsluiting beslist.' : '' ),
        'uitsluiting' => $A( 'Uitsluiting van leden', fn( $a ) => $par(
            'Alleen de algemene vergadering kan een lid uitsluiten, met naleving van de aanwezigheids- en meerderheidsvereisten voor een statutenwijziging. De voorgestelde uitsluiting wordt in de oproeping vermeld.',
            'Het lid wordt vooraf op de hoogte gebracht van de motieven, wordt gehoord op de algemene vergadering en kan zich laten bijstaan.',
            $a['secret'] === 'yes' ? 'De stemming over de uitsluiting is geheim.' : '' ) ),
    ] ),
    $Q( 'Worden leden uitgesloten van rechten op het bezit van de vzw?', [
        'no_claim'        => $S( 'Uitdrukkelijk opnemen', $yn, 'yes' ),
        'claim_exception' => $T( 'Uitzondering voor teruggave van een inbreng (optioneel, laat juridisch nakijken)' ),
    ], [ 'bezit' => $A( 'Geen rechten op het bezit van de vzw', fn( $a ) => $a['no_claim'] === 'yes' ? $par(
        'Leden en toegetreden leden, alsook hun erfgenamen of rechtverkrijgenden, kunnen geen aanspraak maken op het bezit van de vzw en kunnen betaalde bijdragen niet terugvorderen' . ( $a['associates'] === 'yes' && ( $a['t_refund'] ?? 'no' ) === 'force' ? ', behoudens de terugbetaling bij overmacht zoals bepaald in artikel {art:t_einde}' : '' ) . '. Dit geldt tijdens het lidmaatschap, bij het einde ervan en bij ontbinding van de vzw.',
        $a['claim_exception'] ? "Uitzondering: {$a['claim_exception']}" : '' ) : '' ) ] ),
] ],

'toegetreden' => [ 'title' => 'Toegetreden leden', 'questions' => [
    $Q( 'Hoe kan je toegetreden lid worden van de vzw?', [
        't_who'          => $S( 'Wie kan toegetreden lid worden', [ 'natural' => 'Enkel natuurlijke personen', 'legal' => 'Enkel rechtspersonen', 'both' => 'Natuurlijke en rechtspersonen' ], 'both' ),
        't_admission'    => $S( 'Wijze van toetreding', [ 'application' => 'Na aanvraag en beslissing bestuursorgaan', 'automatic' => 'Automatisch door inschrijving en betaling' ], 'application' ),
        't_registration' => $S( 'Inschrijving', [ 'website' => 'Via de website', 'email' => 'Per e-mail', 'written' => 'Schriftelijk' ], 'website' ) + [ 'show_if' => [ 't_admission' => 'automatic' ] ],
        't_apply'        => $S( 'Aanvraag', [ 'schriftelijk' => 'Schriftelijk', 'mondeling of schriftelijk' => 'Mondeling of schriftelijk' ] ) + [ 'show_if' => [ 't_admission' => 'application' ] ],
        't_motivate'     => $S( 'Weigering motiveren', $yn, 'no' ) + [ 'show_if' => [ 't_admission' => 'application' ] ],
        't_reapply'      => $N( 'Nieuwe aanvraag na (maanden, 0 = meteen)', 0, 12 ) + [ 'show_if' => [ 't_admission' => 'application' ] ],
        't_conditions'   => $L( 'Voorwaarden (één per lijn, optioneel)' ),
    ], [ 't_toetreding' => $A( 'Toetreding van toegetreden leden', function ( $a ) use ( $par, $list, $join ) {
        if ( $a['associates'] !== 'yes' ) return '';
        $who  = [ 'natural' => 'Enkel natuurlijke personen kunnen toegetreden lid worden.', 'legal' => 'Enkel rechtspersonen kunnen toegetreden lid worden.', 'both' => 'Natuurlijke personen en rechtspersonen kunnen toegetreden lid worden.' ][ $a['t_who'] ?? 'both' ];
        $rules = ( $a['rules'] ?? 'yes' ) === 'yes';
        $club  = $rules && ( $a['club_rules'] ?? 'no' ) === 'yes';
        $docs  = [ 'deze statuten' ];
        if ( $rules ) $docs[] = 'het intern reglement' . ( $club ? ', met inbegrip van het {clubreglement}' : '' );
        $docs = $join( $docs );
        if ( ( $a['t_admission'] ?? 'application' ) === 'automatic' ) {
            $how     = [ 'website' => 'via de website van de vereniging', 'email' => 'per e-mail', 'written' => 'schriftelijk' ][ $a['t_registration'] ?? 'website' ];
            $has_fee = $a['t_once_fee'] > 0 || $a['t_fee'] > 0;
            return $par(
                $who,
                $has_fee
                    ? "Toetreding gebeurt automatisch door inschrijving {$how} en betaling van de bijdrage. Het toegetreden lidmaatschap vangt aan op de datum waarop de vereniging de betaling ontvangt."
                    : "Toetreding gebeurt automatisch door inschrijving {$how}. Het toegetreden lidmaatschap vangt aan op de datum van inschrijving.",
                $list( 'De voorwaarden zijn:', $a['t_conditions'] ),
                "Door toe te treden aanvaardt het toegetreden lid {$docs}."
            );
        }
        return $par(
            $who,
            "Wie toegetreden lid wil worden, dient {$a['t_apply']} een aanvraag in bij het bestuursorgaan, dat over de aanvaarding beslist. " . ( $a['t_motivate'] === 'yes' ? 'Een weigering wordt gemotiveerd.' : 'Deze beslissing moet niet gemotiveerd worden.' ),
            $list( 'De voorwaarden zijn:', $a['t_conditions'] ),
            "Door toe te treden aanvaardt het toegetreden lid {$docs}.",
            $a['t_reapply'] > 0 ? "Na een weigering kan een nieuwe aanvraag pas na {$a['t_reapply']} maanden worden ingediend." : ''
        );
    } ) ], [
        'title'      => 'Toegetreden leden en het WVV',
        'paragraphs' => [
            'De statuten bepalen onder welke voorwaarden iemand toegetreden lid is en welke rechten en plichten hij heeft. Die rechten en plichten moeten uitsluitend in de statuten staan (art. 9:3 §2 WVV); een intern reglement (met inbegrip van een eventueel clubreglement) volstaat daarvoor niet.',
            'Toegetreden leden hebben geen stemrecht, maken geen deel uit van de algemene vergadering en hoeven niet in het ledenregister te worden opgenomen.',
            'Automatische toetreding via inschrijving en betaling is toegelaten: de statuten kunnen de toetredingsvoorwaarden en -formaliteiten zelf bepalen, zonder beslissing van het bestuursorgaan.',
            'Een termijn van bijvoorbeeld 12 maanden die van rechtswege eindigt en enkel door betaling wordt verlengd, moet in de statuten staan.',
        ],
    ] ),
    $Q( 'Wat zijn de rechten en plichten van de toegetreden leden?', [
        't_rights' => $L( 'Aanvullende rechten en plichten (één per lijn)' ),
    ], [
        't_rechten' => $A( 'Rechten en plichten van toegetreden leden', function ( $a ) use ( $par, $list ) {
            if ( $a['associates'] !== 'yes' ) return '';
            $rules       = ( $a['rules'] ?? 'yes' ) === 'yes';
            $club        = $rules && ( $a['club_rules'] ?? 'no' ) === 'yes';
            $obligations = $rules
                ? 'De toegetreden leden zijn verplicht de statuten en het intern reglement na te leven. '
                    . ( $club
                        ? 'Het {clubreglement} maakt integraal deel uit van het intern reglement en bevat de praktische regels over de organisatie van de activiteiten, het gebruik van de infrastructuur, de veiligheid en het gedrag van de leden.'
                        : 'Het intern reglement bevat de praktische regels over de organisatie van de activiteiten, het gebruik van de infrastructuur, de veiligheid en het gedrag van de leden.' )
                : '';
            return $par(
                'Toegetreden leden hebben geen stemrecht en hebben uitsluitend de rechten en plichten die in deze statuten zijn bepaald.',
                $obligations,
                $list( 'Het gaat daarnaast om:', $a['t_rights'] )
            );
        } ) ] ),
    $Q( 'Moet een toegetreden lid een bijdrage betalen?', [
        't_once_fee' => $N( 'Eenmalig, maximum euro (0 = geen)', 0, 0 ), 't_fee' => $N( 'Jaarlijks, maximum euro (0 = geen)', 0, 0 ),
        't_fee_by'   => $S( 'Bedrag bepaald door', array_reverse( $organ ) ),
    ], [ 't_bijdrage' => $A( 'Bijdrage van toegetreden leden', fn( $a ) => $a['associates'] !== 'yes' ? '' : $par(
        $fee( 'De toegetreden leden', $a['t_once_fee'], $a['t_fee'], $a['t_fee_by'] ),
        ( $a['t_fee'] > 0 && $a['t_term'] > 0 ) ? "De bijdrage geldt per lidmaatschapsjaar van {$a['t_term']} maanden." : '' ) ) ] ),
    $Q( 'Hoe eindigt het lidmaatschap van een toegetreden lid?', [
        't_term'           => $N( 'Duur lidmaatschap in maanden (0 = onbepaalde duur)', 0, 0 ),
        't_renewal'        => $S( 'Verlenging', [ 'payment' => 'Enkel na betaling van de volgende bijdrage', 'tacit' => 'Stilzwijgend, tenzij tijdig opgezegd' ], 'payment' ) + [ 'show_if' => [ 't_term' => [ 'gt', 0 ] ] ],
        't_renewal_notice' => $N( 'Opzegging voor stilzwijgende verlenging, maanden vooraf', 0, 1 ) + [ 'show_if' => [ 't_term' => [ 'gt', 0 ], 't_renewal' => 'tacit' ] ],
        't_reminder'       => $N( 'Verwittiging vóór einde termijn, dagen vooraf (0 = geen)', 0, 30 ) + [ 'show_if' => [ 't_term' => [ 'gt', 0 ] ] ],
        't_board_end'      => $S( 'Bestuursorgaan kan lidmaatschap beëindigen', [ 'breach' => 'Ja, bij niet-nakoming verplichtingen of verstoring werking', 'anytime' => 'Ja, op elk moment', 'no' => 'Nee' ], 'breach' ),
        't_board_notice'   => $N( 'Opzegtermijn bij beëindiging door bestuur, dagen (0 = onmiddellijk)', 0, 0 ) + [ 'show_if' => [ 't_board_end' => 'breach' ] ],
        't_refund'         => $S( 'Terugbetaling van de bijdrage bij overmacht', [ 'no' => 'Nee', 'force' => 'Ja, pro rata' ], 'no' ),
        't_auto_end'       => $L( 'Automatisch einde in deze gevallen (één per lijn, optioneel)' ),
    ], [ 't_einde' => $A( 'Duur en einde van het toegetreden lidmaatschap', function ( $a ) use ( $par, $list ) {
        if ( $a['associates'] !== 'yes' ) return '';
        $p = [];
        if ( $a['t_term'] > 0 ) {
            $months = (int) $a['t_term'];
            $p[]    = "Het lidmaatschap van een toegetreden lid wordt aangegaan voor een termijn van {$months} maanden. Het vangt aan op de datum van toetreding en eindigt van rechtswege op het einde van die termijn, zonder dat daarvoor een opzegging of een beslissing van het bestuursorgaan nodig is.";
            if ( ( $a['t_renewal'] ?? 'payment' ) === 'tacit' ) {
                $notice = (int) ( $a['t_renewal_notice'] ?? 1 );
                $p[]    = "Het lidmaatschap wordt stilzwijgend verlengd met een nieuwe termijn van {$months} maanden, tenzij het lid of het bestuursorgaan minstens {$notice} " . ( $notice === 1 ? 'maand' : 'maanden' ) . ' vóór het einde van de termijn schriftelijk opzegt.';
            } elseif ( $a['t_fee'] > 0 ) {
                $p[] = 'Het lidmaatschap wordt na het einde van de termijn enkel verlengd indien het lid de bijdrage voor de volgende termijn betaalt. Bij laattijdige betaling vangt de nieuwe termijn aan op de datum waarop de vereniging de betaling ontvangt.';
            } else {
                $p[] = 'Het lidmaatschap wordt niet stilzwijgend verlengd. Voor een nieuwe termijn is een nieuwe toetreding nodig.';
            }
            if ( $a['t_reminder'] > 0 ) {
                $days = (int) $a['t_reminder'];
                $p[]  = "Het bestuursorgaan verwittigt het lid ten minste {$days} " . ( $days === 1 ? 'dag' : 'dagen' ) . ' vóór het einde van de termijn. Het uitblijven van die verwittiging verlengt het lidmaatschap niet.';
            }
        } else {
            $p[] = 'Het lidmaatschap van een toegetreden lid is van onbepaalde duur.';
        }
        $p[] = 'Elk toegetreden lid kan op elk moment uittreden uit de vzw door zijn ontslag per brief of e-mail aan het bestuursorgaan bekend te maken. ' . ( ( $a['t_refund'] ?? 'no' ) === 'force'
            ? 'Betaalde bijdragen worden niet terugbetaald, behalve pro rata in geval van overmacht. Het bestuursorgaan beoordeelt of er sprake is van overmacht.'
            : 'Betaalde bijdragen worden niet terugbetaald.' );
        if ( ( $a['t_board_end'] ?? 'breach' ) === 'breach' ) {
            $notice      = (int) ( $a['t_board_notice'] ?? 0 );
            $obligations = 'zijn verplichtingen uit deze statuten';
            if ( ( $a['rules'] ?? 'yes' ) === 'yes' ) $obligations .= ' of het intern reglement';
            $p[]         = "Het bestuursorgaan kan het lidmaatschap van een toegetreden lid beëindigen indien het lid {$obligations} niet nakomt, niet langer voldoet aan de voorwaarden om toegetreden lid te zijn, of het goede verloop van de activiteiten ernstig verstoort. De beslissing wordt schriftelijk en gemotiveerd meegedeeld" . ( $notice > 0 ? " en gaat in na een opzegtermijn van {$notice} " . ( $notice === 1 ? 'dag' : 'dagen' ) . '.' : ' en gaat onmiddellijk in.' );
        } elseif ( ( $a['t_board_end'] ?? 'breach' ) === 'anytime' ) {
            $p[] = 'Het bestuursorgaan kan het lidmaatschap van een toegetreden lid op elk moment beëindigen.';
        }
        $p[]   = $list( 'Een toegetreden lid wordt geacht ontslag te nemen in de volgende gevallen:', $a['t_auto_end'] );
        $death = [];
        if ( ( $a['t_who'] ?? 'both' ) !== 'legal' ) $death[] = 'overlijden van het toegetreden lid';
        if ( ( $a['t_who'] ?? 'both' ) !== 'natural' ) $death[] = 'ontbinding, faillissement of vereffening van het toegetreden lid';
        if ( $death ) $p[] = 'Het lidmaatschap eindigt van rechtswege bij ' . implode( ' of ', $death ) . '.';
        return $par( ...$p );
    } ) ], [
        'title'      => 'Duur, verlenging en einde',
        'paragraphs' => [
            'Een termijn van bijvoorbeeld 12 maanden met een einde van rechtswege moet in de statuten staan. Voorzie duidelijk of verlenging automatisch gebeurt of enkel na betaling.',
            'Een herinnering vóór het einde is nuttig, maar maakt geen voorwaarde van het einde als de statuten dat uitdrukkelijk zeggen.',
            'Het bestuursorgaan kan het lidmaatschap van toegetreden leden beëindigen als de statuten die bevoegdheid en de gronden ervan bepalen. Voor gewone leden geldt daarentegen de uitsluitingsprocedure van art. 9:23 WVV (alleen de AV).',
        ],
    ] ),
] ],

'av' => [ 'title' => 'Algemene vergadering', 'questions' => [
    $Q( 'Hoe wordt de algemene vergadering samengesteld?', [ 'av_chair' => $T( 'Voorzitterschap, bij afwezigheid opvolgers (leeg = niet opnemen)', 'de voorzitter van het bestuursorgaan, bij diens afwezigheid door de oudste aanwezige bestuurder' ) ], [
        'av_samenstelling' => $A( 'Samenstelling', fn( $a ) => $par( 'De algemene vergadering bestaat uit alle leden.', $a['av_chair'] ? "Zij wordt voorgezeten door {$a['av_chair']}." : '' ) ) ] ),
    $Q( 'Wat zijn de bevoegdheden van de algemene vergadering?', [ 'av_powers' => $L( 'Extra bevoegdheden (één per lijn)' ) ], [
        'av_bevoegdheden' => $A( 'Bevoegdheden', fn( $a ) => "Alleen de algemene vergadering is bevoegd voor:\n" . $bul( "de wijziging van de statuten\nde benoeming en afzetting van de bestuurders en het bepalen van hun eventuele bezoldiging\nde benoeming en afzetting van de commissaris en het bepalen van zijn bezoldiging\nde kwijting aan de bestuurders en de commissaris en het instellen van de verenigingsvordering tegen hen\nde goedkeuring van de jaarrekening en de begroting\nde ontbinding van de vereniging\nde uitsluiting van een lid\nde omzetting van de vzw in een ivzw, een coöperatieve vennootschap erkend als sociale onderneming of een erkende coöperatieve vennootschap sociale onderneming\nhet doen of aanvaarden van een inbreng om niet van een algemeenheid\nalle andere gevallen die de wet of deze statuten bepalen\n" . $a['av_powers'] ) ) ] ),
    $Q( 'Wanneer kan of moet de algemene vergadering bijeengeroepen worden?', [
        'av_day'     => $T( 'Vaste dag voor de jaarvergadering, bv. 15 maart (optioneel, binnen 6 maanden na het boekjaar)' ),
        'av_fixed'   => $L( 'Vaste tijdstippen voor bijzondere vergaderingen (één per lijn, optioneel)' ),
        'av_request' => $N( 'Bijeenroeping op vraag van 1/N van de leden (N, wettelijk minstens 5)', 5, 5 ),
    ], [ 'av_wanneer' => $A( 'Vergaderingen', fn( $a ) => $par(
        'De gewone algemene vergadering wordt minstens eenmaal per jaar gehouden, binnen zes maanden na afsluiting van het boekjaar' . ( $a['av_day'] ? ", op {$a['av_day']}" : '' ) . '.',
        "Het bestuursorgaan roept de algemene vergadering bijeen in de gevallen bepaald door de wet of deze statuten, wanneer het dit nodig acht, of wanneer minstens 1/{$a['av_request']} van de leden erom vraagt. In dat laatste geval gebeurt de oproeping binnen eenentwintig dagen na het verzoek en vindt de vergadering uiterlijk op de veertigste dag na het verzoek plaats.",
        $list( 'Daarnaast worden vergaderingen gehouden op:', $a['av_fixed'] ) ) ) ] ),
    $Q( 'Hoe gebeurt de oproeping van de algemene vergadering?', [
        'av_term'     => $N( 'Termijn in dagen (minstens 15)', 15, 15 ),
        'av_send'     => $S( 'Oproeping', [ 'per e-mail' => 'E-mail' ] + $send ),
        'av_invite_t' => $S( 'Toegetreden leden uitnodigen (zonder stemrecht)', $yn, 'no' ),
        'av_agenda'   => $N( 'Agendapunt op vraag van 1/N van de leden (N, wettelijk minstens 20)', 20, 20 ),
        'av_agendad'  => $N( 'Agendapunt indienen, dagen vooraf', 1, 15 ),
    ], [ 'av_oproeping' => $A( 'Oproeping en agenda', fn( $a ) => $par(
        "De oproeping wordt minstens {$a['av_term']} dagen vóór de vergadering {$a['av_send']} verstuurd aan alle leden, bestuurders en de commissaris" . ( $a['associates'] === 'yes' && $a['av_invite_t'] === 'yes' ? ', alsook aan de toegetreden leden, die geen stemrecht hebben' : '' ) . '. Zij vermeldt datum, uur, plaats en agenda.',
        'Wie erom vraagt, ontvangt onverwijld en kosteloos een kopie van de stukken die volgens het WVV aan de algemene vergadering worden voorgelegd.',
        "Elk voorstel dat door minstens 1/{$a['av_agenda']} van de leden is ondertekend en minstens {$a['av_agendad']} dagen vóór de vergadering aan het bestuursorgaan is bezorgd, wordt op de agenda geplaatst." ) ) ] ),
    $Q( 'Hoe verloopt de algemene vergadering?', [
        'av_register' => $N( 'Vooraf inschrijven, dagen (0 = niet nodig)', 0, 0 ),
        'av_id'       => $S( 'Legitimatie', [ '' => 'Niet nodig', 'de lidkaart' => 'Lidkaart', 'de identiteitskaart' => 'Identiteitskaart', 'de lidkaart en de identiteitskaart' => 'Beide' ] ),
        'av_quorum'   => $T( 'Algemeen aanwezigheidsquorum, bv. 1/4 (leeg = geen)' ),
        'q_change'    => $S( 'Quorum voor statutenwijziging, uitsluiting en ontbinding', $maj ),
    ], [
        'av_verloop' => $A( 'Verloop', fn( $a ) => $par(
            $a['av_register'] > 0 ? "Leden schrijven zich minstens {$a['av_register']} dagen vooraf schriftelijk in." : '',
            $a['av_id'] ? "Bij de toegang tonen zij {$a['av_id']}." : '',
            'De bestuurders en de commissaris beantwoorden de vragen over de agendapunten die de leden vooraf of tijdens de vergadering stellen, behalve wanneer het antwoord de vereniging zou schaden of een geheimhoudingsplicht zou schenden.' ) ),
        'av_quorum' => $A( 'Aanwezigheidsquorum', fn( $a ) => $par(
            $a['av_quorum'] ? "De algemene vergadering kan slechts geldig beraadslagen als minstens {$a['av_quorum']} van de leden aanwezig of vertegenwoordigd is." : 'De algemene vergadering kan geldig beraadslagen ongeacht het aantal aanwezige of vertegenwoordigde leden, behalve wanneer de wet of deze statuten anders bepalen.',
            "Voor een statutenwijziging, de uitsluiting van een lid en de ontbinding moet minstens {$a['q_change']} van de leden aanwezig of vertegenwoordigd zijn. Is dat niet zo, dan kan een tweede vergadering geldig beslissen ongeacht het aantal aanwezigen. Die wordt niet binnen vijftien dagen na de eerste gehouden." ) ),
    ] ),
    $Q( 'Hoe verloopt de stemming op de algemene vergadering?', [
        'proxy_who'  => $S( 'Volmacht aan', [ 'een ander lid' => 'Enkel leden', 'een ander lid of een derde' => 'Ook niet-leden' ] ),
        'proxies'    => $N( 'Volmachten per persoon', 1, 1 ),
        'tie'        => $T( 'Doorslaggevende stem bij staking (leeg = voorstel verworpen)' ),
        'secret_req' => $T( 'Geheime stemming op vraag van (deel van de aanwezigen)', '2/3' ),
        'm_board'    => $S( 'Benoeming en afzetting bestuurders', [ 'gewone meerderheid' => 'Gewone meerderheid', 'een meerderheid van 2/3' => '2/3' ] ),
        'm_change'   => $S( 'Statutenwijziging en uitsluiting', $maj ),
        'm_purpose'  => $S( 'Doel, voorwerp en ontbinding', [ '4/5' => '4/5' ] ),
    ], [ 'av_stemming' => $A( 'Stemming', fn( $a ) => $par(
        "Elk lid heeft één stem. Een lid kan zich door een volmacht laten vertegenwoordigen door {$a['proxy_who']}. Niemand kan meer dan {$a['proxies']} volmacht(en) dragen.",
        'Beslissingen worden genomen bij gewone meerderheid, tenzij de wet of deze statuten anders bepalen. ' . ( $a['tie'] ? "Bij staking van stemmen is de stem van {$a['tie']} doorslaggevend." : 'Bij staking van stemmen is het voorstel verworpen.' ),
        "Voor de benoeming en afzetting van bestuurders geldt {$a['m_board']}. Een statutenwijziging en de uitsluiting van een lid vereisen {$a['m_change']} van de uitgebrachte stemmen. Een wijziging van het voorwerp of het belangeloos doel en de ontbinding vereisen {$a['m_purpose']} van de uitgebrachte stemmen. Bij deze bijzondere meerderheden tellen onthoudingen noch in de teller noch in de noemer mee.",
        $a['secret_req'] ? "Op vraag van {$a['secret_req']} van de aanwezige of vertegenwoordigde leden is de stemming geheim." : '' ) ) ] ),
    $Q( 'Hoe worden de notulen opgemaakt en bekendgemaakt?', [
        'av_publish' => $S( 'Leden informeren', [ 'door toezending van een kopie van de notulen' => 'Kopie van de notulen', 'door publicatie in het tijdschrift' => 'Tijdschrift', 'door publicatie op de website' => 'Website' ] ),
        'av_read'    => $S( 'Inzage voor anderen', $read ),
    ], [ 'av_notulen' => $A( 'Notulen', fn( $a ) => $par(
        "Van de beslissingen worden notulen opgemaakt die op de zetel worden bewaard en die elk lid kan inkijken. De leden worden van de beslissingen op de hoogte gebracht {$a['av_publish']}.",
        [ 'none' => '', 'assoc' => 'Ook toegetreden leden hebben inzagerecht.', 'all' => 'Ook toegetreden leden en derden hebben inzagerecht.' ][ $a['av_read'] ] ) ) ] ),
] ],

'bestuur' => [ 'title' => 'Bestuur en vertegenwoordiging', 'questions' => [
    $Q( 'Hoe wordt het bestuursorgaan samengesteld?', [
        'min_dir'        => $N( 'Minimum aantal bestuurders', 3, 3 ),
        'dir_conditions' => $L( 'Voorwaarden om bestuurder te worden (één per lijn, optioneel)' ),
        'term'           => $N( 'Mandaat in jaren (0 = onbepaalde duur)', 0, 5 ),
        'reelect'        => $T( 'Herbenoembaar', 'onbeperkt' ),
        'paid'           => $S( 'Bezoldigd', $yn, 'no' ),
        'functions'      => $T( 'Functies (leeg = niet opnemen)', 'voorzitter, secretaris en penningmeester' ),
        'chair'          => $T( 'Wie zit voor (leeg = niet opnemen)', 'de voorzitter' ),
    ], [ 'b_samenstelling' => $A( 'Samenstelling van het bestuursorgaan', fn( $a ) => $par(
        "De vzw wordt bestuurd door een bestuursorgaan van minstens {$a['min_dir']} bestuurders." . ( $a['min_members'] < 3 ? ' Zolang de vzw minder dan drie leden telt, volstaan twee bestuurders.' : '' ),
        $list( 'Om bestuurder te worden gelden de volgende voorwaarden:', $a['dir_conditions'] ),
        'De algemene vergadering benoemt de bestuurders voor ' . ( $a['term'] > 0 ? "een termijn van {$a['term']} jaar" : 'onbepaalde duur' ) . '. ' . ( $a['reelect'] === 'neen' || $a['reelect'] === '0' ? 'Zij zijn niet herbenoembaar.' : ( $a['term'] > 0 ? "Zij zijn {$a['reelect']} herbenoembaar." : '' ) ),
        $a['paid'] === 'yes' ? 'Het mandaat is bezoldigd. De algemene vergadering bepaalt de vergoeding.' : 'Het mandaat is onbezoldigd. Bewezen kosten worden vergoed.',
        $a['functions'] ? "De bestuurders verdelen onder elkaar de functies van {$a['functions']}." : '',
        $a['chair'] ? "Het bestuursorgaan wordt voorgezeten door {$a['chair']}." : '' ) ) ] ),
    $Q( 'Kunnen bestuurders gecoöpteerd worden?', [ 'coopt' => $S( 'Coöptatie', $yn, 'yes' ) ], [
        'b_cooptatie' => $A( 'Coöptatie', fn( $a ) => $a['coopt'] === 'yes' ? 'Valt een mandaat voortijdig open, dan kunnen de overblijvende bestuurders een nieuwe bestuurder coöpteren. De eerstvolgende algemene vergadering moet dit bevestigen. Bij bevestiging doet de bestuurder het mandaat van zijn voorganger uit, tenzij de algemene vergadering anders beslist. Zonder bevestiging eindigt het mandaat na die vergadering.' : '' ) ] ),
    $Q( 'Wat zijn de bevoegdheden van het bestuursorgaan?', [
        'limits'     => $L( 'Interne beperkingen, enkel met toestemming van de AV (één per lijn)' ),
        'signers'    => $N( 'Vertegenwoordiging door hoeveel bestuurders samen (1 = alleen)', 1, 1 ),
        'ext_limits' => $L( 'Beperkingen op de vertegenwoordiging (één per lijn)' ),
    ], [
        'b_bevoegdheden' => $A( 'Bevoegdheden', fn( $a ) => $par(
            'Het bestuursorgaan is bevoegd voor alle handelingen die nodig of dienstig zijn voor het voorwerp en het doel van de vzw, behalve die waarvoor de wet of deze statuten de algemene vergadering bevoegd maken.',
            $list( 'Enkel met toestemming van de algemene vergadering kan het beslissen over:', $a['limits'] ),
            trim( $a['limits'] ) ? 'Deze beperkingen kunnen niet aan derden worden tegengeworpen.' : '' ) ),
        'b_reglement' => $A( 'Reglementen', function ( $a ) use ( $par, $date ) {
            if ( ( $a['rules'] ?? 'yes' ) !== 'yes' ) return '';
            $club    = ( $a['associates'] ?? 'no' ) === 'yes' && ( $a['club_rules'] ?? 'no' ) === 'yes';
            $doc     = 'het intern reglement' . ( $club ? ' (met inbegrip van het {clubreglement})' : '' );
            $subject = 'Het intern reglement' . ( $club ? ' (met inbegrip van het {clubreglement})' : '' ) . ' en elke wijziging daarvan';
            $p       = [
                'Het bestuursorgaan is gemachtigd om een intern reglement uit te vaardigen.'
                    . ( $club ? ' Het kan daarbij een extra clubreglement voor de toegetreden leden vaststellen; dat clubreglement maakt integraal deel uit van het intern reglement.' : '' ),
                $subject . ' worden aan de leden meegedeeld overeenkomstig artikel 2:32 WVV of ter beschikking gesteld op de website van de vereniging. Het intern reglement mag niet strijdig zijn met dwingende wetsbepalingen of deze statuten en bevat geen bepalingen over materies waarvoor het WVV een statutaire bepaling vereist. Het intern reglement is bindend voor de leden.',
            ];
            $version = 'De statuten verwijzen naar de laatst goedgekeurde versie van ' . $doc;
            $p[]     = $a['rules_date']
                ? $version . ', die dateert van ' . $date( $a['rules_date'] ) . ' en die op de website van de vereniging is gepubliceerd en ter inzage ligt op de zetel.'
                : $version . ', die met vermelding van de datum van goedkeuring op de website van de vereniging is gepubliceerd en ter inzage ligt op de zetel.';
            $p[]     = 'Het bestuursorgaan kan deze verwijzing in de statuten aanpassen en openbaar maken.';
            return $par( ...$p );
        } ),
        'b_vertegenwoordiging' => $A( 'Vertegenwoordiging', fn( $a ) => $par(
            'Het bestuursorgaan vertegenwoordigt als college de vzw in en buiten rechte. Daarnaast wordt de vzw geldig vertegenwoordigd door ' . ( $a['signers'] > 1 ? "{$a['signers']} bestuurders die gezamenlijk handelen." : 'één bestuurder die alleen handelt.' ),
            $list( 'Intern geldt de toestemming van de algemene vergadering als voorwaarde voor:', $a['ext_limits'] ),
            'Er kunnen gevolmachtigden worden aangesteld, enkel voor bijzondere en beperkte volmachten.' ) ),
    ] ),
    $Q( 'Wanneer en hoe wordt het bestuursorgaan opgeroepen?', [
        'ask'     => $S( 'Verzoek richten aan', [ 'de voorzitter' => 'Voorzitter', 'de secretaris' => 'Secretaris' ] ),
        'caller'  => $T( 'Wie roept samen (leeg = niet opnemen)', 'de voorzitter' ),
        'b_term'  => $N( 'Termijn in dagen (0 = geen termijn)', 0, 1 ) + [ 'show_if' => [ 'caller' => [ 'notempty' ] ] ],
        'b_send'  => $S( 'Oproeping', [ '' => 'Niet opnemen' ] + $send ) + [ 'show_if' => [ 'caller' => [ 'notempty' ] ] ],
        'agenda'  => $T( 'Wie stelt de agenda op (leeg = niet opnemen)' ),
    ], [ 'b_oproeping' => $A( 'Vergaderingen van het bestuursorgaan', fn( $a ) => $par(
        "Het bestuursorgaan vergadert zo vaak als het belang van de vzw vereist en wanneer een bestuurder erom vraagt bij {$a['ask']}.",
        $a['caller'] ? "De oproeping gebeurt door {$a['caller']}" . ( $a['b_send'] ? " {$a['b_send']}" : '' ) . ( $a['b_term'] > 0 ? ", minstens {$a['b_term']} dag(en) vooraf" : '' ) . '.' : '',
        $a['agenda'] ? "De agenda wordt opgesteld door {$a['agenda']}." : '' ) ) ] ),
    $Q( 'Hoe wordt er geldig beraadslaagd en gestemd?', [
        'b_quorum' => $T( 'Aanwezigheidsquorum (leeg = geen)', 'de meerderheid' ),
        'b_maj'    => $T( 'Meerderheid', 'gewone meerderheid' ),
        'b_tie'    => $T( 'Doorslaggevende stem bij staking (leeg = verworpen)' ),
        'written'  => $S( 'Eenparige schriftelijke besluiten mogelijk', $yn, 'yes' ),
    ], [
        'b_stemming' => $A( 'Beraadslaging en stemming', fn( $a ) => $par(
            $a['b_quorum'] ? "Het bestuursorgaan beraadslaagt geldig als minstens {$a['b_quorum']} van de bestuurders aanwezig of vertegenwoordigd is." : 'Er is geen aanwezigheidsquorum.',
            "Besluiten worden genomen bij {$a['b_maj']} van de uitgebrachte stemmen. " . ( $a['b_tie'] ? "Bij staking van stemmen is de stem van {$a['b_tie']} doorslaggevend." : 'Bij staking van stemmen is het voorstel verworpen.' ),
            $a['written'] === 'yes' ? 'Besluiten kunnen bij eenparig schriftelijk akkoord van alle bestuurders worden genomen.' : '' ) ),
        'b_belang' => $A( 'Tegenstrijdig belang', fn( $a ) => $par(
            'Heeft een bestuurder een rechtstreeks of onrechtstreeks belang van vermogensrechtelijke aard dat strijdig is met dat van de vzw, dan meldt hij dit vóór de beslissing. Zijn verklaring en toelichting komen in de notulen. Hij neemt niet deel aan de beraadslaging of de stemming.',
            'Heeft de meerderheid van de aanwezige of vertegenwoordigde bestuurders zo een belang, dan wordt de beslissing aan de algemene vergadering voorgelegd. Deze regeling geldt niet voor gebruikelijke verrichtingen onder marktvoorwaarden.' ) ),
    ] ),
    $Q( 'Hoe wordt het verslag van het bestuursorgaan bekendgemaakt?', [ 'b_read' => $S( 'Inzage voor anderen', $read ) ], [
        'b_verslag' => $A( 'Verslag', fn( $a ) => $par(
            'Van de vergaderingen worden notulen opgemaakt, ondertekend door de voorzitter en de bestuurders die erom vragen, en bewaard op de zetel. Bestuurders en leden hebben inzagerecht.',
            [ 'none' => '', 'assoc' => 'Ook toegetreden leden hebben inzagerecht.', 'all' => 'Ook toegetreden leden en derden hebben inzagerecht.' ][ $a['b_read'] ] ) ) ] ),
    $Q( 'Hoe eindigt het mandaat van een bestuurder?', [ 'dismiss_secret' => $S( 'Geheime stemming bij afzetting', $yn, 'yes' ) ], [
        'b_einde' => $A( 'Einde van het mandaat', fn( $a ) => $par(
            'Het mandaat eindigt bij het verstrijken van de termijn, door ontslag, afzetting of overlijden.',
            'Een bestuurder neemt schriftelijk ontslag. Daalt het aantal bestuurders daardoor onder het minimum, dan blijft hij in functie tot redelijkerwijze in vervanging kon worden voorzien.',
            'De algemene vergadering kan een bestuurder op elk moment afzetten, met de meerderheid bepaald in artikel {art:av_stemming}.' . ( $a['dismiss_secret'] === 'yes' ? ' Deze stemming is geheim.' : '' ) ) ) ] ),
] ],

'dagelijks' => [ 'title' => 'Dagelijks bestuur', 'questions' => [
    $Q( 'Dagelijks bestuur', [
        'daily'       => $S( 'Heeft het bestuursorgaan een orgaan van dagelijks bestuur aangesteld?', $yn, 'no' ),
        'daily_how'   => $S( 'Zij handelen', [ 'elk afzonderlijk' => 'Alleen', 'gezamenlijk' => 'Gezamenlijk', 'als college' => 'Als college' ] ) + [ 'show_if' => [ 'daily' => 'yes' ] ],
        'daily_limit' => $N( 'Zonder toestemming tot (euro, 0 = geen grens)', 0, 0 ) + [ 'show_if' => [ 'daily' => 'yes' ] ],
    ], [ 'dagelijks' => $A( 'Dagelijks bestuur', fn( $a ) => $a['daily'] !== 'yes' ? 'Er is geen afzonderlijk dagelijks bestuur aangesteld.' : $par(
        "Het bestuursorgaan kan het dagelijks bestuur, met de bijbehorende vertegenwoordiging, opdragen aan een of meer personen, die {$a['daily_how']} handelen.",
        'Het orgaan van dagelijks bestuur omvat de handelingen die niet verder reiken dan de behoeften van het dagelijks leven van de vzw, alsook die welke wegens hun minder belang of hun spoedeisend karakter de tussenkomst van het bestuursorgaan niet rechtvaardigen.',
        $a['daily_limit'] > 0 ? "Voor verbintenissen boven {$a['daily_limit']} euro is intern de toestemming van het bestuursorgaan nodig." : '' ) ) ] ),
] ],

'aansprakelijkheid' => [ 'title' => 'Aansprakelijkheid van bestuurders', 'questions' => [
    $Q( 'Welke aansprakelijkheid hebben bestuurders?', [], [
        'aansprakelijkheid' => $A( 'Aansprakelijkheid', fn( $a ) => 'De aansprakelijkheid van de bestuurders en dagelijkse bestuurders wordt geregeld door het WVV, in het bijzonder de artikelen 2:56 en 2:57, en door de andere toepasselijke wetgeving.' ) ] ),
] ],

'boekhouding' => [ 'title' => 'Boekjaar, jaarrekening en begroting', 'questions' => [
    $Q( 'Hoe verloopt het boekjaar?', [ 'fy_start' => $T( 'Begin', '1 januari' ), 'fy_end' => $T( 'Einde', '31 december' ), 'first_end' => $D( 'Afwijkend eerste boekjaar, einddatum (optioneel)' ) ], [
        'boekjaar' => $A( 'Boekjaar', fn( $a ) => $par( "Het boekjaar begint op {$a['fy_start']} en eindigt op {$a['fy_end']}.",
            $a['first_end'] ? 'Het eerste boekjaar begint op de dag van de oprichting en eindigt op ' . $date( $a['first_end'] ) . '.' : '' ) ) ] ),
    $Q( 'Hoe verloopt de goedkeuring van de jaarrekening en de begroting?', [], [
        'jaarrekening' => $A( 'Jaarrekening en begroting', fn( $a ) => $par(
            'De boekhouding wordt gevoerd overeenkomstig het WVV en zijn uitvoeringsbesluiten. Het bestuursorgaan legt de jaarrekening en de begroting ter goedkeuring voor aan de jaarlijkse algemene vergadering, die daarna bij afzonderlijke stemming beslist over de kwijting.',
            'De jaarrekening wordt binnen dertig dagen na goedkeuring neergelegd zoals de wet voorschrijft.' ) ) ] ),
    $Q( 'Hoe verloopt het toezicht door een commissaris?', [], [
        'commissaris' => $A( 'Commissaris', fn( $a ) => 'Wanneer de wet dit vereist, benoemt de algemene vergadering een commissaris onder de bedrijfsrevisoren, voor een hernieuwbare termijn van drie jaar, en bepaalt zij zijn bezoldiging.' ) ] ),
] ],

'ontbinding' => [ 'title' => 'Ontbinding en vereffening', 'questions' => [
    $Q( 'Hoe kan de vzw vrijwillig ontbonden worden?', [ 'liquidators' => $N( 'Aantal vereffenaars (0 = AV bepaalt)', 0, 0 ) ], [
        'ontbinding' => $A( 'Vrijwillige ontbinding', fn( $a ) => $par(
            'De algemene vergadering kan de vzw ontbinden onder dezelfde voorwaarden van aanwezigheid en meerderheid als voor een wijziging van het voorwerp of het belangeloos doel, met naleving van de procedure van het WVV.',
            'Zij benoemt ' . ( $a['liquidators'] > 0 ? "{$a['liquidators']} vereffenaar(s)" : 'een of meer vereffenaars' ) . ' en omschrijft hun opdracht. Vanaf de ontbinding vermeldt de vzw dat zij "in vereffening" is.' ) ) ] ),
    $Q( 'Gerechtelijke ontbinding', [ 'court_clause' => $S( 'Clausule opnemen', $yn, 'no' ) ], [
        'gerechtelijk' => $A( 'Gerechtelijke ontbinding', fn( $a ) => $a['court_clause'] === 'yes' ? 'De rechtbank kan de ontbinding van de vzw uitspreken in de gevallen en volgens de regels van het WVV.' : '' ) ] ),
    $Q( 'Ontbinding van rechtswege', [ 'auto_dissolve' => $L( 'Voorwaarden (één per lijn, optioneel)' ) ], [
        'rechtswege' => $A( 'Ontbinding van rechtswege', fn( $a ) => $list( 'De vzw is van rechtswege ontbonden in de volgende gevallen:', $a['auto_dissolve'] ) ) ] ),
    $Q( 'Wat is de bestemming van het netto-actief?', [ 'assets_to' => $T( 'Begunstigde (leeg = AV of vereffenaars beslissen)' ) ], [
        'bestemming' => $A( 'Bestemming van het vermogen', fn( $a ) => $a['assets_to']
            ? "Na vereffening gaat het netto-actief naar {$a['assets_to']}, voor een belangeloos doel."
            : 'Na vereffening beslist de algemene vergadering of beslissen de vereffenaars over de bestemming van het netto-actief. Het gaat naar een vereniging of stichting met een gelijkaardig belangeloos doel.' ) ] ),
] ],

'slot' => [ 'title' => 'Slot', 'questions' => [
    $Q( 'Welke wet is nog van toepassing?', [], [
        'slot' => $A( 'Slotbepaling', fn( $a ) => 'Voor alles wat deze statuten niet regelen, gelden het Wetboek van vennootschappen en verenigingen en zijn uitvoeringsbesluiten.' ) ] ),
] ],
];

// example values, shown in empty fields
$examples = [
    'name' => "bv. Bonheidense Hondenvrienden",
    'short' => "bv. BHV",
    'address' => "bv. Dorp 89, 2820 Bonheiden",
    'purpose' => "bv. het bevorderen van de hondensport in de ruimste zin",
    'activities' => "bv. lessen over opvoeden en africhten van honden\nhet organiseren van wedstrijden\nhet houden van lezingen\nhet ondersteunen van kynologische manifestaties",
    'project' => "bv. de organisatie van het eeuwfeest in 2030",
    'conditions' => "bv. minstens 18 jaar zijn\neen jaar actief zijn in de vereniging\nde statuten en het intern reglement aanvaarden",
    'extra_rights' => "bv. gratis deelnemen aan de lessen\nstemrecht op de algemene vergadering\nvoorrang bij inschrijving voor activiteiten",
    'extra_duties' => "bv. het intern reglement naleven\njaarlijks helpen op een activiteit\nde lidmaatschapsbijdrage betalen",
    'auto_end' => "bv. de bijdrage niet betaald binnen een maand na een aanmaning\nniet langer voldoen aan de toetredingsvoorwaarden",
    'claim_exception' => "bv. een door een oprichter uitgeleend goed wordt in natura teruggegeven",
    't_conditions' => "bv. akkoord gaan met de statuten en het intern reglement\nhet inschrijvingsformulier invullen\nde bijdrage betalen",
    't_rights' => "bv. deelnemen aan de activiteiten\ngebruik van het terrein\ntoegang tot de accommodatie",
    't_auto_end' => "bv. de bijdrage niet betaald binnen een maand na een aanmaning\nniet langer voldoen aan de toetredingsvoorwaarden",
    't_term' => "bv. 12",
    't_reminder' => "bv. 30",
    't_renewal_notice' => "bv. 1",
    't_board_notice' => "bv. 0",
    'av_chair' => "bv. de voorzitter, bij diens afwezigheid door de ondervoorzitter",
    'av_powers' => "bv. het goedkeuren van de aankoop van onroerend goed\nhet benoemen van ere-leden",
    'av_day' => "bv. 15 maart",
    'av_fixed' => "bv. de eerste zaterdag van oktober",
    'av_quorum' => "bv. 1/4",
    'tie' => "bv. de voorzitter",
    'secret_req' => "bv. 2/3",
    'dir_conditions' => "bv. minstens een jaar lid zijn\nniet failliet verklaard zijn",
    'reelect' => "bv. onbeperkt, of: tweemaal",
    'functions' => "bv. voorzitter, secretaris en penningmeester",
    'chair' => "bv. de voorzitter",
    'limits' => "bv. aan- of verkoop van onroerend goed\nhet vestigen van een hypotheek\nhet aangaan van leningen",
    'ext_limits' => "bv. verbintenissen van meer dan 5000 euro\nhet openen of sluiten van bankrekeningen",
    'caller' => "bv. de secretaris",
    'agenda' => "bv. de voorzitter",
    'b_quorum' => "bv. de meerderheid",
    'b_maj' => "bv. gewone meerderheid",
    'b_tie' => "bv. de voorzitter",
    'fy_start' => "bv. 1 januari",
    'fy_end' => "bv. 31 december",
    'auto_dissolve' => "bv. het verlies van de erkenning door de federatie\nhet faillissement van de vzw",
    'assets_to' => "bv. vzw Dierenbescherming Mechelen",
];
foreach ( $definition as &$chapter ) {
    foreach ( $chapter['questions'] as &$question ) {
        foreach ( $question['fields'] as $key => &$field ) {
            if ( isset( $examples[ $key ] ) ) {
                $field['placeholder'] = $examples[ $key ];
                if ( in_array( $field['type'], [ 'text', 'textarea' ], true ) ) {
                    $field['example'] = preg_replace( '/^bv\.\s*/u', '', $examples[ $key ] );
                }
            }
        }
        unset( $field );
    }
    unset( $question );
}
unset( $chapter );

return $definition;
