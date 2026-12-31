<?php

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

return function (RouteBuilder $routes): void {
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        $builder->connect('/', ['controller' => 'Pages', 'action' => 'home']);
        $builder->connect('/player', ['controller' => 'Pages', 'action' => 'player']);
        $builder->connect('/player/', ['controller' => 'Pages', 'action' => 'player']);
        $builder->connect('/privacy-policy', ['controller' => 'Pages', 'action' => 'privacyPolicy']);
        $builder->connect('/privacy-policy/', ['controller' => 'Pages', 'action' => 'privacyPolicy']);
        $builder->connect('/term_of_service', ['controller' => 'Pages', 'action' => 'termOfService']);
        $builder->connect('/term_of_service/', ['controller' => 'Pages', 'action' => 'termOfService']);
        $builder->redirect('/clients/web-vidaa', '/player', ['status' => 302]);
        $builder->redirect('/admin', '/admin/dashboard', ['status' => 302]);
        $builder->redirect('/admin/', '/admin/dashboard', ['status' => 302]);
    });

    $routes->prefix('Admin', function (RouteBuilder $builder): void {
        $builder->connect('/login', ['controller' => 'Auth', 'action' => 'login']);
        $builder->connect('/logout', ['controller' => 'Auth', 'action' => 'logout']);
        $builder->connect('/dashboard', ['controller' => 'Dashboard', 'action' => 'index']);
        $builder->connect('/dashboard/status', ['controller' => 'Dashboard', 'action' => 'status']);
        $builder->connect('/dealers', ['controller' => 'Dealers', 'action' => 'index']);
        $builder->connect('/dealers/edit/{id}', ['controller' => 'Dealers', 'action' => 'edit'])
            ->setPatterns(['id' => '\d+'])->setPass(['id']);
        $builder->connect('/dealers/device/add/{dealerId}', ['controller' => 'Dealers', 'action' => 'addDevice'])
            ->setPatterns(['dealerId' => '\d+'])->setPass(['dealerId']);
        $builder->connect('/dealers/device/edit/{id}', ['controller' => 'Dealers', 'action' => 'editDevice'])
            ->setPatterns(['id' => '\d+'])->setPass(['id']);
        $builder->connect('/dealers/device/delete/{id}', ['controller' => 'Dealers', 'action' => 'deleteDevice'])
            ->setPatterns(['id' => '\d+'])->setPass(['id']);
        $builder->connect('/dealers/device/regenerate-token/{id}', ['controller' => 'Dealers', 'action' => 'regenerateDeviceToken'])
            ->setPatterns(['id' => '\d+'])->setPass(['id']);
        $builder->connect('/playlists', ['controller' => 'Playlists', 'action' => 'index']);
        $builder->connect('/playlists/process', ['controller' => 'Playlists', 'action' => 'process']);
        $builder->connect('/playlists/jobs', ['controller' => 'Playlists', 'action' => 'jobs']);
        $builder->connect('/playlists/add', ['controller' => 'Playlists', 'action' => 'add']);
        $builder->connect('/playlists/edit/{id}', ['controller' => 'Playlists', 'action' => 'edit'])
            ->setPatterns(['id' => '\d+'])->setPass(['id']);
        $builder->connect('/playlists/delete/{id}', ['controller' => 'Playlists', 'action' => 'delete'])
            ->setPatterns(['id' => '\d+'])->setPass(['id']);
        $builder->connect('/settings', ['controller' => 'Settings', 'action' => 'index']);
    });

    $routes->scope('/api', function (RouteBuilder $builder): void {
        $builder->connect('/login', ['controller' => 'Api', 'action' => 'login'])
            ->setMethods(['POST', 'OPTIONS']);
        $builder->connect('/sync', ['controller' => 'Api', 'action' => 'sync'])
            ->setMethods(['GET', 'OPTIONS']);
        $builder->connect('/heartbeat', ['controller' => 'Api', 'action' => 'heartbeat'])
            ->setMethods(['POST', 'OPTIONS']);
        $builder->connect('/stream/{id}', ['controller' => 'Api', 'action' => 'stream'])
            ->setPatterns(['id' => '\d+'])->setPass(['id'])
            ->setMethods(['GET', 'HEAD', 'OPTIONS']);
    });
};
