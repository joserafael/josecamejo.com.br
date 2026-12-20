<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('seo/blog/(:segment)', 'SeoController::post/$1');
$routes->get('sitemap.xml', 'SeoController::sitemap');
$routes->get('rss.xml', 'SeoController::rss');
$routes->get('rss/(pt|en|es)\.xml', 'SeoController::rss/$1');

$routes->group('api/v1', ['namespace' => 'App\Controllers\Api'], static function (RouteCollection $routes) {
    // CORS preflight
    $routes->options('(:any)', static fn () => service('response')->setStatusCode(204));

    // Authentication
    $routes->post('auth/login', 'AuthController::login');
    $routes->group('auth', ['filter' => 'auth'], static function (RouteCollection $routes) {
        $routes->get('me', 'AuthController::me');
        $routes->put('profile', 'AuthController::updateProfile');
        $routes->patch('profile', 'AuthController::updateProfile');
        $routes->put('password', 'AuthController::updatePassword');
        $routes->patch('password', 'AuthController::updatePassword');
        $routes->post('logout', 'AuthController::logout');
        $routes->post('logout-all', 'AuthController::logoutAll');
    });

    // Public Blog Endpoints
    $routes->get('captcha', 'CaptchaController::generate');
    $routes->get('posts', 'PostController::index');
    $routes->get('posts/(:segment)/comments', 'PostController::comments/$1');
    $routes->post('posts/(:segment)/comments', 'PostController::storeComment/$1');
    $routes->post('posts/(:segment)/share', 'PostController::share/$1');
    $routes->get('posts/(:segment)', 'PostController::show/$1');

    $routes->get('categories', 'CategoryController::index');
    $routes->get('categories/(:segment)', 'CategoryController::show/$1');

    $routes->get('tags', 'TagController::index');

    $routes->post('messages', 'MessageController::store');

    // Public Visit Tracking
    $routes->post('analytics/visit', 'AnalyticsController::track');

    // Admin Endpoints (Bearer token + is_admin = 1)
    $routes->group('admin', [
        'namespace' => 'App\Controllers\Api\Admin',
        'filter'    => ['auth', 'admin'],
    ], static function (RouteCollection $routes) {
        // Posts
        $routes->get('posts', 'PostController::index');
        $routes->post('posts', 'PostController::create');
        $routes->get('posts/(:num)', 'PostController::show/$1');
        $routes->put('posts/(:num)', 'PostController::update/$1');
        $routes->patch('posts/(:num)', 'PostController::update/$1');
        $routes->delete('posts/(:num)', 'PostController::delete/$1');

        // Categories
        $routes->get('categories', 'CategoryController::index');
        $routes->post('categories', 'CategoryController::create');
        $routes->get('categories/(:num)', 'CategoryController::show/$1');
        $routes->put('categories/(:num)', 'CategoryController::update/$1');
        $routes->patch('categories/(:num)', 'CategoryController::update/$1');
        $routes->delete('categories/(:num)', 'CategoryController::delete/$1');

        // Subcategories
        $routes->get('subcategories', 'SubcategoryController::index');
        $routes->post('subcategories', 'SubcategoryController::create');
        $routes->get('subcategories/(:num)', 'SubcategoryController::show/$1');
        $routes->put('subcategories/(:num)', 'SubcategoryController::update/$1');
        $routes->patch('subcategories/(:num)', 'SubcategoryController::update/$1');
        $routes->delete('subcategories/(:num)', 'SubcategoryController::delete/$1');

        // Tags
        $routes->get('tags', 'TagController::index');
        $routes->post('tags', 'TagController::create');
        $routes->get('tags/(:num)', 'TagController::show/$1');
        $routes->put('tags/(:num)', 'TagController::update/$1');
        $routes->patch('tags/(:num)', 'TagController::update/$1');
        $routes->delete('tags/(:num)', 'TagController::delete/$1');

        // Images (Media)
        $routes->get('images', 'ImageController::index');
        $routes->post('images', 'ImageController::create');
        $routes->get('images/(:num)', 'ImageController::show/$1');
        $routes->put('images/(:num)', 'ImageController::update/$1');
        $routes->patch('images/(:num)', 'ImageController::update/$1');
        $routes->delete('images/(:num)', 'ImageController::delete/$1');

        // Videos (Media)
        $routes->get('videos', 'VideoController::index');
        $routes->post('videos', 'VideoController::create');
        $routes->get('videos/(:num)', 'VideoController::show/$1');
        $routes->put('videos/(:num)', 'VideoController::update/$1');
        $routes->patch('videos/(:num)', 'VideoController::update/$1');
        $routes->delete('videos/(:num)', 'VideoController::delete/$1');

        // Comments Moderation
        $routes->get('comments', 'CommentController::index');
        $routes->patch('comments/(:num)/approve', 'CommentController::approve/$1');
        $routes->patch('comments/(:num)/reject', 'CommentController::reject/$1');
        $routes->delete('comments/(:num)', 'CommentController::delete/$1');

        // Contact Messages
        $routes->get('messages', 'MessageController::index');
        $routes->get('messages/(:num)', 'MessageController::show/$1');
        $routes->post('messages/(:num)/reply', 'MessageController::reply/$1');
        $routes->delete('messages/(:num)', 'MessageController::delete/$1');

        // Analytics / Statistics
        $routes->get('analytics', 'AnalyticsController::index');

        // NFS-e Nacional (Indaiatuba/SP - IBGE 3520509)
        $routes->get('nfse', 'NfseController::index');
        $routes->post('nfse', 'NfseController::create');
        $routes->get('nfse/parametros/(:segment)', 'NfseController::parametros/$1');

        // NFS-e Clientes (Tomadores)
        $routes->get('nfse/clientes', 'NfseClienteController::index');
        $routes->post('nfse/clientes', 'NfseClienteController::create');
        $routes->get('nfse/clientes/(:num)', 'NfseClienteController::show/$1');
        $routes->put('nfse/clientes/(:num)', 'NfseClienteController::update/$1');
        $routes->patch('nfse/clientes/(:num)', 'NfseClienteController::update/$1');
        $routes->delete('nfse/clientes/(:num)', 'NfseClienteController::delete/$1');

        $routes->get('nfse/(:num)', 'NfseController::show/$1');
        $routes->post('nfse/(:num)/reenviar', 'NfseController::reenviar/$1');
        $routes->post('nfse/(:num)/cancelar', 'NfseController::cancelar/$1');
    });
});
