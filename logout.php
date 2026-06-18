<?php
session_start();
session_destroy();
header('Location: /ggu_training/login.php');
exit;
