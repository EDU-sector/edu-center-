<?php
require_once __DIR__ . '/../app/bootstrap.php';

requirePost('/index.php');
requireCsrf();
logoutSession();
redirect('/index.php');
