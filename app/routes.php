<?php
// Every page: its HTTP method, who answers and its URL in each language.

return [
    'home' => ['method' => 'GET', 'action' => 'PageController@home', 'en' => '/', 'es' => '/es'],
    'contact' => ['method' => 'POST', 'action' => 'ContactController@send', 'en' => '/contact', 'es' => '/es/contacto'],
    'contact_back' => ['method' => 'GET', 'action' => 'PageController@backToForm', 'en' => '/contact', 'es' => '/es/contacto'],
    'thanks' => ['method' => 'GET', 'action' => 'PageController@thanks', 'en' => '/thank-you', 'es' => '/es/gracias'],
    'privacy' => ['method' => 'GET', 'action' => 'PageController@privacy', 'en' => '/privacy', 'es' => '/es/privacidad'],
    'legal' => ['method' => 'GET', 'action' => 'PageController@legal', 'en' => '/legal', 'es' => '/es/legal'],
];
