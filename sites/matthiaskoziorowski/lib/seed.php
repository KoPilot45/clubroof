<?php
declare(strict_types=1);

/** Startinhalte: der Stand aus „Homepage_Matthias_Neuerungen_2026.docx“. Danach wird alles im Admin gepflegt. */
function seed_defaults(PDO $pdo): void
{
    $now = time();
    $ins = $pdo->prepare('INSERT INTO ar_items (coll, data, sort, created_at, updated_at, updated_by) VALUES (?,?,?,?,?,?)');
    $add = function (string $coll, array $rows) use ($ins, $now) {
        $def = schema()['collections'][$coll];
        foreach (array_values($rows) as $i => $row) {
            $data = array_merge(field_defaults($def['fields']), $row);
            $ins->execute([$coll, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $i + 1, $now, $now, 'seed']);
        }
    };
    $set = function (string $grp, array $over) use ($pdo, $now) {
        $data = array_merge(field_defaults(schema()['groups'][$grp]['fields']), $over);
        $pdo->prepare('INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES (?,?,?,?)')
            ->execute([$grp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $now, 'seed']);
    };

    // Bilder in die Mediathek legen
    $up = AR_ROOT . '/uploads';
    if (!is_dir($up)) {
        @mkdir($up, 0755, true);
    }
    $img = function (string $from) use ($up): string {
        $to = 'mk-' . $from;
        return is_file(AR_ROOT . '/seed-assets/' . $from) && @copy(AR_ROOT . '/seed-assets/' . $from, "$up/$to") ? $to : '';
    };
    $gal = [];
    for ($n = 1; $n <= 10; $n++) {
        $gal[$n] = $img(sprintf('galerie-%02d.webp', $n));
    }
    $gal[11] = $img('leiter.webp');
    $gal[12] = $img('sofa.webp');
    // 1 Rolltreppe (Hero), 2 Frack, 3 Treppenhaus, 4 Hortensien liegend, 5 Wagner-Bank, 6 Pullover, 7 Papier und Fidelio, 8 Pool (Füße), 9 Pool (schwimmend), 10 Brille
    $hero = $gal[1];
    $portrait = $gal[2];

    $set('seo', []);
    $set('hero', [
        'quote' => 'Großgewachsen, gutaussehend und mit einem schmelzreichen, warmen Tenor, der über strahlende Höhen verfügt.',
        'quote_en' => 'Tall, handsome and with a warm, mellifluous tenor that has radiant highs.',
        'quote_source' => 'Der Neue Merker, 31.10.2021',
        'photo' => $hero, 'photo_alt' => 'Matthias Koziorowski im bordeauxroten Anzug sitzt auf einer Rolltreppe', 'photo_alt_en' => 'Matthias Koziorowski in a burgundy suit sitting on an escalator',
    ]);
    $set('home', [
        'about_photo' => $gal[3], 'about_photo_alt' => 'Matthias Koziorowski im Frack in einem Treppenhaus mit grafischen Wänden', 'about_photo_alt_en' => 'Matthias Koziorowski in tails in a stairwell with graphic walls',
        'about_text' => 'Von 2021 bis 2024 war Matthias Koziorowski an der Oper Graz engagiert. Heute arbeitet er freischaffend und sang zuletzt unter anderem am Teatro La Fenice in Venedig, an der Deutschen Oper am Rhein und am Teatro Petruzzelli in Bari.',
    ]);
    $set('vita', [
        'born_en' => "27 June 1986 in Essen",
        'education_en' => "Folkwang University of the Arts under Prof. KS Wolfgang Millgramm",
        'lead_en' => "Matthias Koziorowski hails from Essen, where he studied at the Folkwang University of the Arts under Prof. KS Wolfgang Millgramm. He complemented his musical education by attending master classes with Helen Donath, Janet Williams, Olaf Bär, Anja Harteros and Andreas Homoki. He is currently coached by Prof. Thomas Heyer.",
        'engagements_en' => "After stints as a permanent ensemble member at the Musiktheater im Revier Gelsenkirchen, the Mecklenburgisches Staatstheater Schwerin and the Halle Opera, he was engaged at the Graz Opera from 2021 to 2024. Since then the young tenor has worked freelance and made his debut at the Teatro La Fenice in Venice in the 2024/25 season with the title role in Kurt Weill’s “The Protagonist”. Other recent engagements include the role of Prince Pao in Zemlinsky’s “The Chalk Circle” at the Deutsche Oper am Rhein Düsseldorf and Jim in “Rise and Fall of the City of Mahagonny” at the Teatro Petruzzelli in Bari. At the Rome Opera he made his debut in the title role of Janáček’s “The Diary of One Who Disappeared”, sang Erik (The Flying Dutchman) at the Musiktheater im Revier Gelsenkirchen and Paul in Franz Lehár’s “The Stargazer” at the Lehár Festival in Bad Ischl. Future role debuts as Florestan and Laca are planned.",
        'guest_en' => "Further guest engagements have taken Matthias Koziorowski to the Aalto Theater in Essen, the Oper Dortmund, the Nationaltheater Mannheim, the Staatsoperette Dresden, the Oper Bonn, the Staatstheater Mainz, the Teatro Regio in Parma and the theatres in Kiel, Heidelberg, Lübeck, Coburg, Bremen and Hagen.",
        'concerts_en' => "Numerous concert engagements have taken him to the Konzerthaus Dortmund, the Auditorio Nacional de Madrid, the Cologne and Essen Philharmonic Halls, the Berlin Cathedral, the Düsseldorf Tonhalle, the Hamburg Elbphilharmonie and the Leipzig Gewandhaus.",
        'repertoire_note_en' => "His wide-ranging stage repertoire includes roles such as Max (Der Freischütz), Hoffmann (The Tales of Hoffmann), Erik (The Flying Dutchman), Alfredo (La Traviata), Hans (The Bartered Bride), the Prince (Rusalka), Dimitri (Boris Godunov), Jim (Rise and Fall of the City of Mahagonny), Lensky (Eugene Onegin) and Števa (Jenůfa), as well as Eisenstein (Die Fledermaus), Candide and Danilo (The Merry Widow). His concert repertoire includes the tenor parts in Britten’s War Requiem, Dvořák’s Stabat Mater, Mendelssohn’s Lobgesang, Beethoven’s Ninth Symphony, Mahler’s Song of the Earth and Verdi’s Requiem.",
        'band_photo' => $gal[9], 'band_photo_alt' => 'Matthias Koziorowski treibt im Anzug auf dem Rücken im grünen Wasser', 'band_photo_alt_en' => 'Matthias Koziorowski floating on his back in a suit in green water',
        'portrait_alt_en' => "Matthias Koziorowski in white tie and tails, seated in a red armchair in front of a dark curtain",
        'portrait' => $portrait, 'portrait_alt' => 'Matthias Koziorowski im Frack mit weißer Fliege, sitzend im roten Sessel vor einem dunklen Vorhang',
        'lead' => 'Matthias Koziorowski stammt aus Essen, wo er an der Folkwang Universität der Künste bei Prof. KS Wolfgang Millgramm studierte. Seine musikalische Ausbildung konnte er ferner durch Meisterkursbesuche bei Helen Donath, Janet Williams, Olaf Bär, Anja Harteros und Andreas Homoki komplettieren. Derzeit wird er von Prof. Thomas Heyer betreut.',
        'engagements' => 'Nach Stationen als festes Ensemblemitglied am Musiktheater im Revier Gelsenkirchen, dem Mecklenburgischen Staatstheater Schwerin und der Oper Halle, war er von 2021 bis 2024 an der Oper Graz engagiert. Seither arbeitet der junge Tenor freischaffend und gab in der Saison 2024/25 sein Debüt am Teatro La Fenice in Venedig mit der Titelpartie in Kurt Weills „Der Protagonist“. Weitere Verpflichtungen in letzter Zeit umfassen die Rolle des Prinzen Pao in Zemlinskys „Der Kreidekreis“ an der Deutschen Oper am Rhein Düsseldorf, sowie Jim in „Aufstieg und Fall der Stadt Mahagonny“ am Teatro Petruzzelli in Bari. An der Oper Rom debütierte er in der Titelpartie von Janáčeks „Tagebuch eines Verschollenen“, sang Erik (Der fliegende Holländer) am Musiktheater im Revier Gelsenkirchen und Paul in Franz Lehárs „Der Sterngucker“ beim Lehár-Festival Bad Ischl. Zukünftig sind Rollendebüts als Florestan und Laca in Planung.',
        'guest' => 'Weitere Gastengagements führten Matthias Koziorowski bisher ans Essener Aalto Theater, an die Oper Dortmund, das Nationaltheater Mannheim, die Staatsoperette Dresden, die Oper Bonn, sowie ans Staatstheater Mainz, zum Teatro Regio in Parma und an die Theater in Kiel, Heidelberg, Lübeck, Coburg, Bremen und Hagen.',
        'concerts' => 'Zahlreiche Konzerttätigkeiten führten ihn u. a. ins Konzerthaus Dortmund, ins Auditorio Nacional di Madrid, in die Kölner und Essener Philharmonie, den Berliner Dom und die Düsseldorfer Tonhalle sowie in die Hamburger Elbphilharmonie und das Leipziger Gewandhaus.',
        'repertoire_note' => 'Zu seinem breit gefächerten Bühnenrepertoire gehören Partien wie Max (Der Freischütz), Hoffmann (Hoffmanns Erzählungen), Erik (Der fliegende Holländer), Alfredo (La Traviata), Hans (Die verkaufte Braut), Prinz (Rusalka), Dimitrij (Boris Godunow), Jim (Aufstieg und Fall der Stadt Mahagonny), Lensky (Eugen Onegin) und Števa (Jenufa), aber auch Eisenstein (Die Fledermaus), Candide und Danilo (Die lustige Witwe). Im Konzertbereich zählen u. a. die Tenorpartien in Brittens War-Requiem, Dvořáks Stabat Mater, Mendelssohns Lobgesang, Beethovens 9. Sinfonie, Mahlers Lied von der Erde und Verdis Requiem zu seinem Repertoire.',
    ]);
    $set('pg_presse', [
        'press_photo' => $gal[10], 'press_photo_alt' => 'Matthias Koziorowski mit Sonnenbrille im grünen Anzug vor Hortensien', 'press_photo_alt_en' => 'Matthias Koziorowski wearing sunglasses and a green suit in front of hydrangeas',
    ]);
    $set('pg_repertoire', [
        'rep_photo' => $gal[5], 'rep_photo_alt' => 'Matthias Koziorowski mit Wagner-Klavierauszügen und losen Notenblättern am Pool', 'rep_photo_alt_en' => 'Matthias Koziorowski with Wagner vocal scores and loose sheets of music by the pool',
    ]);
    $set('pg_auftritte', [
        'ev_photo' => $gal[8], 'ev_photo_alt' => 'Matthias Koziorowski sitzt mit den Füßen im Pool, umgeben von schwimmenden Notenblättern', 'ev_photo_alt_en' => 'Matthias Koziorowski sitting at the pool with his feet in the water, surrounded by floating sheets of music',
    ]);
    $set('pg_media', []);
    $set('pg_kontakt', [
        'contact_photo' => $gal[4], 'contact_photo_alt' => 'Matthias Koziorowski im grünen Anzug im Gras vor blühenden Hortensien', 'contact_photo_alt_en' => 'Matthias Koziorowski in a green suit lying on the grass in front of blooming hydrangeas',
    ]);
    $set('contact', []);
    $set('media', []);
    $set('consent', []);
    $set('integrations', []);
    $set('footer', []);
    $set('legal', legal_defaults());

    $add('navigation', array_map(fn($k, $p) => ['label' => $p[2], 'label_en' => (ui_en() + ui_en_defaults())[$p[2]] ?? $p[2], 'label_en_src' => tr_src($p[2]), 'page' => $k, 'published' => true], array_keys(site_pages()), site_pages()));

    $add('social', [
        ['label' => 'Instagram', 'url' => 'https://www.instagram.com/matthiaskoziorowski/', 'published' => true],
        ['label' => 'Facebook', 'url' => 'https://www.facebook.com/matthias.koziorowski', 'published' => true],
        ['label' => 'YouTube', 'url' => 'https://www.youtube.com/channel/UCRM26rcrwvbJB6HJXG3MdLQ', 'published' => true],
    ]);

    // Termine: Startbestand, bis der Google Kalender angebunden ist (der Abruf ersetzt Einträge mit „seed-“ in der ID)
    $ev = fn(int $n, string $title, string $start, string $end, string $loc) => ['gcal_id' => 'seed-' . $n, 'title' => $title, 'start' => $start, 'end' => $end, 'location' => $loc];
    $add('events', [
        $ev(1, 'Saint Nicolas Cantata (B. Britten) - Tenorsolo', '2026-12-20T17:00:00+01:00', '2026-12-20T18:30:00+01:00', 'Erlöserkirche Bad Homburg, Dorotheenstraße 1, 61348 Bad Homburg vor der Höhe, Deutschland'),
        $ev(2, 'Saint Nicolas Cantata (B. Britten) - Tenorsolo', '2026-12-26T17:00:00+01:00', '2026-12-26T18:30:00+01:00', 'Erlöserkirche Bad Homburg, Dorotheenstraße 1, 61348 Bad Homburg vor der Höhe, Deutschland'),
        $ev(3, '9te Sinfonie (Ludwig v. Beethoven) - Tenorsolo', '2026-12-31T22:15:00+01:00', '2026-12-31T23:45:00+01:00', 'Erlöserkirche Bad Homburg, Dorotheenstraße 1, 61348 Bad Homburg vor der Höhe, Deutschland'),
        $ev(4, '9te Sinfonie (Ludwig v. Beethoven) - Tenorsolo', '2027-01-01T17:00:00+01:00', '2027-01-01T18:30:00+01:00', 'Erlöserkirche Bad Homburg, Dorotheenstraße 1, 61348 Bad Homburg vor der Höhe, Deutschland'),
        $ev(5, 'Jenufa (L. Janáček) - Laca', '2027-01-24T16:00:00+01:00', '2027-01-24T18:30:00+01:00', 'Anhaltisches Theater Dessau. 1A, 06844 Dessau-Roßlau-Dessau, Deutschland'),
    ]);

    // Pressestimmen (neueste zuerst). Wörtlich aus dem Dokument; Auslassungen mit […].
    $qEn = [
        "Among the first-rate quartet of soloists, Matthias Koziorowski stands out above all. He has both lyrical oratorio and grand opera in his voice and can thus bring an outstanding range of colours and emotions to his performance.",
        "Matthias Koziorowski is back at the Graz Opera. Even as an ensemble member he repeatedly distinguished himself with his dramatic, warm-toned tenor voice. Now he returns to Styria as a guest and can really shine as the Drum Major. In a glittering, Superman-like costume with plenty of muscles he is almost nauseatingly masculine and underlines this with steely, ringing high notes. Yet he always remains cantabile, with plenty of melting warmth in the voice.",
        "Matthias Koziorowski stepped in at short notice as Erik, and his voice exemplarily combines what has become very rare among tenors (German ones above all): heroic attack, noble mellowness, a great feel for shaping a part and musical sensitivity.",
        "Tenor Matthias Koziorowski delivers a flawless tour de force, drawing on all his vocal and dramatic resources. From delicate chamber-music mezza voce to great heroic attacks, he portrays the title hero “Jan” magnificently. The audience celebrated this demanding masterpiece of the 20th century with unbroken applause for many minutes.",
        "The intimate self-portrait of tenor Matthias Koziorowski enthralls with subtle expression and a great wealth of vocal colours and possibilities. Almost alone on stage for 45 minutes, he moves the audience deeply with impressive acting and a voice that is perfectly suited to Janáček’s demands. A superb casting.",
        "Matthias Koziorowski’s tenor as Prince Pao (later Emperor of China) does what a tenor should do: He radiates – tenderly and trustingly as well as ready for violence. Koziorowski sings, especially in the final scene, exactly what David Bösch’s direction has created in his character: the ambiguity of power-based goodness.",
        "Matthias Koziorowski’s Prince Pao is a paragon of poetically coloured passion full of tenor radiance.",
        "The soloist of the evening, tenor Matthias Koziorowski, was outstanding. From delicate lyricism to dramatic outbursts, his voice has exactly what Britten’s parts require.",
        "Matthias Koziorowski as an impressive Hoffmann masters his extremely demanding part with bravura. […] the powerful yet ingratiating tenor is the brilliant centre of the performance.",
        "Matthias Koziorowski’s Hoffmann is outstanding both vocally and as an actor. Every opera house should be glad to have a tenor of such calibre in its ensemble.",
        "Matthias Koziorowski’s Hoffmann captivates with a radiant, supple sound and technical mastery. Whether aggressive, for instance in the song of Klein Zack, or yearningly wooing his ladies – a Hoffmann straight out of a picture book.",
        "Beguiling and full of feeling, the tenor of Matthias Koziorowski, supple over the exposed part. This is how Benjamin Britten must be sung!",
        "Matthias Koziorowski is impressively close to the Britten tenor type: with chiselled diction, powerful, focused and bright.",
        "The young German tenor Matthias Koziorowski was absolutely outstanding. With seemingly endless reserves of strength, he masters the gigantic role of the robber Babinsky effortlessly and always with a beautiful sound. His voice can blossom radiantly, show off dramatically, possess a demonic baritonal depth and still sing lyrical piani. A real asset for the Graz Opera.",
        "Matthias Koziorowski is vocally and visually an ideal royal casting for this part. [Note: the part of the Prince] Richly differentiated and with an ever confident, powerful tenor, the still young tenor effortlessly shapes every note of this often dreaded role.",
    ];
    $qi = 0;
    $q = function (string $medium, string $issue, string $prod, string $text, bool $fav = false) use (&$qi, $qEn) {
        return ['medium' => $medium, 'issue' => $issue, 'production' => $prod, 'text' => $text, 'text_en' => $qEn[$qi++] ?? '', 'favorite' => $fav];
    };
    $add('quotes', [
        $q('Frankfurter Allgemeine Zeitung', '04.04.2026', '„A child of our time“, Bachchor Bad Homburg', 'Aus dem erstklassig besetzten Solisten-Quartett tut sich vor allem Matthias Koziorowski hervor. Er hat sowohl lyrisches Oratorium als auch große Oper in der Stimme und kann somit eine überragende Bandbreite an Farben und Emotionen in seinen Vortrag legen.', true),
        $q('Ö1 Klassikradio & Deutschlandfunk Kultur', '14.02. bzw. 15.02.2026', '„Wozzeck“, Oper Graz', 'Wieder zurück an der Oper Graz ist Matthias Koziorowski. Bereits als Ensemblemitglied tat er sich immer wieder positiv mit seiner dramatischen, warmtönenden Tenorstimme hervor Nun kehrt er als Gast zurück in die Steiermark und kann als Tambourmajor ganz groß auftrumpfen. In einem glitzernden Superman ähnlichen Kostüm mit vielen Muskeln ist er fast ekelhaft maskulin und kann das mit stählernen, schmetternden Höhen bestens unterstreichen. Dabei bleibt er aber immer cantabile mit viel Schmelz in der Stimme.'),
        $q('Westdeutsche Allgemeine Zeitung', '30.12.2025', '„Der fliegende Holländer“, Musiktheater im Revier Gelsenkirchen', 'Matthias Koziorowski sprang kurzfristig mit der Rolle des Erik ein und in seiner Stimme vereinigt sich vorbildlich, was bei Tenören (deutschen zumal) sehr selten geworden ist: heldische Attacke, nobler Schmelz, enormes Gestaltungsgespür und musikalische Sensibilität.'),
        $q('Il giornale della musica', '22.10.2025', '„Tagebuch eines Verschollenen“, Oper Rom', 'Tenor Matthias Koziorowski liefert eine makellose Glanzleistung und zieht alle sängerischen und darstellerischen Register. Vom zarten kammermusikalischen Voix Mixed bis zu großen heldischen Attacken portretiert er den Titelhelden „Jan“ grandios. Das Publikum feierte dieses anspruchsvolle Meisterwerk des 20. Jahrhunderts mit ungebrochenem Applaus für viele Minuten.'),
        $q('La Repubblica', '20.10.2025', '„Tagebuch eines Verschollenen“, Oper Rom', 'Das intime Selbstporträt des Tenors Matthias Koziorowski begeistert mit diffizilem Ausdruck und einer großen Fülle vokaler Farben und Möglichkeiten. Für 45 Minuten fast allein auf der Bühne berührt er die Zuschauer zutiefst, mit eindrücklichem Spiel und einer Stimme, die wohl perfekt zu Janáčeks Anforderungen passt. Eine großartige Besetzung.'),
        $q('Frankfurter Allgemeine Zeitung', '16.12.2024', '„Der Kreidekreis“, Deutsche Oper am Rhein Düsseldorf', 'Der Tenor von Matthias Koziorowski als Prinz Pao (später Kaiser von China) macht, was ein Tenor machen soll: Er strahlt - und zwar zärtlich und zutraulich wie gewaltbereit. Koziorowski singt, besonders im letzten Bild, exakt heraus, was die Regie von David Bösch in seiner Figur angelegt hat: die Zwielichtigkeit machtfundierter Güte.', true),
        $q('Opernwelt', 'Ausgabe 12/24', '„Der Kreidekreis“, Deutsche Oper am Rhein Düsseldorf', 'Matthias Koziorowskis Prinz Pao ist ein Ausbund an poetisch gefärbter Leidenschaft voll tenoralem Glanz.'),
        $q('Westdeutsche Allgemeine Zeitung WAZ', '10.12.2024', '„St. Nicolas Cantata“, Konzerthaus Dortmund', 'Überragend war der Solist des Abends, Tenor Matthias Koziorowski. Von zarten Lyrismen bis zu dramatischen Ausbrüchen hat seine Stimme genau das, was es für Brittens Partien braucht.'),
        $q('Der Neue Merker', '07.11.2023', '„Hoffmanns Erzählungen“, Oper Graz', 'Matthias Koziorowski als imponierender Hoffmann absolviert seinen ungemein fordernden Part mit Bravour. […] der ebenso kraftvolle wie auch einschmeichelnde Tenor ist der glänzende Mittelpunkt der Aufführung.', true),
        $q('Servus TV („Holenders Loge“): Ioan Holender, Wiener Staatsoperndirektor a. D.', '15.10.2023', '„Hoffmanns Erzählungen“, Oper Graz', 'Der Hoffmann von Matthias Koziorowski ist sowohl stimmlich als auch darstellerisch ausgezeichnet. Jedes Opernhaus sollte froh sein, einen Tenor von solchem Format im Ensemble zu haben.'),
        $q('Der Standard', '02.10.2023', '„Hoffmanns Erzählungen“, Oper Graz', 'Matthias Koziorowskis Hoffmann betört mit strahlend geschmeidigem Klang und technischer Souveränität. Ob angriffig, etwa im Lied vom Klein Zack, oder seine Damen sehnsuchtsvoll anschmachtend – ein Hoffmann wie aus dem Bilderbuch.'),
        $q('ORF „Kultur heute“ TV-Magazin', '04.10.2022', '„War Requiem“, Oper Graz', 'Betörend und mit viel Gefühl, der geschmeidig über die exponierte Partie geführte Tenor von Matthias Koziorowski. So muss Benjamin Britten gesungen werden!'),
        $q('Der Standard', '30.09.2022', '„War Requiem“, Oper Graz', 'Matthias Koziorowski ist beeindruckend nahe am Typus des Britten-Tenors: mit gemeißelter Diktion, kraftvoll, fokussiert und hell.'),
        $q('ORF Radio Ö1', '20.12.2021', '„Schwanda der Dudelsackpfeifer“, Oper Graz', 'Absolut überragend der junge deutsche Tenor Matthias Koziorowski. Mit scheinbar unendlichen Kraftreserven meistert er die riesenhafte Partie des Räubers Babinsky mühelos und stets klangschön. Seine Stimme kann strahlend blühen, dramatisch auftrumpfen, besitzt ebenso eine dämonisch baritonal gefärbte Tiefe und kann trotzdem lyrische Piani singen. Ein echter Gewinn für die Oper Graz.'),
        $q('O-Ton Deutschlandfunk Kultur', '26.01.2020', '„Rusalka“, Oper Halle', 'Matthias Koziorowski ist stimmlich wie optisch eine royale Idealbesetzung für diese Partie [Anm.: Partie des Prinzen]. Facettenreich differenziert und mit stets sichergeführtem stimmstarken Tenor gestaltet der noch junge Tenor jeden Ton dieser oft so gefürchteten Rolle mühelos aus.'),
    ]);

    // Repertoire: Komponist | Werk | Partie
    $oper = [
        ['J. Beer', 'Polnische Hochzeit', 'Graf Boleslav'], ['A. Berg', 'Wozzeck', 'Tambourmajor'], ['L. Bernstein', 'Candide', 'Candide'],
        ['L. Bernstein', 'West Side Story', 'Tony'], ['G. Bizet', 'Carmen', 'Don José'], ['N. Dostal', 'Clivia', 'Juan Damigo'],
        ['A. Dvořák', 'Rusalka', 'Prinz'], ['G. F. Haas', 'Morgen und Abend', 'Peter'], ['P. Hindemith', 'Neues vom Tage', 'Der schöne Herr Hermann'],
        ['E. Humperdinck', 'Dornröschen', 'Prinz'], ['L. Janáček', 'Jenufa', 'Laca Klemen & Števa Buryja'], ['L. Janáček', 'Katja Kabanowa', 'Tichon'],
        ['L. Janáček', 'Tagebuch eines Verschollenen', 'Der Verschollene'], ['E. Kálmán', 'Die Csárdásfürstin', 'Edwin'], ['E. Künneke', 'Der Vetter aus Dingsda', '1. Fremder'],
        ['F. Lehár', 'Das Land des Lächelns', 'Prinz Sou-Chong'], ['F. Lehár', 'Die lustige Witwe', 'Danilo'], ['F. Lehár', 'Der Sterngucker', 'Paul'],
        ['G. Meyerbeer', 'L’Africaine', 'Vasco da Gama'], ['W. A. Mozart', 'Die Zauberflöte', '1. Geharnischter & 2. Priester'], ['M. Mussorgski', 'Boris Godunow', 'Grigorij/Dimitrij'],
        ['J. Offenbach', 'Hoffmanns Erzählungen', 'Hoffmann'], ['F. Schmitt', 'Notre Dame', 'Gringoire'], ['B. Smetana', 'Die verkaufte Braut', 'Hans'],
        ['R. Stolz', 'Venus in Seide', 'Fürst Teleky / der Fremde'], ['J. Strauss', 'Die Fledermaus', 'Alfred & Eisenstein'], ['R. Strauss', 'Der Rosenkavalier', 'ital. Sänger'],
        ['R. Strauss', 'Salome', 'Narraboth & 1. Jude'], ['P. I. Tschaikowsky', 'Eugen Onegin', 'Lensky'], ['G. Verdi', 'Otello', 'Cassio'],
        ['G. Verdi', 'La Traviata', 'Alfredo'], ['R. Wagner', 'Der fliegende Holländer', 'Erik'], ['R. Wagner', 'Tannhäuser', 'Walther v. d. Vogelweide'],
        ['R. Wagner', 'Tristan und Isolde', 'Melot & junger Seemann'], ['C. M. v. Weber', 'Der Freischütz', 'Max'], ['K. Weill', 'Aufstieg und Fall der Stadt Mahagonny', 'Jim Mahoney'],
        ['K. Weill', 'Der Protagonist', 'Der Protagonist'], ['J. Weinberger', 'Švanda dudák', 'Babinsky'], ['A. v. Zemlinsky', 'Der Kreidekreis', 'Prinz Pao'],
        ['A. v. Zemlinsky', 'Eine florentinische Tragödie', 'Guido Bardi'],
    ];
    $prep = [['L. v. Beethoven', 'Fidelio', 'Florestan'], ['R. Wagner', 'Parsifal', 'Parsifal']];
    $konzert = [
        ['J. S. Bach', 'Matthäus Passion (Evangelist)'], ['J. S. Bach', 'Weihnachtsoratorium (Evangelist)'], ['L. v. Beethoven', 'Chorfantasie'], ['L. v. Beethoven', 'C-Dur Messe'],
        ['L. v. Beethoven', 'Missa solemnis'], ['L. v. Beethoven', 'Sinfonie Nr. 9'], ['L. v. Beethoven', 'Christus am Ölberge'], ['H. Berlioz', 'Requiem (Grande messe des morts)'],
        ['G. Bizet', 'Te Deum'], ['B. Britten', 'St. Nicolas Cantata'], ['B. Britten', 'War Requiem'], ['A. Bruckner', 'f-moll Messe'], ['A. Bruckner', 'Te Deum'],
        ['B. Chilcott', 'St. John Passion'], ['A. Dvořák', 'Harmoniemesse'], ['A. Dvořák', 'Requiem'], ['A. Dvořák', 'Stabat Mater'], ['E. Elgar', 'The Dream of Gerontius'],
        ['C. Gounod', 'Cäcilienmesse'], ['J. Haydn', 'Die Jahreszeiten'], ['J. Haydn', 'Die Schöpfung'], ['G. F. Händel', 'Messias'], ['F. Liszt', 'Christus'],
        ['G. Mahler', 'Das Lied von der Erde'], ['G. Mahler', 'Sinfonie Nr. 8'], ['L. S. Meinardus', 'König Salomo'], ['F. Mendelssohn-Bartholdy', 'Elias'],
        ['F. Mendelssohn-Bartholdy', 'Lobgesang (Sinfonie Nr. 2)'], ['F. Mendelssohn-Bartholdy', 'Paulus'], ['F. Mendelssohn-Bartholdy', 'Walpurgisnacht'],
        ['W. A. Mozart', 'Krönungsmesse'], ['W. A. Mozart', 'Requiem'], ['W. A. Mozart', 'Vesperae solemnes de confessore'], ['C. Orff', 'Carmina Burana'],
        ['M. Palmeri', 'Oratorio de navidad'], ['G. Puccini', 'Messa di Gloria'], ['C. Saint-Saëns', 'Oratorio de Noël'], ['C. Saint-Saëns', 'Requiem'],
        ['F. Schubert', 'Lazarus (Partie des Nathanael)'], ['R. Schumann', 'Das Paradies und die Peri'], ['R. Schumann', 'Szenen aus Goethes Faust'],
        ['H. Suter', 'Le Laudi di San Francesco d’Assisi'], ['M. Tippett', 'A Child of Our Time'], ['G. Verdi', 'Requiem'],
    ];
    $rows = [];
    foreach ($oper as [$c, $w, $r]) {
        $rows[] = ['category' => 'oper', 'composer' => $c, 'work' => $w, 'role' => $r];
    }
    foreach ($prep as [$c, $w, $r]) {
        $rows[] = ['category' => 'vorbereitung', 'composer' => $c, 'work' => $w, 'role' => $r];
    }
    foreach ($konzert as [$c, $w]) {
        $rows[] = ['category' => 'konzert', 'composer' => $c, 'work' => $w, 'role' => ''];
    }
    $add('repertoire', $rows);

    $add('agencies', [
        ['name' => 'Kulturkontor', 'role' => '', 'person' => 'Regine Dierse · Artist Management', 'address' => "Papenhuder Str. 34\n22087 Hamburg", 'phone' => '+49 (0)40 35719380', 'email' => 'regine.dierse@kulturkontor.de', 'url' => 'https://www.kulturkontor.de/'],
        ['name' => 'Aria’s', 'role' => 'Local Management Italien', 'person' => 'Rappresentanza artisti', 'address' => "Via Breitofen 19/A\n39022 Lagundo (BZ), Italien", 'phone' => '+39 0473 200 200', 'mobile' => '+39 335 18 29 226', 'email' => 'info@arias.it', 'url' => 'https://www.arias.it/'],
        ['name' => 'Winfried Hofinger', 'role' => '', 'person' => 'ehem. Inge Tennigkeit', 'address' => "Friedrich-Lau-Str. 20\n40474 Düsseldorf", 'phone' => '+49 (0)211 516006 0', 'email' => 'opera@hofinger-agentur.de', 'url' => 'https://www.hofinger-agentur.de/'],
    ]);

    $alt = [
        1 => 'Matthias Koziorowski im bordeauxroten Anzug sitzt auf einer Rolltreppe',
        2 => 'Matthias Koziorowski im Frack mit weißer Fliege, sitzend im roten Sessel vor einem dunklen Vorhang',
        3 => 'Matthias Koziorowski im Frack in einem Treppenhaus mit grafischen Wänden',
        4 => 'Matthias Koziorowski im grünen Anzug im Gras vor blühenden Hortensien',
        5 => 'Matthias Koziorowski mit Wagner-Klavierauszügen und losen Notenblättern am Pool',
        6 => 'Matthias Koziorowski im bunten Strickpullover und Jeans in einem roten Sessel vor rotem Hintergrund',
        7 => 'Matthias Koziorowski im grünen Frack mit Beethoven-Notenheft im Gras, daneben ein weißer Stuhl auf rotem Papier',
        8 => 'Matthias Koziorowski sitzt mit den Füßen im Pool, umgeben von schwimmenden Notenblättern',
        9 => 'Matthias Koziorowski treibt im Anzug auf dem Rücken im grünen Wasser',
        10 => 'Matthias Koziorowski mit Sonnenbrille im grünen Anzug vor Hortensien',
        11 => 'Matthias Koziorowski im schwarzen Anzug steigt im grünen Wasser eine Poolleiter hinauf',
        12 => 'Matthias Koziorowski im lila gemusterten Hemd auf einem dunklen Sofa, den Kopf in die Hand gestützt',
    ];
    $altEn = [
        1 => 'Matthias Koziorowski in a burgundy suit sitting on an escalator',
        2 => 'Matthias Koziorowski in white tie and tails, seated in a red armchair in front of a dark curtain',
        3 => 'Matthias Koziorowski in tails in a stairwell with graphic walls',
        4 => 'Matthias Koziorowski in a green suit lying on the grass in front of blooming hydrangeas',
        5 => 'Matthias Koziorowski with Wagner vocal scores and loose sheets of music by the pool',
        6 => 'Matthias Koziorowski in a colourful knitted sweater and jeans, sitting in a red armchair against a red backdrop',
        7 => 'Matthias Koziorowski in a green tailcoat holding a Beethoven score on the lawn, next to a white chair on red paper',
        8 => 'Matthias Koziorowski sitting at the pool with his feet in the water, surrounded by floating sheets of music',
        9 => 'Matthias Koziorowski floating on his back in a suit in green water',
        10 => 'Matthias Koziorowski wearing sunglasses and a green suit in front of hydrangeas',
        11 => 'Matthias Koziorowski in a black suit climbing a pool ladder out of the green water',
        12 => 'Matthias Koziorowski in a purple patterned shirt on a dark sofa, resting his head on his hand',
    ];
    $rowsG = [];
    foreach ($gal as $n => $file) {
        if ($file !== '') {
            $rowsG[] = ['image' => $file, 'alt' => $alt[$n], 'alt_en' => $altEn[$n]];
        }
    }
    $add('gallery', $rowsG);

    // Englische Voreinstellungen der Beschriftungen übernehmen
    require_once __DIR__ . '/migrations.php';
    migrate_en_dictionary();
}
