<?php
require_once __DIR__.'/../app/helpers.php';
if($_SERVER['REQUEST_METHOD']==='POST'&&csrf_valid($_POST['_csrf']??'')){
    $_SESSION=[]; session_destroy();
}
redirect('student_login.php');
