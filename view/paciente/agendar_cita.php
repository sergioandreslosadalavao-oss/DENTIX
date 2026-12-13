<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
(new \Dentix\Controllers\PacienteController($db))->redirectToBooking();
