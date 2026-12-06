<?php

# Start the session
session_start();

if (!isset($_SESSION['email'])) {
  header('Location: login.php');
  exit;
}

require __DIR__ . '/config/setup.php';
?>
<!DOCTYPE html>
<html>

<head>
  <title><?php echo e($site_title . ' | ' . ($page['title'] ?? '')); ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <?php include __DIR__ . '/config/css.php'; ?>
  <?php include __DIR__ . '/config/js.php'; ?>
</head>

<body>

  <!-- Main navigation-->
  <?php include DEFAULT_TEMPLATE_PATH . '/navigation.php'; ?>

  <h1>Admin dashboard</h1>
    <div class="row">
        <div class="col-md-3">
            <div class="list-group">

              <a href="index.php" class="list-group-item">
                <h4 class="list-group-item-heading"><i class="fa fa-plus"></i>New page</h4>
              </a>

              <?php foreach (data_list_pages($connection, 'title') as $row) { ?>

                  <a
                    href="index.php?id=<?php echo e($row['id']); ?>"
                    class="list-group-item
                    <?php if ($opened_page !== null && (int) $row['id'] === (int) $opened_page['id']) { echo 'active'; } ?>
                    "

                  >
                    <h4 class="list-group-item-heading"><?php echo e($row['title']); ?></h4>
                      <p class="list-group-item-text"><?php echo e(page_excerpt($row['body'])); ?></p>
                  </a>
                <?php } ?>

            </div>
        </div>


        <div class="col-md-9">

          <?php if (isset($message)) { echo $message; } ?>



          <form action="index.php?id=<?php echo e($opened_page['id'] ?? ''); ?>" method="post">

            <div class="form-group">
              <label for="title">Title:</label>
              <input
                type="text"
                class="form-control"
                name="title"
                id="title"
                placeholder="Title"
                value="<?php echo e($opened_page['title'] ?? ''); ?>">
            </div>

            <div class="form-group">

              <label for="user">user:</label>
              <select class="form-control" name="user_id" id="user">
                <option value="0">No user</option>
                <?php foreach (data_list_users($connection) as $user_data) { ?>

                    <option
                      value="<?php echo e($user_data['id']); ?>"
                      <?php
                        $selected_user_id = $opened_page !== null ? $opened_page['user_id'] : $user['id'];
                        if ((int) $user_data['id'] === (int) $selected_user_id) { echo 'selected'; }
                      ?>
                    >
                        <?php echo e($user_data['full_name']); ?>
                    </option>
                  <?php } ?>

              </select>

            </div>


            <div class="form-group">
              <label for="slug">Slug:</label>
              <input
                type="text"
                class="form-control"
                name="slug"
                id="slug"
                placeholder="Slug"
                value="<?php echo e($opened_page['slug'] ?? ''); ?>"
              >
            </div>


            <div class="form-group">
              <label for="label">Label:</label>
              <input
                type="text"
                class="form-control"
                name="label"
                id="label"
                placeholder="Label"
                value="<?php echo e($opened_page['label'] ?? ''); ?>"
              >
            </div>


            <div class="form-group">
              <label for="header">Header:</label>
              <input
                type="text"
                class="form-control"
                name="header"
                id="header"
                placeholder="Header"
                value="<?php echo e($opened_page['header'] ?? ''); ?>"
              >
            </div>


            <div class="form-group">
              <label for="body">Body:</label>
              <textarea
                class="form-control tinymce_textarea"
                name="body"
                id="body"
                placeholder="Body"
                rows="8"
              >
                <?php echo e($opened_page['body'] ?? ''); ?>
              </textarea>
            </div>

            <button
              type="submit"
              class="btn btn-default">
                Submit
            </button>

            <input
              type="hidden"
              name="id"
              value="<?php echo e($opened_page['id'] ?? ''); ?>"
            >

            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token($_SESSION)); ?>">

          </form>
        </div>
    </div>


  <!-- Footer -->
  <?php include DEFAULT_TEMPLATE_PATH . '/footer.php'; ?>

  <!-- Debug button and console -->
  <?php if ($debug_status === 'active') { include __DIR__ . '/widgets/debug_console.php'; } ?>

</body>

</html>

