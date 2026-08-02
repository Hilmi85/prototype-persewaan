<?php

use Illuminate\Support\Facades\Route;

test('all controller routes reference existing public actions', function () {
    $invalidActions = collect(Route::getRoutes())
        ->map(function ($route): ?string {
            $action = $route->getActionName();

            if (! str_contains($action, '@')) {
                return null;
            }

            [$controller, $method] = explode('@', $action, 2);

            if (! class_exists($controller) || ! method_exists($controller, $method)) {
                return $action;
            }

            return (new ReflectionMethod($controller, $method))->isPublic()
                ? null
                : $action;
        })
        ->filter()
        ->values()
        ->all();

    expect($invalidActions)->toBeEmpty();
});
