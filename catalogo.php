<?php
// Punto de entrada público de Laravel para el catálogo.
use Illuminate\Http\Request;
require __DIR__.'/backend/vendor/autoload.php';
$app = require __DIR__.'/backend/bootstrap/app.php';
$app->handleRequest(Request::capture());
