<?php

/*
| Showcase reviews, read by ShowcaseSeeder (README screenshots only).
|
| Keyed by tour title. Each review is written by a traveler who has a
| confirmed booking on a departure of that tour that is already over (the
| seeder picks one; ReviewPolicy only requires a confirmed booking, but a
| review of a trip that has not happened yet would look wrong).
| [rating, comment, photo files from showcase/images/].
*/

return [
    'Byblos: 7,000 Years in a Day' => [
        [5, 'Our guide was an archaeologist and it showed. She made 7,000 years of history easy to follow without dumbing anything down. The castle view over the harbour is worth the trip alone.', ['byblos-ruins.jpg']],
        [5, 'Perfect day. Grilled fish at the harbour, then ice cream in the souk. Our kids (9 and 12) loved the castle.', []],
        [4, 'Very good tour, but the afternoon in the souk was a bit long for us. Would have liked more time at the ruins instead.', []],
        [5, 'I have been to Byblos before on my own, but this was something else. You only see the layers of the site when someone points them out.', ['byblos-quarter.jpg']],
    ],
    'Jeita Grotto & Harissa Panorama' => [
        [5, 'The boat ride in the lower grotto is magical. Photos are not allowed inside, so you just look, which is better anyway.', []],
        [4, 'Lovely day and well organised. The téléphérique queue was 40 minutes on a Sunday, maybe pick a weekday.', ['jeita-entrance.jpg']],
        [5, 'Took my parents (both over 70) and the pace was perfect for them. The guide was very patient.', []],
    ],
    'Baalbek Temples & Ksara Wine Cellars' => [
        [5, 'Nothing prepares you for the size of the Temple of Jupiter columns. And the Bacchus temple ceiling is incredible.', ['baalbek-columns.jpg']],
        [5, 'Great balance of history and wine. The Ksara caves are cool and quiet after the heat of Baalbek.', []],
        [4, 'Excellent guide, good hotel in Zahle. The drive is long, so bring something to read.', []],
        [3, 'The sites are amazing, but our group was bigger than I expected and it was hard to hear the guide at times.', []],
    ],
    'Qadisha Valley Monasteries Trek' => [
        [5, 'Three days without cars, just monasteries, springs and apple orchards. The guesthouse dinner on the second night was the best meal of my trip.', ['qadisha-road.jpg']],
        [5, 'Hard on the knees going down on day one, as promised. Worth every step.', []],
        [4, 'Beautiful trek and a guide who knows every hermit cave. Day three is tougher than it sounds.', []],
    ],
    'Cedars Snowshoe Weekend' => [
        [5, 'Never done snowshoeing before and it was easy after the first half hour. The cedars under snow are something I will not forget.', []],
        [4, 'Great weekend. The sunrise walk was cancelled because of wind, but they offered an alternative.', []],
    ],
    'Bekaa Wine Route' => [
        [5, 'Three very different wineries and real people behind each of them. We came home with a case of wine.', []],
        [5, 'Anjar on the second morning was a lovely surprise. I had never heard of it.', ['anjar-arches.jpg']],
        [4, 'Lots of wine (in a good way). The guesthouse was charming. Breakfast could be earlier.', []],
    ],
    'Tyre & Sidon Coastal Heritage' => [
        [5, 'The hippodrome in Tyre is huge and we had it almost to ourselves. Then an afternoon on the beach. Perfect.', ['tyre-seats.jpg']],
        [4, 'Sidon\'s soap museum was a highlight. The souk is very real, not touristy at all.', []],
        [5, 'Excellent guide, good mix of ruins, food and free time.', []],
    ],
    'Lebanon Mountain Trail: Shouf Section' => [
        [5, 'Five days of cedar and oak forests and the kindest guesthouse hosts. Best hike I have done in the Middle East.', []],
        [4, 'Well organised, luggage always waiting for us. Day two is long, so train before you come.', []],
        [5, 'Finishing in the palace at Beiteddine felt like a real ending to a real journey.', []],
    ],
    'Tripoli Souks & Street Food' => [
        [5, 'Come hungry is an understatement. The knefeh at the end almost finished me.', []],
        [5, 'Tripoli\'s old town is stunning and nobody talks about it. Our guide knew every shopkeeper.', []],
        [4, 'Delicious and fascinating. Some stops are very crowded at midday.', []],
        [2, 'The food was great but we waited over an hour for a late group member and the tour ran into the evening.', []],
    ],
    'Batroun Beach & Sunset Sail' => [
        [5, 'The sunset from the boat, then fish by the water. That is the Lebanon I came for.', []],
        [4, 'Lovely evening. The swim stop was skipped because of the waves, which was the right call.', []],
        [5, 'The lemonade really is the best in the country.', []],
    ],
    'Beirut Heritage Walk: Corniche to Downtown' => [
        [5, 'Our guide told the story of the city through her own family. It made Beirut make sense to me.', []],
        [5, 'Six kilometres went by fast. Great first day in Beirut.', []],
        [4, 'Very informative. Would be even better with a short break at the halfway point.', []],
    ],
    'Beirut Food Trail: Gemmayzeh & Mar Mikhael' => [
        [5, 'Seven stops, each with a story. Plenty of food, we skipped dinner.', []],
        [5, 'Fun group, warm hosts and the best man\'ouche I have had.', []],
        [3, 'Good food but some stops felt rushed, and one place was closed so we went somewhere less interesting.', []],
    ],
    'Pigeon Rocks Sunset Boat Ride' => [
        [5, 'Short and sweet. Seeing the rocks from the water at sunset is a different experience.', ['pigeon-rocks-sunset.jpg']],
        [4, 'Beautiful, but the boat was quite full. Still recommended.', []],
    ],
    'Harissa & Our Lady of Lebanon' => [
        [5, 'Peaceful and moving. The guide explained the different churches of Lebanon really well.', []],
        [4, 'The view from the top is spectacular. The lunch in the village was simple but good.', []],
    ],
    'Beiteddine Palace & Deir el Qamar' => [
        [5, 'The palace is beautiful and the mosaics are world class. Deir el Qamar feels like stepping back in time.', []],
        [5, 'One of the best day trips from Beirut. The garden lunch was wonderful.', []],
    ],
    'Mountain Village Cooking Day in Deir el Qamar' => [
        [5, 'Our host Um Fadi treated us like family. I now make kibbeh at home in Berlin.', []],
        [5, 'The most personal experience of our trip. Book it.', []],
    ],
    'Shouf Cedar Reserve Day Hike' => [
        [5, 'The ranger guide was fantastic: birds, orchids, even wolf tracks. The thousand-year-old cedars are humbling.', []],
        [4, 'Lovely hike, well paced. The picnic was generous.', []],
    ],
    'Sidon Sea Castle & Old Souks' => [
        [4, 'Small but very charming old town. The sanioura biscuits are addictive.', ['sidon-view.jpg']],
        [5, 'Great guide and the fish lunch at the harbour was perfect.', []],
    ],
    'Monasteries of the Holy Valley' => [
        [5, 'Mar Elisha built into the cliff is breathtaking. The walk back up is steep, but a car waits halfway.', []],
        [4, 'Moving and quiet. Wear good shoes.', []],
    ],
    'Cedars of God & Gibran Museum' => [
        [5, 'Walking among trees that were already old when the Crusaders came. And the Gibran museum is lovely.', ['cedar-grove.jpg']],
        [4, 'Long drive but worth it. It was cold up there in October, bring a jacket.', []],
        [5, 'The guide read us passages from The Prophet in the grove. Unexpected and beautiful.', []],
    ],
    'Anjar Umayyad City & Zahle' => [
        [5, 'Anjar is a hidden gem, almost no other visitors. The lunch in Zahle was a feast.', []],
        [4, 'Very good. The guide\'s knowledge of the Umayyad period was impressive.', []],
    ],
    'Byblos Old Port Seafood Evening' => [
        [5, 'The harbour at dusk is magical and the seafood mezze never stopped coming.', []],
        [4, 'Lovely evening, very relaxed. A bit pricey for what is mostly dinner, but the setting is unique.', []],
    ],
    'Faqra Natural Bridge & Roman Ruins Hike' => [
        [5, 'The natural bridge is spectacular and the ruins on the plateau are so atmospheric.', []],
        [4, 'Nice hike with great views. Some rocky parts, so not for beginners.', []],
    ],
];
