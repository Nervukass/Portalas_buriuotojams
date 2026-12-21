<?php
/**
 * Paleisti tik vietinėje kūrimo aplinkoje:
 * php database/seed_demo_users.php
 *
 * Slaptažodžiai į duomenų bazę įrašomi tik per password_hash().
 */

require_once __DIR__ . '/../app/config/database.php';

$demoUsers = array(
    array(
        'name' => 'Demonstracinis vartotojas',
        'email' => 'vartotojas@buriuotojai.test',
        'password' => 'Buriuotojas2026!',
        'role' => 'user',
    ),
    array(
        'name' => 'Demonstracinis administratorius',
        'email' => 'administratorius@buriuotojai.test',
        'password' => 'Administratorius2026!',
        'role' => 'admin',
    ),
    array(
        'name' => 'Demonstracinis regatų organizatorius',
        'email' => 'organizatorius@buriuotojai.test',
        'password' => 'Organizatorius2026!',
        'role' => 'organizer',
    ),
    array(
        'name' => 'Testinis administratorius',
        'email' => 'test.admin@buriuotojai.test',
        'password' => '123',
        'role' => 'admin',
    ),
);

try {
    $database = getDatabaseConnection();
    $findStatement = $database->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $insertStatement = $database->prepare(
        'INSERT INTO users (name, email, password_hash, role, email_verified_at, verification_token)
         VALUES (:name, :email, :password_hash, :role, NOW(), NULL)'
    );
    $userIds = array();

    foreach ($demoUsers as $demoUser) {
        $findStatement->execute(array(':email' => $demoUser['email']));
        $existingUser = $findStatement->fetch();

        if ($existingUser === false) {
            $insertStatement->execute(array(
                ':name' => $demoUser['name'],
                ':email' => $demoUser['email'],
                ':password_hash' => password_hash($demoUser['password'], PASSWORD_DEFAULT),
                ':role' => $demoUser['role'],
            ));
            $userIds[$demoUser['role']] = (int) $database->lastInsertId();
            echo 'Sukurtas: ' . $demoUser['email'] . PHP_EOL;
        } else {
            $userIds[$demoUser['role']] = (int) $existingUser['id'];
            echo 'Jau yra: ' . $demoUser['email'] . PHP_EOL;
        }
    }

    $regionStatement = $database->prepare('SELECT id FROM regions WHERE name = :name LIMIT 1');
    $regionStatement->execute(array(':name' => 'Kauno marios'));
    $region = $regionStatement->fetch();

    if ($region !== false && isset($userIds['user'])) {
        $preferenceStatement = $database->prepare(
            'SELECT id FROM user_preferences WHERE user_id = :user_id AND region_id = :region_id LIMIT 1'
        );
        $preferenceStatement->execute(array(':user_id' => $userIds['user'], ':region_id' => $region['id']));

        if ($preferenceStatement->fetch() === false) {
            $insertPreferenceStatement = $database->prepare(
                'INSERT INTO user_preferences (user_id, region_id, min_wind_speed, max_wind_speed, wind_direction, is_active)
                 VALUES (:user_id, :region_id, :min_wind_speed, :max_wind_speed, :wind_direction, :is_active)'
            );
            $insertPreferenceStatement->execute(array(
                ':user_id' => $userIds['user'],
                ':region_id' => $region['id'],
                ':min_wind_speed' => 8.00,
                ':max_wind_speed' => 20.00,
                ':wind_direction' => 'W',
                ':is_active' => 1,
            ));
            echo 'Sukurti demonstraciniai vėjo nustatymai: Kauno marios.' . PHP_EOL;
        }
    }

    echo 'Demonstracinių vartotojų sėjimas baigtas.' . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Demonstracinių vartotojų sukurti nepavyko.' . PHP_EOL);
    exit(1);
}
