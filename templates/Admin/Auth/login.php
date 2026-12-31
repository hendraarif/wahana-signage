<?php
$this->assign('title', 'Masuk Admin');
?>
<?= $this->Form->create(null, ['url' => '/admin/login', 'autocomplete' => 'on', 'id' => 'admin-login-form']) ?>
  <div class="field">
    <label for="username">Username</label>
    <input type="text" name="username" id="username" value="<?= h($username ?? '') ?>" autocomplete="username" autofocus required>
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input type="password" name="password" id="password" autocomplete="current-password" required>
  </div>
  <button type="submit" class="btn btn-block">Masuk</button>
<?= $this->Form->end() ?>
