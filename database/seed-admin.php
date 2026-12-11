<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$email = getenv('ADMIN_INITIAL_EMAIL') ?: '';
$password = getenv('ADMIN_INITIAL_PASSWORD') ?: '';

$created = (new App\Models\User())->seedAdminIfMissing($email, $password);
fwrite(STDOUT, $created ? "Initial admin created.\n" : "Initial admin already exists.\n");
