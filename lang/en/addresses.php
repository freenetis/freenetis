<?php

declare(strict_types=1);

return [
    'fields' => [
        'point_name' => 'Address point name',
        'town_id' => 'Town',
        'street_id' => 'Street',
        'street_number' => 'House number',
        'country_id' => 'Country',
        'gps' => 'GPS',
        'allow_invalid' => 'Incomplete address',
        'town' => 'Name of the town',
        'quarter' => 'Quarter',
        'zip_code' => 'Zip code',
        'street' => 'Name of the street',
    ],
    'groups' => [
        'town' => 'The town',
        'street' => 'The street',
    ],
    'help' => [
        'point_name' => 'For example Transmitter Javorník. You find the point by its name next time. The name is shared by everybody at this point.',
        'street_id' => 'A town without streets has its own name for one.',
        'street_number' => 'For example 367/5 or ev.č.12.',
        'gps' => 'The latitude and the longitude, for example 49.0880, 17.8735.',
        'allow_invalid' => 'An address without a street or a complete number.',
        'quarter' => 'Leave it empty if the town has no quarters.',
    ],
    'lookup' => 'Find an address or a named address point',
    'sources' => [
        'ours' => 'In the system',
        'register' => 'Register of addresses',
    ],
    'messages' => [
        'town_saved' => 'The town has been added.',
        'street_saved' => 'The street has been added.',
    ],
    'validation' => [
        'town' => 'Pick a town from the list.',
        'street' => 'Pick a street of the chosen town.',
        'street_number' => 'The house number is not complete. Enter it as 367, 367/5 or ev.č.12.',
        'gps' => 'Enter the coordinates as 49.0880, 17.8735.',
        'town_exists' => 'This town is already in the list.',
        'street_exists' => 'The town already has this street.',
    ],
    'register_unavailable' => 'The register of addresses is not answering. Only addresses of the system are offered.',
    'place_not_found' => 'No place was found for this address.',
    'map_unavailable' => 'The map is not answering. Enter the coordinates yourself, or leave them empty.',
];
