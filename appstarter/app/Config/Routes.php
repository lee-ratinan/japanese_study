<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::create');
$routes->post('logout', 'Auth::logout');

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');
    $routes->get('search', 'Search::index');
    $routes->get('password', 'Auth::password');
    $routes->post('password', 'Auth::changePassword');
    $routes->get('profile', 'Profile::index');
    $routes->post('profile', 'Profile::update');
    $routes->get('avatar/(:segment)', 'Profile::avatar/$1');
    $routes->get('ranks', 'Leaderboard::index');
    $routes->get('reference', 'Reference::index');
    $routes->get('kana', 'Kana::index');
    $routes->get('conjugation', 'Conjugation::index');
    $routes->get('hangul', 'Hangul::index');
    $routes->get('zhuyin', 'Zhuyin::index');
    $routes->get('jyutping', 'Jyutping::index');
    $routes->get('thai', 'Thai::index');

    $routes->get('words', 'Vocabulary::index');
    $routes->get('words/new', 'Vocabulary::new');
    $routes->post('words', 'Vocabulary::create');
    $routes->get('words/(:num)', 'Vocabulary::show/$1');
    $routes->get('words/(:num)/edit', 'Vocabulary::edit/$1');
    $routes->post('words/(:num)', 'Vocabulary::update/$1');
    $routes->post('words/(:num)/learn', 'Vocabulary::learn/$1');
    $routes->post('words/(:num)/forget', 'Vocabulary::forget/$1');

    $routes->get('grammar', 'Grammar::index');
    $routes->get('grammar/new', 'Grammar::new');
    $routes->post('grammar', 'Grammar::create');
    $routes->get('grammar/(:num)', 'Grammar::show/$1');
    $routes->get('grammar/(:num)/edit', 'Grammar::edit/$1');
    $routes->post('grammar/(:num)', 'Grammar::update/$1');
    $routes->post('grammar/(:num)/learn', 'Grammar::learn/$1');
    $routes->post('grammar/(:num)/forget', 'Grammar::forget/$1');

    $routes->get('quiz', 'Quiz::index');
    $routes->post('quiz/start', 'Quiz::start');
    $routes->get('quiz/play', 'Quiz::play');
    $routes->post('quiz/answer', 'Quiz::answer');
    $routes->get('quiz/result', 'Quiz::result');

    $routes->get('api/conjugate', 'Api::conjugate');
    $routes->get('api/meanings', 'Api::meanings');
    $routes->get('api/reading', 'Api::reading');
});
