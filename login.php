<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';
startAuthSession();

if (isset($_SESSION['user'])) {
    redirectTo('index.html');
}

// Both forms post here. The submitted action also selects the tab shown after an error.
$action = formValue('action');
$isRegister = $action === 'register';
$username = trim(formValue('username'));
$email = trim(formValue('email'));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = formValue('password');
    // Bcrypt uses at most 72 bytes and rejects null bytes.
    $validPassword = strlen($password) <= 72 && !str_contains($password, "\0");

    try {
        if (!validCsrfToken()) {
            http_response_code(403);
            $error = 'Your session has expired. Please submit the form again.';
        } elseif ($isRegister) {
            if (!preg_match('/\A[A-Za-z0-9_]{3,15}\z/', $username)) {
                $error = 'Use 3 to 15 letters, numbers, or underscores for your username.';
            } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid email address.';
            } elseif (!$validPassword || !preg_match('/.{8}/us', $password)) {
                $error = 'Use a password of at least 8 characters and at most 72 bytes.';
            } elseif ($password !== formValue('password_confirmation')) {
                $error = 'Passwords do not match.';
            } else {
                $createdAt = gmdate('Y-m-d');
                $database = userDatabase();
                // A duplicate username or email inserts zero rows and skips automatic sign-in.
                $insert = $database->prepare(
                    'INSERT INTO users (username, email, password_hash, created_at)
                     VALUES (?, ?, ?, ?) ON CONFLICT DO NOTHING'
                );
                $insert->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $createdAt]);

                if ($insert->rowCount() === 1) {
                    signIn($username, $createdAt);
                }

                $error = 'That username or email is already in use.';
            }
        } elseif ($action === 'login') {
            // Use the same error for an unknown account and an incorrect password.
            $error = 'Incorrect username or password.';
            if ($username !== '' && $password !== '' && $validPassword) {
                $database = userDatabase();
                $query = $database->prepare(
                    'SELECT username, password_hash, created_at FROM users WHERE username = ?'
                );
                $query->execute([$username]);
                $user = $query->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password_hash'])) {
                    signIn($user['username'], $user['created_at']);
                }
            }
        } else {
            http_response_code(400);
            $error = 'Choose Login or Register.';
        }
    } catch (RuntimeException $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = 'Could not access accounts. Please try again later.';
    }
}

// Both POST forms submit this token to confirm they belong to the current session.
$token = escapeHtml(csrfToken());
?>
<!DOCTYPE html>
<html lang="hr" style="font-size: clamp(12px, 1vw, 40px);">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login</title>

  <style type="text/tailwindcss">
    @font-face {
      font-family: "Milker";
      src: url("fonts/milker/Milker.otf");
    }

    @theme {
      --font-milker: "Milker", sans-serif;
    }
  </style>

  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <script src="js/header.js"></script>
</head>
<body class="min-h-screen flex flex-col" style="background-image: url(img/background.png); background-size: cover; background-position: center;">
  <site-header></site-header>

  <div class="flex-1 flex items-center justify-center">
    <div class="w-11/12 sm:w-1/2 md:w-1/3 lg:w-1/4 bg-gray-500 text-gray-50 grid grid-cols-2 grid-rows-[auto_1fr]">
      <input type="button" value="Login" id="LoginButton" class="border-gray-700 border-5 bg-gray-600 hover:bg-gray-400 disabled:bg-gray-500 text-xl">
      <input type="button" value="Register" id="RegisterButton" class="border-gray-700 border-5 border-b-gray-500 border-l-0 hover:bg-gray-400 disabled:bg-gray-500 text-xl">

      <div class="col-span-2 border-gray-700 border-5 border-t-0 flex flex-col items-center justify-center px-3">
        <?php if ($error !== ''): ?>
          <p role="alert" class="py-2 text-center text-red-100"><?= escapeHtml($error) ?></p>
        <?php endif; ?>

        <div id="LoginWindow" class="text-center <?= $isRegister ? 'hidden' : '' ?>">
          <h2 class="text-3xl font-bold">Login</h2>
          <form action="login.php" method="post" class="flex flex-col items-start justify-center">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            <label for="LoginUsername" class="text-xl">Username: </label>
            <input type="text" name="username" id="LoginUsername" value="<?= escapeHtml($isRegister ? '' : $username) ?>" maxlength="15" autocomplete="username" required class="bg-gray-50 text-gray-600 text-xl font-bold">
            <br>
            <label for="LoginPassword" class="text-xl">Password: </label>
            <input type="password" name="password" id="LoginPassword" autocomplete="current-password" required class="bg-gray-50 text-gray-600 text-xl font-bold">
            <br>
            <input type="submit" value="Login" class="text-xl border-2 w-full hover:bg-gray-400">
            <br>
          </form>
        </div>

        <div id="RegisterWindow" class="text-center <?= $isRegister ? '' : 'hidden' ?>">
          <h2 class="text-3xl font-bold">Register</h2>
          <form action="login.php" method="post" class="flex flex-col items-start justify-center">
            <input type="hidden" name="action" value="register">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            <label for="RegUsername" class="text-xl">Username: </label>
            <input type="text" name="username" id="RegUsername" value="<?= escapeHtml($isRegister ? $username : '') ?>" maxlength="15" pattern="[A-Za-z0-9_]{3,15}" title="3 to 15 letters, numbers, or underscores" autocomplete="username" required class="bg-gray-50 text-gray-600 text-xl font-bold">
            <br>
            <label for="RegEmail" class="text-xl">E-mail: </label>
            <input type="email" name="email" id="RegEmail" value="<?= escapeHtml($email) ?>" maxlength="254" autocomplete="email" required class="bg-gray-50 text-gray-600 text-xl font-bold">
            <br>
            <label for="RegPassword" class="text-xl">Password: </label>
            <input type="password" name="password" id="RegPassword" minlength="8" autocomplete="new-password" required class="bg-gray-50 text-gray-600 text-xl font-bold">
            <br>
            <label for="RegCpassword" class="text-xl">Confirm Password: </label>
            <input type="password" name="password_confirmation" id="RegCpassword" autocomplete="new-password" required class="bg-gray-50 text-gray-600 text-xl font-bold">
            <br>
            <input type="submit" value="Register" class="text-xl border-2 w-full hover:bg-gray-400">
            <br>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    const registerButton = document.getElementById("RegisterButton");
    const loginButton = document.getElementById("LoginButton");
    const registerWindow = document.getElementById("RegisterWindow");
    const loginWindow = document.getElementById("LoginWindow");

    function showTab(isReg) {
      registerButton.disabled = isReg;
      loginButton.disabled = !isReg;
      registerWindow.classList.toggle("hidden", !isReg);
      loginWindow.classList.toggle("hidden", isReg);

      registerButton.classList.toggle("bg-gray-600", !isReg);
      registerButton.classList.toggle("border-b-gray-500", isReg);
      registerButton.classList.toggle("border-l-0", isReg);

      loginButton.classList.toggle("bg-gray-600", isReg);
      loginButton.classList.toggle("border-b-gray-500", !isReg);
      loginButton.classList.toggle("border-r-0", !isReg);
    }

    registerButton.onclick = () => showTab(true);
    loginButton.onclick = () => showTab(false);
    showTab(<?= $isRegister ? 'true' : 'false' ?>);
  </script>
</body>
</html>
