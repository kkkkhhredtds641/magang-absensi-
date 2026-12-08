<?php
require_once __DIR__.'/../app/helpers.php';
redirect(!empty($_SESSION['admin_id'])?'dashboard.php':'login.php');
