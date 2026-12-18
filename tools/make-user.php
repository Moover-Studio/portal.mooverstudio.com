<?php
// tools/make-user.php - CLI only. Prints a PORTAL_USERS entry for .env with a bcrypt hash.
// Usage: php tools/make-user.php email@domain "Display Name" [password]
// Without a password a random one is generated and printed once. Join several entries with ";".
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
[$self, $email, $name, $pass] = array_pad($argv, 4, '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || trim($name) === '') {
    fwrite(STDERR, "Usage: php tools/make-user.php email@domain \"Display Name\" [password]\n");
    exit(1);
}
$generated = $pass === '';
if ($generated) $pass = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Kx'), '=');
if (strlen($pass) < 10) { fwrite(STDERR, "Password must be at least 10 characters.\n"); exit(1); }
$entry = strtolower($email) . '|' . str_replace(['|', ';'], '', trim($name)) . '|' . password_hash($pass, PASSWORD_DEFAULT);
echo "PORTAL_USERS=\"$entry\"\n";
if ($generated) echo "Password (shown once): $pass\n";
