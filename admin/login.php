<?php

# Start the session
session_start();

# Database connection
require __DIR__ . '/../config/connection.php';
require __DIR__ . '/../functions/helpers.php';
require __DIR__ . '/../functions/data.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $user = csrf_is_valid($_SESSION, $_POST['csrf_token'] ?? null) ? data_get_user_by_email($connection, $email) : null;

    if ($user !== null && auth_verify_password($password, (string) $user['password'])) {

        if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
            data_update_user_password($connection, (int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        session_regenerate_id(true);
        $_SESSION['email'] = $user['email'];
        header('Location: index.php');
        exit;
    }

    $error = 'Invalid email or password.';
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>

    <?php include __DIR__ . '/config/css.php'; ?>
    <?php include __DIR__ . '/config/js.php'; ?>

</head>

<body>

    <div class="container">



        <div class="row">

          <div class="col-md-4 col-md-offset-4">

            </div>

            <div class="panel panel-info">

              <div class="panel-heading">
                <h3>Login</h3>
              </div>

              <div class="panel-body">

                <?php if ($error !== null) { ?>
                <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php } ?>

                <form action="login.php" method="post">

                  <div class="form-group">
                    <label for="email1">Email address</label>
                    <input type="email" class="form-control" name="email" id="email1" placeholder="Email">
                  </div>

                  <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" name="password" id="password" placeholder="Password">
                  </div>

                  <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token($_SESSION)); ?>">

                  <button type="submit" class="btn btn-default">Submit</button>

                </form>

              </div>
            </div>

          </div>

        </div>

    </div>


</body>

</html>
