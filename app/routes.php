<?php
// Every page: its HTTP method, who answers and its URL in each language.

return [
    'home' => ['method' => 'GET', 'action' => 'PageController@home', 'en' => '/', 'es' => '/es'],
    'privacy' => ['method' => 'GET', 'action' => 'PageController@privacy', 'en' => '/privacy', 'es' => '/es/privacidad'],
    'legal' => ['method' => 'GET', 'action' => 'PageController@legal', 'en' => '/legal', 'es' => '/es/legal'],
];
