<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->beforeEach(function () {
    $this->s = $this->subject();
    $this->u = fn (string $path = '') => $this->at($this->s, $path);
})->in('Feature/Editing');
