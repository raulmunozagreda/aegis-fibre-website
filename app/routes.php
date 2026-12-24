<?php
// Every page: its HTTP method, who answers and its URL in each language.

return [
    'home' => ['method' => 'GET', 'action' => 'PageController@home', 'en' => '/', 'es' => '/es'],
    'contact' => ['method' => 'POST', 'action' => 'ContactController@send', 'en' => '/contact', 'es' => '/es/contacto'],
    'contact_back' => ['method' => 'GET', 'action' => 'PageController@backToForm', 'en' => '/contact', 'es' => '/es/contacto'],
    'thanks' => ['method' => 'GET', 'action' => 'PageController@thanks', 'en' => '/thank-you', 'es' => '/es/gracias'],
    'privacy' => ['method' => 'GET', 'action' => 'PageController@privacy', 'en' => '/privacy', 'es' => '/es/privacidad'],
    'legal' => ['method' => 'GET', 'action' => 'PageController@legal', 'en' => '/legal', 'es' => '/es/legal'],

    // Private. OwnerController asks for the session in its constructor.
    'panel' => ['method' => 'GET', 'action' => 'PanelController@list', 'en' => '/panel', 'es' => '/es/panel'],
    'panel_login' => ['method' => 'GET', 'action' => 'LoginController@form', 'en' => '/panel/login', 'es' => '/es/panel/entrar'],
    'panel_enter' => ['method' => 'POST', 'action' => 'LoginController@enter', 'en' => '/panel/login', 'es' => '/es/panel/entrar'],
    'panel_logout' => ['method' => 'POST', 'action' => 'LoginController@leave', 'en' => '/panel/logout', 'es' => '/es/panel/salir'],
    'panel_message' => ['method' => 'GET', 'action' => 'PanelController@message', 'en' => '/panel/message', 'es' => '/es/panel/mensaje'],
    'panel_status' => ['method' => 'POST', 'action' => 'PanelController@status', 'en' => '/panel/status', 'es' => '/es/panel/estado'],
    'panel_delete' => ['method' => 'GET', 'action' => 'PanelController@confirmDelete', 'en' => '/panel/delete', 'es' => '/es/panel/borrar'],
    'panel_remove' => ['method' => 'POST', 'action' => 'PanelController@delete', 'en' => '/panel/delete', 'es' => '/es/panel/borrar'],
    'panel_clients' => ['method' => 'GET', 'action' => 'ClientController@list', 'en' => '/panel/clients', 'es' => '/es/panel/clientes'],
    'panel_client' => ['method' => 'GET', 'action' => 'ClientController@show', 'en' => '/panel/client', 'es' => '/es/panel/cliente'],
    'panel_client_new' => ['method' => 'GET', 'action' => 'ClientController@form', 'en' => '/panel/clients/new', 'es' => '/es/panel/clientes/nuevo'],
    'panel_client_create' => ['method' => 'POST', 'action' => 'ClientController@create', 'en' => '/panel/clients/new', 'es' => '/es/panel/clientes/nuevo'],
    'panel_client_edit' => ['method' => 'GET', 'action' => 'ClientController@edit', 'en' => '/panel/client/edit', 'es' => '/es/panel/cliente/editar'],
    'panel_client_update' => ['method' => 'POST', 'action' => 'ClientController@update', 'en' => '/panel/client/edit', 'es' => '/es/panel/cliente/editar'],
    'panel_client_delete' => ['method' => 'GET', 'action' => 'ClientController@confirmDelete', 'en' => '/panel/client/delete', 'es' => '/es/panel/cliente/borrar'],
    'panel_client_remove' => ['method' => 'POST', 'action' => 'ClientController@delete', 'en' => '/panel/client/delete', 'es' => '/es/panel/cliente/borrar'],
];
