<?php

test('the application address opens the admin panel', function () {
    $response = $this->get('/');

    $response->assertRedirect('/admin');
});
