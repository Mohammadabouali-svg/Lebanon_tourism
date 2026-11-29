<?php

/*
| Showcase people, read by ShowcaseSeeder (README screenshots only).
|
| Fictional names, addresses on the reserved .test domain (RFC 2606): no
| real person's data. Every password is "password", like the demo accounts.
*/

return [
    // New operators, next to the demo ones (Cedars Trails, Phoenician
    // Journeys, Bekaa Valley Escapes). 'status': what the admin decides.
    'operators' => [
        ['name' => 'Joelle Matta', 'email' => 'joelle@beirut-walks.test', 'company' => 'Beirut Walks', 'status' => 'approved'],
        ['name' => 'Samir Bou Khalil', 'email' => 'samir@shouf-heritage.test', 'company' => 'Shouf Heritage Tours', 'status' => 'approved'],
        ['name' => 'Tarek Fakhoury', 'email' => 'tarek@akkar-highlands.test', 'company' => 'Akkar Highlands', 'status' => 'pending'],
        ['name' => 'Hadi Moussa', 'email' => 'hadi@litani-rafting.test', 'company' => 'Litani River Rafting', 'status' => 'suspended'],
    ],

    // Travelers. 'suspended' => true: an account the admin suspended.
    'travelers' => [
        ['name' => 'Layla Haddad', 'email' => 'layla.haddad@example.test'],
        ['name' => 'Omar Khalil', 'email' => 'omar.khalil@example.test'],
        ['name' => 'Sophie Laurent', 'email' => 'sophie.laurent@example.test'],
        ['name' => 'Daniel Becker', 'email' => 'daniel.becker@example.test'],
        ['name' => 'Rita Aoude', 'email' => 'rita.aoude@example.test'],
        ['name' => 'Ziad Nasr', 'email' => 'ziad.nasr@example.test'],
        ['name' => 'Emma Thompson-Reid', 'email' => 'emma.reid@example.test'],
        ['name' => 'Marco Bellini', 'email' => 'marco.bellini@example.test'],
        ['name' => 'Yasmine Saleh', 'email' => 'yasmine.saleh@example.test'],
        ['name' => 'Georges Abi Nader', 'email' => 'georges.abinader@example.test'],
        ['name' => 'Hannah Schmidt', 'email' => 'hannah.schmidt@example.test'],
        ['name' => 'Karim Mansour', 'email' => 'karim.mansour@example.test'],
        ['name' => 'Nour Hamdan', 'email' => 'nour.hamdan@example.test'],
        ['name' => 'Lucas Martin', 'email' => 'lucas.martin@example.test'],
        ['name' => 'Aya Tannous', 'email' => 'aya.tannous@example.test'],
        ['name' => 'James O\'Connor', 'email' => 'james.oconnor@example.test'],
        ['name' => 'Mira Sfeir', 'email' => 'mira.sfeir@example.test'],
        ['name' => 'Ana Costa', 'email' => 'ana.costa@example.test'],
        ['name' => 'Elias Daher', 'email' => 'elias.daher@example.test'],
        ['name' => 'Chloe Dubois', 'email' => 'chloe.dubois@example.test'],
        ['name' => 'Fouad Itani', 'email' => 'fouad.itani@example.test'],
        ['name' => 'Sara Lindqvist', 'email' => 'sara.lindqvist@example.test'],
        ['name' => 'Bassam Chidiac', 'email' => 'bassam.chidiac@example.test'],
        ['name' => 'Nadia Farah', 'email' => 'nadia.farah@example.test'],
        ['name' => 'Tom Willems', 'email' => 'tom.willems@example.test'],
        ['name' => 'Rania Kassab', 'email' => 'rania.kassab@example.test'],
        ['name' => 'Peter Novak', 'email' => 'peter.novak@example.test'],
        ['name' => 'Lea Bou Saab', 'email' => 'lea.bousaab@example.test'],
        ['name' => 'Ahmad Zein', 'email' => 'ahmad.zein@example.test', 'suspended' => true],
        ['name' => 'Isabel Romero', 'email' => 'isabel.romero@example.test'],
    ],
];
