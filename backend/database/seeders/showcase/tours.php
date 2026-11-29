<?php

/*
| Showcase tour content, read by ShowcaseSeeder (README screenshots only).
|
| Kept as plain data, apart from the seeder's logic, so the text can be
| edited like copy on a travel site. Two kinds of entry:
|
|   'demo' => '<exact DemoSeeder title>'
|       an existing demo tour that the seeder rewrites through
|       TourService::update() (photo, description, itinerary). DemoSeeder
|       itself is unchanged; its data is only *enriched* in the throwaway
|       showcase database.
|   'operator' => '<company>'
|       a new tour, created through TourService::create() for that operator.
|
| Every value passes the same rules as the operator form (TourRequest), which
| the seeder applies before saving. Prices are in cents (invariant 10).
| 'image' is a file in showcase/images/ (credits: showcase/images/CREDITS.md).
| 'capacity', 'weekday', 'season' drive the departures and booking history
| the seeder generates; 'season' weights bookings per month (1..12).
*/

$summer = [1 => 1, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 6, 7 => 8, 8 => 8, 9 => 5, 10 => 4, 11 => 2, 12 => 1];
$allYear = [1 => 2, 2 => 2, 3 => 3, 4 => 4, 5 => 4, 6 => 5, 7 => 6, 8 => 6, 9 => 5, 10 => 4, 11 => 3, 12 => 3];
$winter = [1 => 7, 2 => 8, 3 => 5, 4 => 1, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 0, 11 => 2, 12 => 6];
$hiking = [1 => 0, 2 => 0, 3 => 1, 4 => 4, 5 => 6, 6 => 6, 7 => 5, 8 => 5, 9 => 6, 10 => 5, 11 => 1, 12 => 0];

return [
    [
        'demo' => 'Byblos: 7,000 Years in a Day',
        'title' => 'Byblos: 7,000 Years in a Day',
        'image' => 'byblos-castle.jpg',
        'capacity' => 20, 'weekday' => 6, 'season' => $allYear,
        'meeting_point' => 'Byblos Castle entrance, 9:30 AM',
        'description' => <<<'TXT'
            Byblos claims to be one of the oldest continuously inhabited towns on earth, and a day here makes the claim feel real. Our archaeologist guide walks you through the layers of the site: Neolithic huts, Bronze Age temples, the Roman colonnade and the Crusader castle built from their stones.

            After the ruins, lunch is grilled fish and mezze at the old harbour, where fishing boats still come in each morning. The afternoon is yours in the restored souk, with its fossil dealers, small galleries and the best ice cream on the coast.

            Easy walking on uneven ground. Entrance fees and lunch are included; transport from Beirut on request.
            TXT,
        'itinerary' => [
            [1, 'Crusader castle and the ancient city', 'A two-hour guided walk from the castle keep to the obelisk temple and the Roman theatre by the sea.'],
            [1, 'Lunch at the old harbour', 'Catch of the day, fattoush and hummus on a terrace above the medieval port.'],
            [1, 'Free time in the souk', 'Fossil shops, artisans and the church of Saint John-Mark.'],
        ],
    ],
    [
        'demo' => 'Jeita Grotto & Harissa Panorama',
        'title' => 'Jeita Grotto & Harissa Panorama',
        'image' => 'jeita-grotto.jpg',
        'capacity' => 25, 'weekday' => 0, 'season' => $allYear,
        'meeting_point' => 'Jeita Grotto ticket office, 9:00 AM',
        'description' => <<<'TXT'
            Two of Lebanon's best-loved sights in one relaxed day. Jeita is a pair of limestone caves carved by the Nahr el Kalb river: you glide through the lower grotto by boat, then walk the upper galleries past stalactites the size of church organs.

            In the afternoon the téléphérique lifts you from the Bay of Jounieh to the shrine of Our Lady of Lebanon at Harissa. On a clear day the view runs from Beirut to Byblos.

            Photography is not allowed inside the grotto, so the guide brings the stories instead. Suitable for children and older travelers.
            TXT,
        'itinerary' => [
            [1, 'Jeita Grotto', 'Boat ride through the lower cave, then a guided walk through the upper galleries.'],
            [1, 'Téléphérique to Harissa', 'Nine minutes in a cable car above the Bay of Jounieh, then time at the shrine.'],
        ],
    ],
    [
        'demo' => 'Baalbek Temples & Ksara Wine Cellars',
        'title' => 'Baalbek Temples & Ksara Wine Cellars',
        'image' => 'baalbek-bacchus.jpg',
        'capacity' => 18, 'weekday' => 6, 'season' => $summer,
        'meeting_point' => 'National Museum of Beirut, main gate, 7:30 AM',
        'description' => <<<'TXT'
            The Roman temples of Baalbek are among the largest ever built. The six surviving columns of the Temple of Jupiter still stand twenty metres high, and the Temple of Bacchus next to them keeps its carved ceiling almost intact.

            On the second day we cross the Bekaa to Château Ksara, whose wine ages in caves first dug by the Romans and rediscovered by Jesuit monks. Lunch is by the Berdawni river in Zahle, the town of a hundred mezze.

            One night in a family-run hotel in Zahle. Breakfast, entrance fees and the tasting are included.
            TXT,
        'itinerary' => [
            [1, 'Temples of Baalbek', 'Jupiter, Bacchus and Venus with a specialist guide, then the site museum.'],
            [2, 'Ksara caves and Zahle', 'Cellar visit and tasting, then lunch along the Berdawni river.'],
        ],
    ],
    [
        'demo' => 'Qadisha Valley Monasteries Trek',
        'title' => 'Qadisha Valley Monasteries Trek',
        'image' => 'qadisha-valley.jpg',
        'capacity' => 12, 'weekday' => 5, 'season' => $hiking,
        'meeting_point' => 'Saint Saba church square, Bsharri, 8:00 AM',
        'description' => <<<'TXT'
            The Qadisha, the "Holy Valley", is a deep gorge below the Cedars where hermits and monks have lived in caves for more than a thousand years. This three-day trek follows the old mule paths from monastery to monastery.

            We sleep in a guesthouse in the valley and in Bsharri, the home town of Gibran Khalil Gibran. Expect steep descents, cool springs, terraced orchards and very few cars.

            Moderate fitness needed: 5 to 6 hours of walking a day, with about 800 m of descent on the first day. Luggage is carried by car between the nights.
            TXT,
        'itinerary' => [
            [1, 'Descent into the Holy Valley', 'From Bsharri down to the patriarchal monastery of Qannoubine.'],
            [2, 'Rock-cut hermitages', 'Mar Elisha, the hermit caves and the monastery of Qozhaya with its old printing press.'],
            [3, 'Cedars of God', 'Climb out of the valley to the ancient cedar grove.'],
        ],
    ],
    [
        'demo' => 'Cedars Snowshoe Weekend',
        'title' => 'Cedars Snowshoe Weekend',
        'image' => 'cedars-tree.jpg',
        'capacity' => 10, 'weekday' => 6, 'season' => $winter,
        'meeting_point' => 'Cedars ski station, main car park, 9:00 AM',
        'description' => <<<'TXT'
            In winter the Cedars of God sit under a metre of snow, and the crowds stay away. Our mountain guides lead small groups on snowshoes through the grove and up onto the ridges above it.

            No experience needed: we teach the technique in the first hour and keep the pace gentle. Evenings are spent by the fire in a stone chalet with a long Lebanese dinner.

            Snowshoes, poles and gaiters are provided. Bring waterproof boots and warm layers. Trips run only when the snow is safe; otherwise we move the date.
            TXT,
        'itinerary' => [
            [1, 'Snowshoe trail through the cedars', 'Beginner-friendly loop through the grove, then hot chocolate in Bsharri.'],
            [2, 'Ridge walk at sunrise', 'Optional early start for the view over the Qadisha valley.'],
        ],
    ],
    [
        'demo' => 'Bekaa Wine Route',
        'title' => 'Bekaa Wine Route',
        'image' => 'bekaa-vineyards.jpg',
        'capacity' => 16, 'weekday' => 6, 'season' => $summer,
        'meeting_point' => null,
        'description' => <<<'TXT'
            The Bekaa valley has made wine since the Phoenicians, and today its family estates are winning prizes abroad. Over two days we visit three wineries of different sizes, walk the vineyards with the people who tend them and taste straight from the barrel.

            On the second morning we stop at Anjar, an Umayyad trading town from the 8th century with its arcades still standing, before heading back over the mountains.

            Hotel pickup in Beirut. One night in a boutique guesthouse among the vines; dinner and all tastings included. Minimum age 18.
            TXT,
        'itinerary' => [
            [1, 'Three family wineries', 'Cellar tours and tastings in the West Bekaa, lunch in the vineyard.'],
            [2, 'Anjar Umayyad city', 'Morning visit of the ruins, then the drive back to Beirut.'],
        ],
    ],
    [
        'demo' => 'Tyre & Sidon Coastal Heritage',
        'title' => 'Tyre & Sidon Coastal Heritage',
        'image' => 'tyre-hippodrome.jpg',
        'capacity' => 20, 'weekday' => 6, 'season' => $summer,
        'meeting_point' => null,
        'description' => <<<'TXT'
            The two great Phoenician ports of the south, each with its own character. Sidon has a 13th-century sea castle on a causeway, a soap museum in an old factory and a souk that still works like a souk.

            Tyre keeps one of the largest Roman hippodromes ever found, a necropolis lined with sarcophagi and a colonnaded street that runs into the sea. The second afternoon is free on the long sandy beach south of the old town.

            Hotel pickup in Beirut. One night in a guesthouse by the harbour of Tyre.
            TXT,
        'itinerary' => [
            [1, 'Sidon sea castle and soap museum', 'The Crusader castle, Khan el-Franj and the old souks.'],
            [2, 'Al-Mina and the hippodrome of Tyre', 'Roman ruins in the morning, the beach in the afternoon.'],
        ],
    ],
    [
        'demo' => 'Lebanon Mountain Trail: Shouf Section',
        'title' => 'Lebanon Mountain Trail: Shouf Section',
        'image' => 'shouf-cedar-road.jpg',
        'capacity' => 12, 'weekday' => 1, 'season' => $hiking,
        'meeting_point' => 'Barouk cedar reserve, visitor centre, 8:00 AM',
        'description' => <<<'TXT'
            Five days on the Lebanon Mountain Trail, the long-distance path that runs the length of the country. The Shouf section is its greenest stretch: cedar forests, oak woods and stone villages with one shop and one church.

            Nights are in family guesthouses, where dinner is whatever the garden gave that day. On the last morning we walk into Beiteddine and finish in the courtyards of its 19th-century palace.

            Good fitness needed: 15 to 20 km a day on mountain paths. Luggage moves by car; you carry only a day pack.
            TXT,
        'itinerary' => [
            [1, 'Barouk cedar reserve', 'Start of the trek in the Shouf Biosphere Reserve.'],
            [2, 'Maasser el Shouf', 'Ridge walk with views to the sea and the Bekaa.'],
            [3, 'Deir el Qamar', 'Down through the oak woods to the old capital of the emirs.'],
            [4, 'Village to village', 'Orchards, springs and a long lunch in a family garden.'],
            [5, 'Beiteddine palace', 'Finish at the palace, then transfer back to Beirut.'],
        ],
    ],
    [
        'demo' => 'Tripoli Souks & Street Food',
        'title' => 'Tripoli Souks & Street Food',
        'image' => 'tripoli-citadel.jpg',
        'capacity' => 15, 'weekday' => 6, 'season' => $allYear,
        'meeting_point' => 'Clock tower, Al-Tall square, Tripoli, 10:00 AM',
        'description' => <<<'TXT'
            Tripoli is Lebanon's second city and its most underrated. Its Mamluk old town is one of the best preserved in the region: covered souks, caravanserais, hammams and a Crusader citadel above it all.

            This is a walking tour you eat your way through. Ka'ak from a wood oven, foul with olive oil, a sandwich from a shop that has made one thing for sixty years, and to finish, the knefeh and sweets the city is famous for.

            Come hungry. Vegetarian on request; not suitable for nut allergies.
            TXT,
        'itinerary' => [
            [1, 'Citadel of Raymond de Saint-Gilles', 'An overview of the city from the ramparts.'],
            [1, 'Tasting walk', 'Eight stops through the souks, from breakfast to dessert.'],
        ],
    ],
    [
        'demo' => 'Batroun Beach & Sunset Sail',
        'title' => 'Batroun Beach & Sunset Sail',
        'image' => 'batroun-port.jpg',
        'capacity' => 14, 'weekday' => 6, 'season' => $summer,
        'meeting_point' => 'Batroun old harbour, 4:00 PM',
        'description' => <<<'TXT'
            Batroun is the north coast's summer town: a small stone harbour, a Phoenician sea wall and the freshest lemonade in the country. We start with a slow stroll through the old town and its churches.

            Then we head out on a traditional wooden boat for two hours along the coast as the sun goes down, with a swim stop if the sea is calm. Dinner is fish by the water.

            Bring a swimsuit and a light jacket for the evening. The sail is cancelled in rough weather and the tour moved to another date.
            TXT,
        'itinerary' => [
            [1, 'Old town and the Phoenician wall', 'Late-afternoon walk and lemonade at the most famous stall in town.'],
            [1, 'Sunset sail', 'Two hours on the water, then dinner by the sea.'],
        ],
    ],

    // New tours.
    [
        'operator' => 'Beirut Walks', 'city' => 'Beirut', 'category' => 'Cultural & Heritage',
        'title' => 'Beirut Heritage Walk: Corniche to Downtown',
        'image' => 'beirut-corniche.jpg', 'price_cents' => 4000, 'duration_days' => 1,
        'capacity' => 16, 'weekday' => 6, 'season' => $allYear,
        'meeting_point' => 'Manara lighthouse, Corniche, 9:00 AM',
        'description' => <<<'TXT'
            Beirut is a city of layers, rebuilt so many times that every street corner tells a different century. We start on the Corniche with the joggers and fishermen and walk east towards the centre.

            Along the way: the Ottoman Grand Serail, the Roman baths, mosques and cathedrals side by side, the restored souks and the scars that the city chose to keep. Our guides grew up here and tell the story as they lived it.

            About 6 km at an easy pace, with a coffee stop and a man'ouche break.
            TXT,
        'itinerary' => [
            [1, 'The Corniche', 'From the lighthouse to the Pigeon Rocks with the morning crowd.'],
            [1, 'Roman and Ottoman Beirut', 'Roman baths, the Grand Serail and the old city churches.'],
            [1, 'Downtown and the souks', 'Martyrs\' Square and the rebuilt centre.'],
        ],
    ],
    [
        'operator' => 'Beirut Walks', 'city' => 'Beirut', 'category' => 'Food & Wine',
        'title' => 'Beirut Food Trail: Gemmayzeh & Mar Mikhael',
        'image' => 'beirut-courtyard.jpg', 'price_cents' => 5500, 'duration_days' => 1,
        'capacity' => 12, 'weekday' => 4, 'season' => $allYear,
        'meeting_point' => 'Saint Nicholas stairs, Gemmayzeh, 5:00 PM',
        'description' => <<<'TXT'
            An evening in the two neighbourhoods where Beirut eats and goes out. Between old staircases and French-era houses we stop at a bakery, a family mezze kitchen, a juice bar and a wine bar that only pours Lebanese bottles.

            You meet the people behind each place and learn why Lebanese food is about sharing many small plates rather than one big one.

            Seven tastings, enough for a full dinner. Vegetarian on request.
            TXT,
        'itinerary' => [
            [1, 'Gemmayzeh', 'Man\'ouche, a mezze kitchen and the Saint Nicholas stairs.'],
            [1, 'Mar Mikhael', 'Juice, sweets and a glass of Lebanese wine to finish.'],
        ],
    ],
    [
        'operator' => 'Beirut Walks', 'city' => 'Beirut', 'category' => 'Beach & Coast',
        'title' => 'Pigeon Rocks Sunset Boat Ride',
        'image' => 'pigeon-rocks.jpg', 'price_cents' => 3500, 'duration_days' => 1,
        'capacity' => 20, 'weekday' => 5, 'season' => $summer,
        'meeting_point' => 'Dalieh fishermen\'s harbour, Raouche, 5:30 PM',
        'description' => <<<'TXT'
            The Raouche rocks are Beirut's postcard, and the best way to see them is from the water. A local fisherman takes you out from the small Dalieh harbour, around the arches and along the cliffs as the sun sets behind them.

            Back on land, we end with a sunset drink on a terrace above the Corniche.

            One hour on the boat. Life jackets on board; not suitable in rough sea.
            TXT,
        'itinerary' => [
            [1, 'Around the Pigeon Rocks', 'A slow loop through the arches and along the cliffs.'],
            [1, 'Sunset on the Corniche', 'A drink on a terrace above the sea.'],
        ],
    ],
    [
        'operator' => 'Beirut Walks', 'city' => 'Jounieh', 'category' => 'Religious Heritage',
        'title' => 'Harissa & Our Lady of Lebanon',
        'image' => 'harissa-cathedral.jpg', 'price_cents' => 4500, 'duration_days' => 1,
        'capacity' => 20, 'weekday' => 0, 'season' => $allYear,
        'meeting_point' => 'Téléphérique station, Jounieh, 10:00 AM',
        'description' => <<<'TXT'
            The bronze statue of Our Lady of Lebanon has watched over the Bay of Jounieh since 1908, and the hill of Harissa is a place of pilgrimage for Christians and Muslims alike.

            We ride the téléphérique up, visit the shrine and the modern basilica, then the old monastery of Saint Paul with its Byzantine-style mosaics. The guide explains the many Christian churches of Lebanon and how they live alongside each other.

            Modest dress required in the churches: shoulders and knees covered.
            TXT,
        'itinerary' => [
            [1, 'Téléphérique and the shrine', 'The cable car from Jounieh, then the statue and the basilica.'],
            [1, 'Saint Paul\'s monastery', 'Mosaics, the view and lunch in a village above the bay.'],
        ],
    ],
    [
        'operator' => 'Shouf Heritage Tours', 'city' => 'Beiteddine', 'category' => 'Cultural & Heritage',
        'title' => 'Beiteddine Palace & Deir el Qamar',
        'image' => 'beiteddine-courtyard.jpg', 'price_cents' => 7000, 'duration_days' => 1,
        'capacity' => 18, 'weekday' => 6, 'season' => $summer,
        'meeting_point' => 'National Museum of Beirut, main gate, 8:30 AM',
        'description' => <<<'TXT'
            In the 19th century Emir Bashir II ruled Mount Lebanon from Beiteddine, and his palace is still the most beautiful building in the mountains: marble courtyards, painted wooden ceilings, hammams and a remarkable collection of Byzantine mosaics.

            A few kilometres away, Deir el Qamar was the emirs' earlier capital. Its square, with a mosque, a church and a silk market a few metres apart, looks much as it did two hundred years ago.

            Lunch in a garden restaurant in the village is included.
            TXT,
        'itinerary' => [
            [1, 'Beiteddine palace', 'The courtyards, the reception halls and the mosaic museum.'],
            [1, 'Deir el Qamar', 'The old square, the silk khan and lunch in the village.'],
        ],
    ],
    [
        'operator' => 'Shouf Heritage Tours', 'city' => 'Deir el Qamar', 'category' => 'Food & Wine',
        'title' => 'Mountain Village Cooking Day in Deir el Qamar',
        'image' => 'deir-el-qamar.jpg', 'price_cents' => 6000, 'duration_days' => 1,
        'capacity' => 10, 'weekday' => 3, 'season' => $allYear,
        'meeting_point' => 'Deir el Qamar main square, 10:00 AM',
        'description' => <<<'TXT'
            Spend a day in a stone house in Deir el Qamar with a family who has cooked here for generations. We start at the village market, then roll vine leaves, shape kibbeh and bake bread in the garden oven.

            Lunch is everything we made, eaten together on the terrace, followed by coffee and the family's stories of village life.

            You leave with the recipes and a jar of homemade jam. Vegetarian on request.
            TXT,
        'itinerary' => [
            [1, 'Village market', 'Choosing herbs, vegetables and spices with your hosts.'],
            [1, 'Cooking and lunch', 'Three hours in the kitchen, then a long lunch on the terrace.'],
        ],
    ],
    [
        'operator' => 'Shouf Heritage Tours', 'city' => 'Barouk', 'category' => 'Nature',
        'title' => 'Shouf Cedar Reserve Day Hike',
        'image' => 'barouk-cedars.jpg', 'price_cents' => 5500, 'duration_days' => 1,
        'capacity' => 14, 'weekday' => 0, 'season' => $hiking,
        'meeting_point' => 'Barouk cedar reserve, visitor centre, 9:00 AM',
        'description' => <<<'TXT'
            A large share of Lebanon's remaining cedar forest grows in the Shouf Biosphere Reserve. This day hike follows the ridge through the Barouk grove, where some trees are more than a thousand years old.

            Our guide is a reserve ranger who knows every orchid, bird and wolf track along the way. Lunch is a picnic of village bread, labneh and olives with a view over the Bekaa.

            About 10 km with 400 m of climbing. Good shoes needed.
            TXT,
        'itinerary' => [
            [1, 'Barouk cedar grove', 'A guided walk among the oldest trees of the reserve.'],
            [1, 'Ridge and picnic', 'Lunch on the ridge, then down to the visitor centre.'],
        ],
    ],
    [
        'operator' => 'Shouf Heritage Tours', 'city' => 'Sidon', 'category' => 'Cultural & Heritage',
        'title' => 'Sidon Sea Castle & Old Souks',
        'image' => 'sidon-sea-castle.jpg', 'price_cents' => 5000, 'duration_days' => 1,
        'capacity' => 18, 'weekday' => 2, 'season' => $allYear,
        'meeting_point' => 'Sea castle causeway, Sidon, 10:00 AM',
        'description' => <<<'TXT'
            Sidon was one of the great cities of Phoenicia, and its old town still lives from the sea. We start at the sea castle the Crusaders built on a small island, linked to land by a stone causeway.

            Then into the souks: the soap museum in a 17th-century factory, Khan el-Franj where French merchants once stayed, and the bakeries that make the city's famous sanioura biscuits.

            Easy walking. Lunch of fresh fish at the harbour is included.
            TXT,
        'itinerary' => [
            [1, 'Sea castle', 'The castle on its island and the view of the harbour.'],
            [1, 'Soap museum and souks', 'Khan el-Franj, the soap museum and the sweet shops.'],
        ],
    ],
    [
        'operator' => 'Cedars Trails', 'city' => 'Bsharri', 'category' => 'Religious Heritage',
        'title' => 'Monasteries of the Holy Valley',
        'image' => 'mar-elisha.jpg', 'price_cents' => 6500, 'duration_days' => 1,
        'capacity' => 14, 'weekday' => 0, 'season' => $hiking,
        'meeting_point' => 'Saint Saba church square, Bsharri, 9:00 AM',
        'description' => <<<'TXT'
            For those who want to see the monasteries of the Qadisha without three days of trekking. A short, steep path leads down to Mar Elisha, built into the cliff, and on to Qannoubine, seat of the Maronite patriarchs for four centuries.

            The guide explains the hermit tradition that still continues in the valley, and how the monks of Qozhaya ran one of the first printing presses in the Middle East.

            About 4 hours of walking with 450 m of descent and climb. A car takes us back up.
            TXT,
        'itinerary' => [
            [1, 'Mar Elisha', 'The monastery in the cliff and its hermit cells.'],
            [1, 'Qannoubine', 'The patriarchal monastery and its frescoes.'],
        ],
    ],
    [
        'operator' => 'Cedars Trails', 'city' => 'Bsharri', 'category' => 'Nature',
        'title' => 'Cedars of God & Gibran Museum',
        'image' => 'cedars-of-god.jpg', 'price_cents' => 7000, 'duration_days' => 1,
        'capacity' => 20, 'weekday' => 6, 'season' => $allYear,
        'meeting_point' => 'National Museum of Beirut, main gate, 7:30 AM',
        'description' => <<<'TXT'
            The Cedars of God are what is left of the forests that once covered Mount Lebanon, and the tree on the national flag. Some of the cedars in this small UNESCO-listed grove are well over a thousand years old.

            After a quiet walk among them we drive down to Bsharri for the Gibran Museum, set in the old hermitage where the poet of "The Prophet" is buried.

            Easy walking. Warm clothes recommended: the grove is at almost 2,000 m.
            TXT,
        'itinerary' => [
            [1, 'Cedars of God', 'A guided walk through the ancient grove.'],
            [1, 'Gibran Museum', 'Paintings and manuscripts in the monastery of Mar Sarkis.'],
        ],
    ],
    [
        'operator' => 'Phoenician Journeys', 'city' => 'Anjar', 'category' => 'Cultural & Heritage',
        'title' => 'Anjar Umayyad City & Zahle',
        'image' => 'anjar-palace.jpg', 'price_cents' => 7500, 'duration_days' => 1,
        'capacity' => 18, 'weekday' => 3, 'season' => $allYear,
        'meeting_point' => 'National Museum of Beirut, main gate, 8:00 AM',
        'description' => <<<'TXT'
            Anjar is unique in Lebanon: a whole town founded by the Umayyad caliphs in the early 8th century and never built over. Its grid of streets, the four-way tetrapylon and the arcades of the great palace are still there to walk through.

            In the afternoon we continue to Zahle for a long lunch by the Berdawni river, where the restaurants compete to serve the most mezze.

            Easy walking. Lunch included.
            TXT,
        'itinerary' => [
            [1, 'Anjar', 'The Umayyad palace, the tetrapylon and the main street.'],
            [1, 'Zahle', 'Lunch by the Berdawni river and a walk through the town.'],
        ],
    ],
    [
        'operator' => 'Phoenician Journeys', 'city' => 'Byblos', 'category' => 'Food & Wine',
        'title' => 'Byblos Old Port Seafood Evening',
        'image' => 'byblos-harbour.jpg', 'price_cents' => 6000, 'duration_days' => 1,
        'capacity' => 16, 'weekday' => 5, 'season' => $summer,
        'meeting_point' => 'Byblos old harbour, lighthouse side, 6:00 PM',
        'description' => <<<'TXT'
            The old harbour of Byblos at dusk, when the fishing boats are in and the lamps come on. We walk the port with a fisherman who explains what came in that day and how to choose it.

            Dinner is a long seafood mezze on a terrace above the water: grilled fish, calamari, sayadieh rice and arak for those who want it.

            Starts at sunset; you are back in Beirut before 11 PM.
            TXT,
        'itinerary' => [
            [1, 'The fishermen\'s harbour', 'A walk along the port at dusk.'],
            [1, 'Seafood dinner', 'A shared mezze on the water.'],
        ],
    ],
    [
        'operator' => 'Phoenician Journeys', 'city' => 'Faqra', 'category' => 'Adventure & Hiking',
        'title' => 'Faqra Natural Bridge & Roman Ruins Hike',
        'image' => 'faqra-ruins.jpg', 'price_cents' => 6000, 'duration_days' => 1,
        'capacity' => 14, 'weekday' => 6, 'season' => $hiking,
        'meeting_point' => 'Kfardebian church square, 8:30 AM',
        'description' => <<<'TXT'
            High in the Keserwan mountains, the Faqra plateau hides a Roman temple, a great tower and, a short walk away, a natural limestone bridge over a gorge.

            This half-day hike links them through juniper woods and karst fields at 1,600 m, with wide views down to the sea. We finish with a mountain lunch in Kfardebian.

            About 8 km with some rocky sections. Good shoes needed.
            TXT,
        'itinerary' => [
            [1, 'Faqra Roman ruins', 'The temple and the tower on the plateau.'],
            [1, 'Natural bridge', 'Across the karst to the limestone arch, then lunch.'],
        ],
    ],
];
