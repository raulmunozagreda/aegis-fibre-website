<?php
// Creates or changes the password of the panel:
//   C:/xampp/php/php.exe tools/panel-password.php
//
// It saves config/panel.php with a hash: enough to check the password, but not to know it.
// The host needs its own copy of that file in its config folder.

declare(strict_types=1);

function ask(string $question): string
{
    echo $question;
    $answer = rtrim((string) fgets(STDIN), "\r\n");
    // Goes back up and erases the line, so the password does not stay on the screen
    echo "\e[1A\e[2K";
    return $answer;
}

echo "At least 12 characters. Letters without accents, numbers, spaces and symbols.\n";
echo "Best a long phrase that you do not use anywhere else.\n\n";

$password = ask('New password: ');
// The console changes accented letters, so the browser would later send a different text.
// 72 is the limit of bcrypt: it ignores whatever comes after.
if (!preg_match('/^[ -~]{12,72}$/D', $password)) {
    exit("Not saved: it must have between 12 and 72 characters, without accents.\n");
}
if (ask('Once more: ') !== $password) {
    exit("Not saved: they are not the same.\n");
}

$file = dirname(__DIR__) . '/config/panel.php';
$hash = password_hash($password, PASSWORD_BCRYPT);
file_put_contents($file, "<?php\n// Made by tools/panel-password.php. Not in git.\n\nreturn ['password_hash' => '$hash'];\n");
echo "Saved in config/panel.php\n";
