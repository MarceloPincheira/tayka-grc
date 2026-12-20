<?php

use Inertia\Testing\AssertableInertia as Page;

use function Pest\Laravel\get;

it('permite consultar la guía local sin exponer información de negocio', function () {
    get('/')->assertRedirect('/diseno');
    get('/diseno')->assertOk()->assertInertia(fn (Page $page) => $page->component('DesignSystem')->missing('auth')->missing('users'));
    get('/horizon')->assertForbidden();
});
