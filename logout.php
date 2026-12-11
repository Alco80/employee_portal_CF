<?php 

session_start();



$_SESSION = [];

session_destroy();


header("Location: login.php?loggedOut=1");